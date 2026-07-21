"""Turn a Dish into retrieval chunks.

Strategy: semantic sections, not fixed-size windows.
  - overview:    what the dish is (name, category, description, times, difficulty)
  - ingredients: ingredients + spices + servings, kept together so quantity
                 questions land on a single chunk
  - steps:       instruction lines grouped up to MAX_STEP_CHUNK_CHARS,
                 original step numbering preserved

Chunk IDs are deterministic (dish:{id}:{section}:{n}) so re-indexing a dish
overwrites its old chunks instead of duplicating them.
"""

from dataclasses import dataclass

from app.schemas import DishPayload

MAX_STEP_CHUNK_CHARS = 700


@dataclass(frozen=True)
class Chunk:
    id: str
    text: str
    metadata: dict


def _base_metadata(dish: DishPayload, doc_type: str) -> dict:
    return {
        "dish_id": dish.id,
        "slug": dish.slug or "",
        "title": dish.name,
        "category": dish.category,
        "doc_type": doc_type,
    }


def _split_prose(text: str, max_chars: int = MAX_STEP_CHUNK_CHARS) -> list[str]:
    """Split long prose on sentence boundaries into chunks of ~max_chars."""
    import re

    sentences = re.split(r"(?<=[.!?])\s+", text.strip())
    chunks: list[str] = []
    current = ""
    for sentence in sentences:
        candidate = f"{current} {sentence}".strip()
        if current and len(candidate) > max_chars:
            chunks.append(current)
            current = sentence
        else:
            current = candidate
    if current:
        chunks.append(current)
    return chunks


def _overview_text(dish: DishPayload) -> str:
    parts = [f"{dish.name} — a Bengali {dish.category} dish."]
    facts = []
    if dish.difficulty:
        facts.append(f"difficulty: {dish.difficulty}")
    if dish.prep_time_minutes is not None:
        facts.append(f"preparation time: {dish.prep_time_minutes} minutes")
    if dish.cook_time_minutes is not None:
        facts.append(f"cooking time: {dish.cook_time_minutes} minutes")
    if dish.servings is not None:
        facts.append(f"serves {dish.servings}")
    if facts:
        parts.append("(" + ", ".join(facts) + ")")
    return "\n".join(parts)


def _ingredients_text(dish: DishPayload) -> str:
    serves = f" (serves {dish.servings})" if dish.servings else ""
    parts = [f"Ingredients for {dish.name}{serves}:"]
    if dish.ingredients and dish.ingredients.strip():
        parts.append(dish.ingredients.strip())
    if dish.spices and dish.spices.strip():
        parts.append(f"Spices:\n{dish.spices.strip()}")
    return "\n".join(parts)


def _step_chunks(dish: DishPayload) -> list[tuple[str, str]]:
    """Group instruction lines into chunks of at most MAX_STEP_CHUNK_CHARS."""
    lines = [ln.strip() for ln in (dish.steps or "").splitlines() if ln.strip()]
    if not lines:
        return []

    numbered = []
    for i, line in enumerate(lines, start=1):
        # Preserve existing numbering; add it if the recipe text has none.
        numbered.append(line if line[0].isdigit() else f"Step {i}: {line}")

    chunks: list[str] = []
    current = ""
    for line in numbered:
        candidate = f"{current}\n{line}" if current else line
        if current and len(candidate) > MAX_STEP_CHUNK_CHARS:
            chunks.append(current)
            current = line
        else:
            current = candidate
    if current:
        chunks.append(current)

    return [
        (f"Cooking steps for {dish.name} (part {n} of {len(chunks)}):\n{body}", str(n))
        for n, body in enumerate(chunks, start=1)
    ]


def build_chunks(dish: DishPayload) -> list[Chunk]:
    chunks = [
        Chunk(
            id=f"dish:{dish.id}:overview",
            text=_overview_text(dish),
            metadata=_base_metadata(dish, "overview"),
        )
    ]

    if (dish.ingredients and dish.ingredients.strip()) or (dish.spices and dish.spices.strip()):
        chunks.append(
            Chunk(
                id=f"dish:{dish.id}:ingredients",
                text=_ingredients_text(dish),
                metadata=_base_metadata(dish, "ingredients"),
            )
        )

    # Long prose descriptions (older recipes keep the whole method here) are
    # split on sentence boundaries so each chunk stays within embedding range.
    if dish.description and dish.description.strip():
        for n, piece in enumerate(_split_prose(dish.description), start=1):
            meta = _base_metadata(dish, "description")
            meta["part"] = str(n)
            chunks.append(
                Chunk(
                    id=f"dish:{dish.id}:description:{n}",
                    text=f"About {dish.name}: {piece}",
                    metadata=meta,
                )
            )

    for text, part in _step_chunks(dish):
        meta = _base_metadata(dish, "steps")
        meta["part"] = part
        chunks.append(Chunk(id=f"dish:{dish.id}:steps:{part}", text=text, metadata=meta))

    return chunks
