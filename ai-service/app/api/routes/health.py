"""Health and diagnostics endpoints.

GET /health         — public, used by Docker healthcheck and Laravel circuit breaker.
GET /internal/ping  — protected, proves service-to-service auth works end to end.
"""

from typing import Annotated

from fastapi import APIRouter, Depends

from app.config import Settings, get_settings
from app.core.security import InternalAuth

router = APIRouter()


@router.get("/health", tags=["health"])
def health(settings: Annotated[Settings, Depends(get_settings)]) -> dict:
    return {
        "status": "ok",
        "service": settings.app_name,
        "version": settings.app_version,
        "environment": settings.environment,
    }


@router.get("/internal/ping", tags=["health"], dependencies=[InternalAuth])
def internal_ping() -> dict:
    return {"status": "ok", "authenticated": True}
