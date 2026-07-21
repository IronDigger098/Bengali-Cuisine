from app.schemas import DishPayload
from app.services.chunking import MAX_STEP_CHUNK_CHARS, build_chunks


def make_dish(**overrides) -> DishPayload:
    base = dict(
        id=42,
        name="Shorshe Ilish",
        slug="shorshe-ilish",
        category="non-veg",
        description="Hilsa fish in mustard gravy.",
        ingredients="4 pieces ilish fish\n4 tbsp mustard oil\n2 green chilies",
        spices="2 tbsp mustard paste\n1/2 tsp turmeric\nsalt",
        steps="Marinate the fish with salt and turmeric.\nHeat mustard oil.\nAdd mustard paste and water.\nSlide in the fish and simmer.",
        prep_time_minutes=15,
        cook_time_minutes=20,
        servings=4,
        difficulty="medium",
    )
    base.update(overrides)
    return DishPayload(**base)


def test_builds_overview_ingredients_and_steps():
    chunks = build_chunks(make_dish())
    doc_types = [c.metadata["doc_type"] for c in chunks]
    assert doc_types.count("overview") == 1
    assert doc_types.count("ingredients") == 1
    assert doc_types.count("steps") >= 1


def test_ids_are_deterministic():
    a = [c.id for c in build_chunks(make_dish())]
    b = [c.id for c in build_chunks(make_dish())]
    assert a == b
    assert a[0] == "dish:42:overview"


def test_ingredients_chunk_contains_spices_and_servings():
    chunks = {c.metadata["doc_type"]: c for c in build_chunks(make_dish())}
    text = chunks["ingredients"].text
    assert "mustard paste" in text
    assert "serves 4" in text


def test_steps_are_numbered():
    chunks = [c for c in build_chunks(make_dish()) if c.metadata["doc_type"] == "steps"]
    assert "Step 1:" in chunks[0].text


def test_long_steps_split_into_multiple_chunks():
    long_steps = "\n".join(f"Do the thing number {i}, carefully and slowly." for i in range(60))
    chunks = [
        c for c in build_chunks(make_dish(steps=long_steps))
        if c.metadata["doc_type"] == "steps"
    ]
    assert len(chunks) > 1
    assert all(len(c.text) <= MAX_STEP_CHUNK_CHARS + 100 for c in chunks)


def test_every_chunk_carries_dish_metadata():
    for chunk in build_chunks(make_dish()):
        assert chunk.metadata["dish_id"] == 42
        assert chunk.metadata["title"] == "Shorshe Ilish"
        assert chunk.metadata["category"] == "non-veg"
