"""POST /chat — the single conversational endpoint Laravel calls."""

import logging
from typing import Annotated

from fastapi import APIRouter, Depends, HTTPException, Request

from app.config import Settings, get_settings
from app.core.security import InternalAuth
from app.schemas import ChatRequest, ChatResponse
from app.services.chat import handle_chat
from app.services.llm import LLMError

logger = logging.getLogger("ai.chat")

router = APIRouter(dependencies=[InternalAuth])


@router.post("/chat", response_model=ChatResponse, tags=["chat"])
def chat(
    payload: ChatRequest,
    request: Request,
    settings: Annotated[Settings, Depends(get_settings)],
) -> ChatResponse:
    llm = getattr(request.app.state, "llm", None)
    if llm is None:
        raise HTTPException(
            status_code=503,
            detail="AI model is not configured (missing GEMINI_API_KEY).",
        )
    try:
        return handle_chat(payload, request.app.state.vector_store, llm, settings)
    except LLMError as e:
        logger.error("LLM failure: %s", e)
        raise HTTPException(status_code=502, detail="The assistant is temporarily unavailable.")
