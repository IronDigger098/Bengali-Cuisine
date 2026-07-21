"""Application configuration.

All settings come from environment variables (or an .env file in development).
Missing required settings fail fast at startup — never at request time.
"""

from functools import lru_cache

from pydantic_settings import BaseSettings, SettingsConfigDict


class Settings(BaseSettings):
    model_config = SettingsConfigDict(env_file=".env", env_file_encoding="utf-8")

    # Service identity
    app_name: str = "bengali-cuisine-ai"
    app_version: str = "0.1.0"
    environment: str = "development"  # development | production
    log_level: str = "INFO"

    # Security: shared secret Laravel must send in the X-Internal-Token header.
    internal_api_token: str

    # AI providers
    gemini_api_key: str = ""
    gemini_model: str = "gemini-3-flash-preview"
    gemini_fallback_model: str = "gemini-flash-latest"

    # Retrieval
    retrieval_top_k: int = 4
    retrieval_min_score: float = 0.35

    # Vector store / embeddings (used from Phase 2 onward)
    chroma_persist_dir: str = "/data/chroma"
    embedding_model_name: str = "paraphrase-multilingual-MiniLM-L12-v2"

    @property
    def is_production(self) -> bool:
        return self.environment == "production"


@lru_cache
def get_settings() -> Settings:
    return Settings()
