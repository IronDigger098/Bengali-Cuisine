"""Indexing and retrieval endpoints (all protected by internal token auth).

POST   /index/dish        — (re)index one dish; Laravel calls this on create/update
DELETE /index/dish/{id}   — remove a dish; Laravel calls this on delete
POST   /search            — retrieval debug/tooling endpoint
GET    /index/stats       — document counts
"""

import logging

from fastapi import APIRouter, Request

from app.core.security import InternalAuth
from app.schemas import (
    DishPayload,
    IndexResponse,
    SearchHit,
    SearchRequest,
    SearchResponse,
)
from app.services.chunking import build_chunks

logger = logging.getLogger("ai.indexing")

router = APIRouter(dependencies=[InternalAuth])


@router.post("/index/dish", response_model=IndexResponse, tags=["indexing"])
def index_dish(dish: DishPayload, request: Request) -> IndexResponse:
    store = request.app.state.vector_store
    count = store.reindex_dish(dish.id, build_chunks(dish))
    logger.info("Indexed dish %s (%s): %d chunks", dish.id, dish.slug, count)
    return IndexResponse(dish_id=dish.id, chunks_indexed=count)


@router.delete("/index/dish/{dish_id}", tags=["indexing"])
def delete_dish(dish_id: int, request: Request) -> dict:
    request.app.state.vector_store.delete_dish(dish_id)
    return {"dish_id": dish_id, "deleted": True}


@router.post("/search", response_model=SearchResponse, tags=["indexing"])
def search(payload: SearchRequest, request: Request) -> SearchResponse:
    hits = request.app.state.vector_store.search(
        query=payload.query,
        top_k=payload.top_k,
        dish_id=payload.dish_id,
        doc_types=payload.doc_types,
    )
    return SearchResponse(query=payload.query, hits=[SearchHit(**h) for h in hits])


@router.get("/index/stats", tags=["indexing"])
def stats(request: Request) -> dict:
    return request.app.state.vector_store.stats()
