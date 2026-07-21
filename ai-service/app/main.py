"""FastAPI application entrypoint.

Run locally:   uvicorn app.main:app --reload --port 8000
Run in Docker: see docker-compose.yml (exposed on host port 8001)
"""

import logging
from contextlib import asynccontextmanager

from fastapi import FastAPI, Request
from fastapi.responses import JSONResponse

from app.api.routes import chat, health, indexing
from app.config import get_settings
from app.core.logging import configure_logging

logger = logging.getLogger("ai.main")


@asynccontextmanager
async def lifespan(app: FastAPI):
    settings = get_settings()
    configure_logging(settings.log_level)
    logger.info(
        "Starting %s v%s (%s)",
        settings.app_name,
        settings.app_version,
        settings.environment,
    )

    # Heavy resources load once at startup, never per request.
    from app.services.embeddings import Embedder
    from app.services.knowledge import seed_knowledge
    from app.services.vector_store import VectorStore

    embedder = Embedder(settings.embedding_model_name)
    app.state.vector_store = VectorStore(settings.chroma_persist_dir, embedder)
    seed_knowledge(app.state.vector_store)

    if settings.gemini_api_key:
        from app.services.llm import GeminiClient

        app.state.llm = GeminiClient(
            api_key=settings.gemini_api_key,
            model=settings.gemini_model,
            fallback_model=settings.gemini_fallback_model,
        )
        logger.info("Gemini client ready (model=%s)", settings.gemini_model)
    else:
        app.state.llm = None
        logger.warning("GEMINI_API_KEY not set — /chat will return 503")

    yield
    logger.info("Shutting down %s", settings.app_name)


def create_app() -> FastAPI:
    settings = get_settings()

    app = FastAPI(
        title=settings.app_name,
        version=settings.app_version,
        lifespan=lifespan,
        # Never expose interactive docs in production: this is an internal service.
        docs_url=None if settings.is_production else "/docs",
        redoc_url=None,
        openapi_url=None if settings.is_production else "/openapi.json",
    )

    app.include_router(health.router)
    app.include_router(indexing.router)
    app.include_router(chat.router)

    @app.exception_handler(Exception)
    async def unhandled_exception_handler(request: Request, exc: Exception):
        logger.exception("Unhandled error on %s %s", request.method, request.url.path)
        return JSONResponse(
            status_code=500,
            content={"detail": "Internal server error."},
        )

    return app


app = create_app()
