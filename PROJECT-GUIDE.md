# Bengali Cuisine + AI Cooking Assistant — Project Guide

Everything you need to restart the project, demo it, and explain it to an
interviewer.

---

## 1. What this project is (30-second pitch)

A Laravel 11 recipe-sharing website for Bengali food, extended with an **AI
cooking assistant** that behaves like an experienced Bengali home cook. On any
recipe page, a chat widget answers questions about *that specific recipe* — in
Bengali, English, or Banglish ("amar doi nai"). It suggests authentic
ingredient substitutions, rescues cooking mistakes, rescales servings, guides
step-by-step cooking, and remembers constraints like "no garlic" for the whole
conversation. The AI runs as a separate Python microservice using RAG
(Retrieval-Augmented Generation) — the Laravel app was extended without
touching any existing controller.

---

## 2. Startup checklist (after everything was shut down)

Order matters. Total time: ~3 minutes.

**Step 1 — XAMPP MySQL.**
Open XAMPP Control Panel → Start **MySQL** (green).

**Step 2 — Docker Desktop.**
Open Docker Desktop → wait until it says "Engine running".

**Step 3 — AI service.** In a terminal:
```powershell
cd "F:\Bengali-Quisine-A-website-Made-with-Laravel--main\Bengali-Quisine-A-website-Made-with-Laravel--main\ai-service"
docker compose up -d
```
Wait ~60 seconds (it loads the embedding model), then verify:
```powershell
curl.exe http://localhost:8001/health
```
Must return `{"status":"ok",...}`. If not ready yet, wait 30s and retry.

**Step 4 — Laravel.** In a second terminal:
```powershell
cd "F:\Bengali-Quisine-A-website-Made-with-Laravel--main\Bengali-Quisine-A-website-Made-with-Laravel--main"
php artisan serve
```

**Step 5 — Browser.** http://localhost:8000 → log in → open any recipe →
the orange **Cooking Assistant** button is bottom-right.

**Quota note for the demo:** the service currently uses `gemini-flash-lite-latest`
(higher free daily limit — safe for a long demo). Each chat message uses 2 API
calls. Don't spam messages rapid-fire; the free tier allows a few per minute.

---

## 3. Demo script (what to show, in order)

1. **The site itself** — browse recipes, live search (Livewire), open a dish.
2. **Open the widget** — point out it loads lazily (no impact on page speed).
3. **Recipe awareness** — ask: *"How long should I marinate the fish?"* (on a
   recipe that has that info). The answer comes from THIS recipe, not general
   knowledge.
4. **Banglish + memory** — type: *"amar peyaj nai"*. Show the reply AND the
   amber constraint chip that appears ("no onion"). Then ask a follow-up — it
   never suggests onion again. Click × on the chip to make it forget.
