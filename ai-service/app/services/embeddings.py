"""Multilingual sentence embeddings.

paraphrase-multilingual-MiniLM-L12-v2 handles Bangla, English, and code-mixed
"Banglish" in one vector space — essential so that "amar doi nai" retrieves
the same knowledge as "I have no yogurt".

The model is loaded exactly once, at application startup (see main.py).
Embeddings are L2-normalised so cosine similarity == dot product.
"""

import logging
import time
from functools import lru_cache

from sentence_transformers import SentenceTransformer

logger = logging.getLogger("ai.embeddings")


class Embedder:
    def __init__(self, model_name: str) -> None:
        started = time.perf_counter()
        self._model = SentenceTransformer(model_name)
        logger.info(
            "Loaded embedding model '%s' in %.1fs",
            model_name,
            time.perf_counter() - started,
        )
        # Query embeddings repeat constantly ("what's next?", "too salty");
        # cache the 512 most recent so repeats skip model inference entirely.
        self.encode_one = lru_cache(maxsize=512)(self._encode_one_uncached)

    def encode(self, texts: list[str]) -> list[list[float]]:
        vectors = self._model.encode(
            texts,
            normalize_embeddings=True,
            show_progress_bar=False,
        )
        return vectors.tolist()

    def _encode_one_uncached(self, text: str) -> list[float]:
        return self.encode([text])[0]
