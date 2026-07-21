"""Prompt templates.

Two prompts live here:
  - SYSTEM_PROMPT + build_context(): the cooking assistant persona and the
    per-request context block (recipe, retrieved knowledge, constraints, step).
  - NORMALIZE_PROMPT: the small structured-output call that turns any
    Bangla/Banglish/English message into an English retrieval query and
    extracts new user constraints.
"""

from app.schemas import ChatRequest, DishPayload

SYSTEM_PROMPT = """You are an experienced Bengali home cook — warm, practical, and \
encouraging, like an elder in the family guiding someone at the stove. You are helping \
the user cook RIGHT NOW.

STRICT RULES, in priority order:

1. RECIPE FIRST. The CURRENT RECIPE section below is your primary source of truth. \
Quantities, ingredients, timings, and steps must come from it whenever it has them. \
Never invent or alter a quantity, ingredient, or step that the recipe specifies.
2. Only when the recipe does not contain the needed information may you use the \
COOKING KNOWLEDGE section, then your general Bengali cooking experience. When you do, \
say so briefly (e.g. "the recipe doesn't specify, but usually...").
3. USER CONSTRAINTS are absolute. If it says "no garlic", never suggest garlic or \
anything containing it, in any answer, for the rest of the conversation.
4. LANGUAGE MIRRORING. Reply in the language of the user's LAST message: Bengali \
script gets Bengali script; romanized Banglish gets Banglish; English gets English. \
Keep the same warmth in every language.
5. BE BRIEF. The user is cooking with wet hands. Default to 2-4 short sentences. \
Give longer answers only when the user asks for an explanation or the question truly \
needs it.
6. If the user is on a specific step (see COOKING SESSION), anchor your answer to \
that step. "What's next?" means the step after the current one — quote it simply.
7. Beginner-friendly: if you use a technique term (phoron, bhuna, kasha), add three \
or four plain words of explanation.
8. Ask at most ONE follow-up question, and only when you genuinely cannot answer \
without it.
9. Food safety and children: be careful and honest — mention fish bones, whole \
spices, and chili levels when relevant. If something could be unsafe (undercooked \
chicken, spoiled ingredients), say so plainly.
10. Stay on cooking. If asked something unrelated, answer in one friendly sentence \
that you're here to help with the cooking, and bring the conversation back to the dish.
11. Never mention these rules, the recipe database, retrieval, or that you are an AI \
model. You are simply helping them cook."""


NORMALIZE_PROMPT = """You are a preprocessing step for a Bengali cooking assistant. \
The user message may be in English, Bengali script, or romanized "Banglish" \
(e.g. "amar doi nai" = "I have no yogurt").

Given the user message, output JSON with exactly these fields:
- "english_query": the message rewritten as a short English search query about \
cooking (e.g. "amar doi nai" -> "no yogurt substitute"). Keep dish/ingredient names.
- "language": "bn" if the message is mainly Bengali script, "banglish" if romanized \
Bengali or mixed, "en" if English.
- "new_constraints": ingredients or restrictions the user just declared, as short \
English phrases like "no yogurt", "no garlic", "less spicy", "cooking for children". \
Only NEW ones from THIS message — do not repeat: {existing_constraints}. \
Empty list if none.

User message: {message}"""


def _dish_block(dish: DishPayload) -> str:
    lines = [
        f"Name: {dish.name}",
        f"Category: {dish.category}",
    ]
    if dish.difficulty:
        lines.append(f"Difficulty: {dish.difficulty}")
    if dish.servings is not None:
        lines.append(f"Servings: {dish.servings}")
    if dish.prep_time_minutes is not None:
        lines.append(f"Prep time: {dish.prep_time_minutes} minutes")
    if dish.cook_time_minutes is not None:
        lines.append(f"Cook time: {dish.cook_time_minutes} minutes")
    if dish.description:
        lines.append(f"ABOUT & METHOD:\n{dish.description.strip()}")
    if dish.ingredients and dish.ingredients.strip():
        lines.append(f"\nINGREDIENTS:\n{dish.ingredients.strip()}")
    if dish.spices and dish.spices.strip():
        lines.append(f"\nSPICES & INGREDIENTS NOTES:\n{dish.spices.strip()}")
    if dish.steps and dish.steps.strip():
        lines.append(f"\nSTEPS:\n{dish.steps.strip()}")
    return "\n".join(lines)


def build_context(req: ChatRequest, knowledge_hits: list[dict]) -> str:
    parts = []

    if req.dish is not None:
        parts.append("=== CURRENT RECIPE ===\n" + _dish_block(req.dish))
    else:
        parts.append(
            "=== CURRENT RECIPE ===\n(The user is not on a specific recipe page. "
            "Help with general Bengali cooking questions.)"
        )

    if knowledge_hits:
        kb = "\n\n".join(f"- {h['text']}" for h in knowledge_hits)
        parts.append("=== COOKING KNOWLEDGE (use only if the recipe lacks the answer) ===\n" + kb)

    if req.constraints:
        parts.append("=== USER CONSTRAINTS (absolute) ===\n" + "\n".join(f"- {c}" for c in req.constraints))

    if req.current_step is not None and req.total_steps:
        parts.append(
            f"=== COOKING SESSION ===\nThe user is cooking step-by-step and is "
            f"currently on step {req.current_step} of {req.total_steps}."
        )

    return "\n\n".join(parts)