5. **Mistake rescue** — *"My curry became too watery"* → practical Bengali fix
   (mash a boiled potato, don't stir fish curries...).
6. **Serving calculator** — set "Cooking for 11" → Scale recipe. On a
   structured recipe this is instant, deterministic math (no AI call, no
   hallucinated numbers — nice talking point).
7. **Cooking mode** — "Cook step-by-step with me" → Next/Back → "Explain
   simply". Then ask in chat *"what's next?"* — the AI knows your exact step.
8. **Resilience** — (optional, impressive) stop Docker mid-demo: the website
   keeps working perfectly; the widget just says the assistant is unavailable.

---

## 4. Architecture

```
Browser (Blade + Livewire 3 + Tailwind + Alpine)
    │
Laravel 11 (port 8000)  ── MySQL (XAMPP): users, dishes, reviews, favorites,
    │                        chat_sessions, chat_messages
    │  REST + X-Internal-Token (shared secret)
    ▼
FastAPI microservice (Docker, port 8001)
    ├── Sentence-Transformer embeddings (paraphrase-multilingual-MiniLM-L12-v2)
    ├── ChromaDB vector store (persistent volume)
    │     • recipe chunks (overview / ingredients / description / steps)
    │     • 24-entry Bengali cooking knowledge base (substitutions, fixes)
    └── Gemini API (flash model)
```

**Chat request flow** (`POST /chat`):
1. Laravel gathers session state: last 12 messages, constraints, current step,
   and the FULL current recipe → sends to FastAPI.
2. **Normalize** (Gemini, JSON-schema output): "amar doi nai" → English query
   "no yogurt substitute" + language tag + new constraints ["no yogurt"].
3. **Retrieve**: query embedding → ChromaDB → top knowledge-base entries above
   a relevance threshold.
4. **Answer** (Gemini): system prompt (Bengali home-cook persona, 11 strict
   rules) + full recipe + retrieved knowledge + constraints + history.
5. Laravel persists both messages in one transaction, merges new constraints.

**Indexing flow**: `DishObserver` (created/updated/deleted) → job dispatched
`afterResponse` (recipe saves never wait) → FastAPI `/index/dish` → chunk,
embed, upsert. Bulk command: `php artisan ai:index-dishes`.

---

## 5. Key design decisions (interview gold)

- **Hybrid RAG, not pure retrieval.** A recipe is ~2 KB — it fits in the
  prompt. The current recipe is ALWAYS injected in full; retrieval only adds
  knowledge-base entries. This removes the classic RAG failure where retrieval
  misses a chunk and the model hallucinates. Retrieval is for what doesn't fit:
  knowledge across all recipes.
- **Stateless Python service.** All conversation state (sessions, messages,
  constraints) lives in MySQL, owned by Laravel and sent per-request. The AI
  service can restart or scale horizontally with zero state loss.
- **Query normalization solves multilingual retrieval.** Embedding models are
  weak on romanized Banglish; the LLM is near-perfect at it. So the LLM
  translates intent to English *before* embedding search — turning the weakest
  link into the strongest.
- **Constraint memory is extracted facts, not chat history.** "No garlic"
  is stored as structured data injected into every future prompt — reliable,
  visible to the user as chips, and user-deletable.
- **Deterministic serving calculator.** Quantity parsing + math in PHP, zero
  AI calls, impossible to hallucinate. AI only handles unparseable prose
  recipes and "to taste" items.
- **Zero modification of existing controllers.** Integration via an observer,
  a service class, a Livewire component, and additive migrations only.
- **Graceful degradation everywhere.** AI down → site fine, widget apologizes.
  Rate limits → automatic retry, then model fallback (per-model quota buckets).
  Indexing failure → logged, never breaks a recipe save.
- **Security**: timing-safe shared-secret auth between services; the AI
  service is never public; per-user rate limiting (8 msg/min); API docs
  auto-disabled in production.

---

## 6. Likely interview questions

**Why a separate Python service instead of calling Gemini from PHP?**
The embedding model and vector store are Python-native (sentence-transformers,
ChromaDB). Separation also isolates heavy ML dependencies, allows independent
scaling/deployment, and keeps the Laravel app clean.

**Why ChromaDB over FAISS?** FAISS is just an index — you build your own
persistence and metadata layer. Chroma gives persistence + metadata filtering
(filter by dish_id / doc_type) out of the box. Right tool at this scale.

**How do you prevent hallucination?** Full recipe injection (never retrieved),
a system prompt that forbids inventing quantities and requires flagging when
info comes from outside the recipe, retrieval score thresholds, and
deterministic math for scaling.

**How does Bengali/Banglish work?** Multilingual embedding model for the
vector space + LLM-based query normalization + a language-mirroring rule in
the system prompt (reply in the language of the user's last message).

**What would you improve next?** Streaming responses (SSE), paid Gemini tier
for real traffic, expanding the knowledge base, hybrid keyword+vector search,
and evaluation harness for answer quality.

**What was the hardest bug?** The live DB predated the codebase schema (old
prose recipes, no slug/steps columns). Fixed with a non-destructive
reconciliation migration + making the AI pipeline tolerant of unstructured
recipes — old and new recipes both work.

---

## 7. Quick troubleshooting

| Symptom | Fix |
|---|---|
| Widget says assistant unavailable | Is Docker running? `curl.exe http://localhost:8001/health` |
| `/health` connection refused | `docker compose up -d` in ai-service; wait 60s |
| DB errors on site | Start MySQL in XAMPP |
| "Invalid internal token" | `AI_SERVICE_TOKEN` (Laravel .env) must equal `INTERNAL_API_TOKEN` (ai-service/.env); then `php artisan config:clear` |
| Gemini quota error in chat | Wait a minute (retries are automatic); daily caps reset ~1-2 PM Bangladesh time |
| Old dish edits not searchable | `php artisan ai:index-dishes` re-syncs everything |

---

## 8. Where things live

```
├── app/
│   ├── Livewire/CookingAssistant.php      # chat widget (rate limit, cooking mode, scaler UI)
│   ├── Services/AiAssistant.php           # ONLY gateway to the Python service
│   ├── Services/ServingScaler.php         # deterministic quantity scaling
│   ├── Observers/DishObserver.php         # auto-index on create/update/delete
│   ├── Jobs/SyncDishIndex.php             # afterResponse indexing job
│   ├── Console/Commands/IndexAllDishes.php# php artisan ai:index-dishes
│   └── Models/ChatSession.php, ChatMessage.php
├── resources/views/livewire/cooking-assistant.blade.php
├── database/migrations/2026_07_18_*       # chat tables + schema reconciliation
├── DEPLOYMENT.md                          # production guide (cPanel + VPS)
└── ai-service/                            # the Python microservice
    ├── app/main.py, config.py             # FastAPI app, typed settings
    ├── app/core/security.py               # X-Internal-Token auth
    ├── app/services/                      # chunking, embeddings, vector_store,
    │                                      # llm (Gemini + fallback), chat, prompts
    ├── app/knowledge/bengali_knowledge.json  # editable Bengali cooking KB
    ├── tests/                             # pytest suite
    └── docker-compose.yml / Dockerfile    # dev; *.prod.yml for deployment
```

Tests: `php artisan test tests/Unit` and `pytest` (in ai-service venv).
