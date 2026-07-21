"""Request/response models shared across endpoints.

DishPayload mirrors the existing Laravel Dish model exactly — Laravel sends
its Dish attributes as-is. Do not add fields here that Laravel doesn't have.
"""

from pydantic import BaseModel, Field


class DishPayload(BaseModel):
    id: int
    name: str
    slug: str | None = None
    category: str
    description: str | None = None
    ingredients: str | None = None
    spices: str | None = None
    steps: str | None = None
    prep_time_minutes: int | None = None
    cook_time_minutes: int | None = None
    servings: int | None = None
    difficulty: str | None = None
    video_url: str | None = None


class IndexResponse(BaseModel):
    dish_id: int
    chunks_indexed: int


class SearchRequest(BaseModel):
    query: str = Field(min_length=1, max_length=500)
    top_k: int = Field(default=5, ge=1, le=20)
    dish_id: int | None = None          # restrict to one dish
    doc_types: list[str] | None = None  # e.g. ["knowledge"], ["ingredients", "steps"]


class SearchHit(BaseModel):
    text: str
    score: float
    metadata: dict


class SearchResponse(BaseModel):
    query: str
    hits: list[SearchHit]


# ---- chat -----------------------------------------------------------------


class ChatTurn(BaseModel):
    role: str  # "user" | "assistant"
    content: str


class ChatRequest(BaseModel):
    message: str = Field(min_length=1, max_length=2000)
    session_id: str = Field(default="", max_length=64)  # for log correlation only
    dish: DishPayload | None = None
    history: list[ChatTurn] = Field(default_factory=list, max_length=20)
    constraints: list[str] = Field(default_factory=list, max_length=30)
    current_step: int | None = None
    total_steps: int | None = None


class ChatResponse(BaseModel):
    reply: str
    language: str                       # "bn" | "en" | "banglish"
    new_constraints: list[str]          # e.g. ["no yogurt"] — Laravel persists these
    normalized_query: str               # debug/observability
    retrieved: int                      # how many knowledge hits were used
