"""Service-to-service authentication.

Every non-public endpoint requires the X-Internal-Token header whose value
must match INTERNAL_API_TOKEN. Only Laravel knows this token; the FastAPI
service must never be exposed directly to the public internet.

Comparison uses hmac.compare_digest to avoid timing attacks.
"""

import hmac
import logging
from typing import Annotated

from fastapi import Depends, Header, HTTPException, status

from app.config import Settings, get_settings

logger = logging.getLogger("ai.security")


def require_internal_token(
    settings: Annotated[Settings, Depends(get_settings)],
    x_internal_token: Annotated[str | None, Header()] = None,
) -> None:
    if x_internal_token is None or not hmac.compare_digest(
        x_internal_token, settings.internal_api_token
    ):
        logger.warning("Rejected request with missing or invalid internal token")
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="Invalid or missing internal token.",
        )


InternalAuth = Depends(require_internal_token)
