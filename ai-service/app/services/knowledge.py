"""Seed the Bengali cooking knowledge base into the vector store.

Runs at every startup. IDs are stable (kb:{key}) and upsert is idempotent,
so restarting never duplicates entries; editing the JSON and restarting
updates them in place.
"""

import json
import logging
from pathlib import Path

from app.services.chunking import Chunk
from app.services.vector_store import VectorStore

logger = logging.getLogger("ai.knowledge")

KNOWLEDGE_FILE = Path(__file__).resolve().parent.parent / "knowledge" / "bengali_knowledge.json"


def seed_knowledge(store: VectorStore) -> int:
    data = json.loads(KNOWLEDGE_FILE.read_text(encoding="utf-8"))
    chunks = [
        Chunk(
            id=f"kb:{entry['key']}",
            text=entry["text"],
            metadata={
                "doc_type": "knowledge",
                "topic": entry["topic"],
                "kb_version": data["version"],
            },
        )
        for entry in data["entries"]
    ]
    count = store.upsert_chunks(chunks)
    logger.info("Seeded %d knowledge base entries (version %s)", count, data["version"])
    return count
