"""ChromaDB persistent vector store.

One collection ("bengali_cuisine") holds two kinds of documents,
distinguished by the doc_type metadata field:
  - recipe chunks: doc_type in {overview, ingredients, steps}, keyed by dish_id
  - knowledge base: doc_type == "knowledge" (substitutions, mistake fixes)

Cosine space; we pass pre-computed, normalised embeddings — Chroma never
embeds anything itself, so the model choice stays in one place (embeddings.py).
"""

import logging

import chromadb

from app.services.chunking import Chunk
from app.services.embeddings import Embedder

logger = logging.getLogger("ai.vector_store")

COLLECTION = "bengali_cuisine"


class VectorStore:
    def __init__(self, persist_dir: str, embedder: Embedder) -> None:
        self._embedder = embedder
        self._client = chromadb.PersistentClient(path=persist_dir)
        self._collection = self._client.get_or_create_collection(
            name=COLLECTION,
            metadata={"hnsw:space": "cosine"},
        )
        logger.info(
            "ChromaDB ready at %s (%d documents)", persist_dir, self._collection.count()
        )

    # ---- indexing -------------------------------------------------------

    def upsert_chunks(self, chunks: list[Chunk]) -> int:
        if not chunks:
            return 0
        self._collection.upsert(
            ids=[c.id for c in chunks],
            documents=[c.text for c in chunks],
            metadatas=[c.metadata for c in chunks],
            embeddings=self._embedder.encode([c.text for c in chunks]),
        )
        return len(chunks)

    def delete_dish(self, dish_id: int) -> None:
        self._collection.delete(where={"dish_id": dish_id})
        logger.info("Deleted chunks for dish_id=%s", dish_id)

    def reindex_dish(self, dish_id: int, chunks: list[Chunk]) -> int:
        # Delete first: the number of step chunks may have shrunk, and
        # upsert alone would leave stale chunks behind.
        self.delete_dish(dish_id)
        return self.upsert_chunks(chunks)

    # ---- retrieval ------------------------------------------------------

    def search(
        self,
        query: str,
        top_k: int = 5,
        dish_id: int | None = None,
        doc_types: list[str] | None = None,
    ) -> list[dict]:
        filters = []
        if dish_id is not None:
            filters.append({"dish_id": {"$eq": dish_id}})
        if doc_types:
            filters.append({"doc_type": {"$in": doc_types}})

        where = None
        if len(filters) == 1:
            where = filters[0]
        elif len(filters) > 1:
            where = {"$and": filters}

        result = self._collection.query(
            query_embeddings=[self._embedder.encode_one(query)],
            n_results=top_k,
            where=where,
        )

        hits = []
        for text, meta, distance in zip(
            result["documents"][0], result["metadatas"][0], result["distances"][0]
        ):
            hits.append(
                {
                    "text": text,
                    "metadata": meta,
                    # cosine distance -> similarity in [0, 1]
                    "score": round(1.0 - distance, 4),
                }
            )
        return hits

    # ---- diagnostics ----------------------------------------------------

    def stats(self) -> dict:
        return {"collection": COLLECTION, "documents": self._collection.count()}
