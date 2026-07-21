"""Gemini client wrapper.

- Single place that talks to the Gemini API.
- Model fallback: if the configured model is rejected (wrong name, preview
  retired), retries once with the fallback model.
- Structured output support for the normalization step (JSON schema enforced
  by the API itself, not by hopeful parsing).
"""

import logging
import time

from google import genai
from google.genai import errors, types
from pydantic import BaseModel

logger = logging.getLogger("ai.llm")


class NormalizedQuery(BaseModel):
    english_query: str
    language: str
    new_constraints: list[str]


class LLMError(Exception):
    """Raised when Gemini fails after fallback; mapped to HTTP 502 upstream."""


class GeminiClient:
    def __init__(self, api_key: str, model: str, fallback_model: str) -> None:
        if not api_key:
            raise ValueError("GEMINI_API_KEY is not set")
        self._client = genai.Client(
            api_key=api_key,
            http_options=types.HttpOptions(timeout=45_000),  # ms
        )
        self._models = [model]
        if fallback_model and fallback_model != model:
            self._models.append(fallback_model)

    # Rate-limit (429) retries: free tier allows only a few requests/minute,
    # and a cook shouldn't see an error because of a 10-second quota window.
    _MAX_429_RETRIES = 2
    _RETRY_DELAY_SECONDS = 12

    def _generate(self, contents, config) -> types.GenerateContentResponse:
        last_error: Exception | None = None
        for model in self._models:
            attempts = 0
            while True:
                try:
                    return self._client.models.generate_content(
                        model=model, contents=contents, config=config
                    )
                except errors.ClientError as e:
                    code = getattr(e, "code", None)
                    # 400/404 → bad model name or retired preview: try fallback.
                    if code in (400, 404) and model != self._models[-1]:
                        logger.warning("Model '%s' rejected (%s); trying fallback", model, code)
                        last_error = e
                        break
                    # 429 → quota exceeded: wait and retry, then try the next
                    # model (daily quotas are per-model, so a fallback with its
                    # own quota bucket can still answer).
                    if code == 429:
                        if attempts < self._MAX_429_RETRIES:
                            attempts += 1
                            logger.warning(
                                "Rate limited (429); retry %d/%d in %ds",
                                attempts, self._MAX_429_RETRIES, self._RETRY_DELAY_SECONDS,
                            )
                            time.sleep(self._RETRY_DELAY_SECONDS)
                            continue
                        if model != self._models[-1]:
                            logger.warning("Quota exhausted on '%s'; trying fallback model", model)
                            last_error = e
                            break
                    raise LLMError(f"Gemini request failed: {e}") from e
                except errors.APIError as e:
                    raise LLMError(f"Gemini API error: {e}") from e
        raise LLMError(f"All models rejected: {last_error}")

    def normalize(self, prompt: str) -> NormalizedQuery:
        response = self._generate(
            contents=prompt,
            config=types.GenerateContentConfig(
                temperature=0.0,
                response_mime_type="application/json",
                response_schema=NormalizedQuery,
            ),
        )
        try:
            return NormalizedQuery.model_validate_json(response.text)
        except Exception as e:  # malformed JSON should never kill the chat
            logger.warning("Normalization parse failed (%s); using raw message", e)
            return NormalizedQuery(english_query=prompt[-500:], language="en", new_constraints=[])

    def answer(self, system_prompt: str, turns: list[types.Content]) -> str:
        response = self._generate(
            contents=turns,
            config=types.GenerateContentConfig(
                system_instruction=system_prompt,
                temperature=0.6,
                max_output_tokens=1024,
            ),
        )
        text = (response.text or "").strip()
        if not text:
            raise LLMError("Gemini returned an empty response")
        return text
