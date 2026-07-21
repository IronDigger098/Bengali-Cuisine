"""Chat orchestration: normalize -> retrieve -> answer.

The recipe is ALWAYS injected in full (never retrieved) — retrieval only
augments with knowledge-base entries above the relevance threshold. This
guarantees the assistant can never "miss" the current recipe.
"""

import logging
import time

from google.genai import types

from app.config import Settings
from app.schemas import ChatRequest, ChatResponse
from app.services.llm import GeminiClient
from app.services.prompts import NORMALIZE_PROMPT, SYSTEM_PROMPT, build_context
from app.services.vector_store import VectorStore

logger = logging.getLogger("ai.chat")


def _history_to_turns(req: ChatRequest) -> list[types.Content]:
    turns = []
    for t in req.history:
        role = "model" if t.role == "assistant" else "user"
        turns.append(types.Content(role=role, parts=[types.Part(text=t.content)]))
    turns.append(types.Content(role="user", parts=[types.Part(text=req.message)]))
    return turns


def handle_chat(
    req: ChatRequest,
    store: VectorStore,
    llm: GeminiClient,
    settings: Settings,
) -> ChatResponse:
    started = time.perf_counter()

    # 1. Normalize: any language -> English retrieval query + new constraints.
    norm = llm.normalize(
        NORMALIZE_PROMPT.format(
            message=req.message,
            existing_constraints=", ".join(req.constraints) or "(none)",
        )
    )

    # 2. Retrieve knowledge-base entries; recipes never come from retrieval
    #    when the user is on a dish page (the dish is injected in full).
    doc_types = ["knowledge"] if req.dish else None
    hits = store.search(
        query=norm.english_query,
        top_k=settings.retrieval_top_k,
        doc_types=doc_types,
    )
    hits = [h for h in hits if h["score"] >= settings.retrieval_min_score]

    # 3. Answer with full context.
    system = SYSTEM_PROMPT + "\n\n" + build_context(req, hits)
    reply = llm.answer(system, _history_to_turns(req))

    elapsed_ms = int((time.perf_counter() - started) * 1000)
    logger.info(
        "chat session=%s dish=%s lang=%s hits=%d new_constraints=%s %dms",
        req.session_id or "-",
        req.dish.id if req.dish else "-",
        norm.language,
        len(hits),
        norm.new_constraints,
        elapsed_ms,
    )

    return ChatResponse(
        reply=reply,
        language=norm.language,
        new_constraints=norm.new_constraints,
        normalized_query=norm.english_query,
        retrieved=len(hits),
    )
