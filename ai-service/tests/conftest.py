import os

import pytest

# Set env before the app/config is imported anywhere.
os.environ.setdefault("INTERNAL_API_TOKEN", "test-token")
os.environ.setdefault("ENVIRONMENT", "development")


@pytest.fixture()
def client():
    # Imported lazily: the full app pulls in heavy deps (torch, chromadb).
    # Tests that don't use this fixture stay runnable in a slim environment.
    from fastapi.testclient import TestClient

    from app.config import get_settings
    from app.main import create_app

    get_settings.cache_clear()
    return TestClient(create_app())
