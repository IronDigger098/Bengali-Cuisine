from app.schemas import ChatRequest, DishPayload
from app.services.prompts import NORMALIZE_PROMPT, build_context


def make_request(**overrides) -> ChatRequest:
    base = dict(
        message="test",
        dish=DishPayload(
            id=1,
            name="Shorshe Ilish",
            category="non-veg",
            description="Hilsa in mustard gravy.",
            ingredients="4 pieces ilish\n4 tbsp mustard oil",
            spices="mustard paste\nturmeric",
            steps="Marinate the fish.\nCook the gravy.",
            servings=4,
        ),
    )
    base.update(overrides)
    return ChatRequest(**base)


def test_context_contains_full_recipe():
    ctx = build_context(make_request(), [])
    assert "=== CURRENT RECIPE ===" in ctx
    assert "Shorshe Ilish" in ctx
    assert "4 tbsp mustard oil" in ctx
    assert "Marinate the fish." in ctx
    assert "Servings: 4" in ctx


def test_context_handles_prose_recipes_without_structured_fields():
    req = make_request(
        dish=DishPayload(
            id=2,
            name="Daab Chingri",
            category="non-veg",
            description="Shrimp cooked inside a tender coconut.",
        )
    )
    ctx = build_context(req, [])
    assert "Daab Chingri" in ctx
    assert "ABOUT & METHOD" in ctx
    assert "INGREDIENTS:" not in ctx  # absent fields never render empty headers


def test_context_without_dish_falls_back_gracefully():
    ctx = build_context(ChatRequest(message="hi"), [])
    assert "not on a specific recipe page" in ctx


def test_constraints_and_step_blocks_render():
    req = make_request(constraints=["no garlic"], current_step=2, total_steps=5)
    ctx = build_context(req, [])
    assert "=== USER CONSTRAINTS (absolute) ===" in ctx
    assert "- no garlic" in ctx
    assert "step 2 of 5" in ctx


def test_knowledge_hits_render_with_priority_note():
    ctx = build_context(make_request(), [{"text": "Yogurt substitute: sour cream."}])
    assert "use only if the recipe lacks the answer" in ctx
    assert "Yogurt substitute" in ctx


def test_normalize_prompt_formats_cleanly():
    prompt = NORMALIZE_PROMPT.format(message="amar doi nai", existing_constraints="no garlic")
    assert "amar doi nai" in prompt
    assert "no garlic" in prompt
    assert "{message}" not in prompt
