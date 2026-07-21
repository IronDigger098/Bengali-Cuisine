# 🍛 Bengali Cuisine — AI-Powered Recipe Platform

A full-stack recipe-sharing platform for authentic Bengali food, built with the **TALL stack** (Tailwind CSS, Alpine-style interactivity via Livewire, Laravel 11, Livewire 3) — extended with an **AI Cooking Assistant** that behaves like an experienced Bengali home cook.

Users can share recipes with photos, structured ingredients and step-by-step instructions, rate and review each other's dishes, and build a list of favorites — with live search and filtering, role-based authorization, and a personal dashboard.

On any recipe page, an AI chat assistant answers questions about *that specific recipe* — in **Bengali, English, or Banglish** (`"amar doi nai"`) — suggesting authentic ingredient substitutions, rescuing cooking mistakes, rescaling servings, and guiding you step-by-step. It's built as a **Retrieval-Augmented Generation (RAG)** system: the Laravel app talks to a separate Python (FastAPI) microservice combining a multilingual embedding model, a ChromaDB vector store, and the Google Gemini API.

## 📸 Screenshots

| Home | Browse & Live Search | Recipe Details |
|---|---|---|
| ![Home](docs/screenshots/home.png) | ![Browse](docs/screenshots/browse.png) | ![Recipe](docs/screenshots/recipe.png) |

![Dashboard](docs/screenshots/dashboard.png)

## ✨ Features

**🤖 AI Cooking Assistant** *(new)*
- **Recipe-aware chat** — always knows the current recipe's ingredients, spices, steps and quantities without being told
- **Multilingual** — understands Bangla, English and romanized Banglish (`"amar peyaj nai"`), and replies in the user's language
- **Ingredient substitution** — authentic Bengali alternatives (no yogurt, no garlic, no mustard oil…)
- **Mistake recovery** — practical fixes for too salty, watery curry, burnt onions, undercooked rice, broken fish…
- **Serving calculator** — deterministic ingredient scaling (exact math for structured recipes, AI fallback for prose recipes)
- **Step-by-step cooking mode** — guided one step at a time; the assistant remembers your current step
- **Conversation memory** — remembers constraints like "no garlic" and never contradicts them (shown as removable chips)
- **Beginner explanations** — turns technique jargon (phoron, bhuna, kasha) into plain language

**Recipes**
- Full CRUD for recipes with photo upload, categories (veg / non-veg / dessert), difficulty, prep & cook time, servings
- Structured ingredients, spices and numbered cooking steps
- Optional YouTube video tutorial per recipe (privacy-friendly `youtube-nocookie` embed)
- SEO-friendly slugs with route-model binding

**Community**
- Star ratings & written reviews (one per user per dish; can't review your own)
- Favorites with toggle, live counts
- User profiles with avatar, bio and editable account details

**Search & Discovery**
- Live search-as-you-type across names, ingredients and spices (Livewire, debounced)
- Category filter, rating/latest sorting, URL-synced query state, pagination

**Auth & Authorization**
- Login with username *or* email, remember-me, session hardening
- Policy-based authorization: owners manage their own content, admins manage everything
- Role system (user / admin)

**Engineering**
- Form Request validation classes, Eloquent scopes & accessors, eager loading (no N+1)
- Feature test suite (auth, CRUD, policies, reviews, favorites) on in-memory SQLite
- GitHub Actions CI: code style (Pint) + asset build + tests
- Database factories & seeders — one command gives you a fully populated demo

## 🏗️ AI Architecture

```
Browser (Blade + Livewire 3 + Tailwind + Alpine)
    │
Laravel 11  ──►  MySQL   (users, dishes, reviews, favorites, chat_sessions, chat_messages)
    │
    │  REST + X-Internal-Token (shared secret)
    ▼
FastAPI microservice (Docker)
    ├── Sentence-Transformers  (paraphrase-multilingual-MiniLM-L12-v2)
    ├── ChromaDB               (recipe chunks + Bengali cooking knowledge base)
    └── Google Gemini API
```

**Chat flow (`POST /chat`):** normalize the user's message into an English retrieval query (Gemini) → retrieve knowledge-base entries (ChromaDB) → answer with the **full recipe always injected** plus retrieved knowledge, remembered constraints and history (Gemini). Conversation state lives in MySQL, so the Python service stays stateless and horizontally scalable.

**Design highlights**
- **Hybrid RAG** — the current recipe is *always* injected in full (never retrieved), eliminating the classic "retrieval missed a chunk → hallucination" failure. Retrieval only augments with cross-recipe cooking knowledge.
- **LLM query normalization** solves multilingual retrieval — the model translates Banglish/Bangla intent to English *before* the vector search, turning the embedding model's weakest input into its strongest.
- **Zero modification** of existing Laravel controllers — the AI integrates via a model observer, a service class, a Livewire component and additive migrations only.
- **Graceful degradation** — if the AI service is down, the website works normally and the widget simply shows an "unavailable" message.

See **[PROJECT-GUIDE.md](PROJECT-GUIDE.md)** for the full architecture write-up, design-decision rationale and a demo script.

## 🧱 Tech Stack

| Layer | Technology |
|---|---|
| Backend | Laravel 11, PHP 8.2+ |
| Frontend | Blade, Tailwind CSS 3, Livewire 3, Alpine.js |
| Database | MySQL (SQLite in-memory for tests) |
| AI service | Python 3.11, FastAPI, Docker |
| Embeddings | sentence-transformers (multilingual MiniLM) |
| Vector store | ChromaDB |
| LLM | Google Gemini |
| Build | Vite |
| CI | GitHub Actions, Laravel Pint, PHPUnit |

## 🗂 Data Model

```
                    ┌─────────┐
        ┌───────────│  USERS  │───────────┐
        │           └────┬────┘           │
        │ shares         │ writes         │ saves
        ▼                ▼                ▼
   ┌─────────┐      ┌─────────┐      ┌───────────┐
   │ DISHES  │─────▶│ REVIEWS │      │ FAVORITES │
   └────┬────┘      └─────────┘      └───────────┘
        │  ▲ (dishes are also reviewed & favorited)
        │ discussed in
        ▼
 ┌───────────────┐      ┌───────────────┐
 │ CHAT_SESSIONS │─────▶│ CHAT_MESSAGES │
 └───────────────┘      └───────────────┘
   (per user + dish)      (user / assistant turns)
```

| Table | Key columns | Purpose |
|---|---|---|
| **users** | `id`, `name`, `username` (UK), `email` (UK), `role`, `photo` | Accounts & roles (user / admin) |
| **dishes** | `id`, `user_id` (FK), `name`, `slug` (UK), `category`, `ingredients`, `spices`, `steps`, `difficulty` | Recipes |
| **reviews** | `id`, `user_id` (FK), `dish_id` (FK), `rating`, `body` | Star ratings & comments |
| **favorites** | `user_id` (FK), `dish_id` (FK) | Saved recipes (pivot) |
| **chat_sessions** | `id`, `user_id` (FK), `dish_id` (FK), `constraints` (JSON), `current_step` | One AI conversation per user per recipe; remembers constraints & cooking-mode step |
| **chat_messages** | `id`, `chat_session_id` (FK), `role`, `content`, `meta` (JSON) | Every user & assistant turn |

## 🚀 Getting Started

**Requirements:** PHP 8.2+, Composer, Node 20+, MySQL (or change `DB_CONNECTION` to sqlite). For the AI assistant: Docker Desktop and a [Google Gemini API key](https://aistudio.google.com).

### 1. Laravel app

```bash
git clone <your-repo-url>
cd bengali-cuisine

# Backend
composer install
cp .env.example .env
php artisan key:generate

# Configure DB credentials in .env, then:
php artisan migrate --seed
php artisan storage:link

# Frontend
npm install
npm run build   # or: npm run dev (during development)

php artisan serve
```

**Demo accounts** (seeded, password `password`):

| Role | Username | Email |
|---|---|---|
| Admin | `admin` | admin@example.com |
| User | `demo` | demo@example.com |

### 2. AI Cooking Assistant (optional)

The website runs fully without it; the chat widget just shows "unavailable" if the service is off.

```bash
cd ai-service
cp .env.example .env
# In ai-service/.env set:
#   INTERNAL_API_TOKEN=<python -c "import secrets; print(secrets.token_hex(32))">
#   GEMINI_API_KEY=<your key>
docker compose up -d --build      # first run downloads the embedding model (~few min)
curl http://localhost:8001/health # -> {"status":"ok",...}
```

Then add to the **Laravel** `.env` (same token as above) and index existing recipes:

```bash
# .env
AI_SERVICE_URL=http://localhost:8001
AI_SERVICE_TOKEN=<same value as INTERNAL_API_TOKEN>
```

```bash
php artisan ai:index-dishes       # index recipes into the vector store
```

Log in, open any recipe, and click the **Cooking Assistant** button (bottom-right).

> **Security:** never commit `.env` files. Use a fresh `INTERNAL_API_TOKEN` and Gemini key for production, and keep `APP_DEBUG=false`. See **[DEPLOYMENT.md](DEPLOYMENT.md)**.

## 🧪 Tests

```bash
php artisan test                                                       # Laravel
cd ai-service && pytest tests/test_chunking.py tests/test_prompts.py    # Python AI service
```

Laravel feature tests cover registration & login (username and email), dish CRUD with file uploads, owner/admin authorization via policies, review rules (no self-review, no duplicates, rating bounds) and favorite toggling. Unit tests cover the deterministic serving scaler and constraint-memory logic. The Python suite covers recipe chunking and prompt assembly.

## 📁 Project Structure Highlights

```
app/
├── Http/
│   ├── Controllers/          # Thin controllers (Auth, Dish, Review, Favorite, Profile, Dashboard, Home) — unchanged by the AI work
│   └── Requests/             # Form Request validation classes
├── Livewire/
│   ├── DishSearch.php        # Live search / filter / sort component
│   └── CookingAssistant.php  # AI chat widget (rate limit, cooking mode, serving scaler)
├── Services/
│   ├── AiAssistant.php       # the only gateway to the Python microservice
│   └── ServingScaler.php     # deterministic ingredient scaling
├── Observers/DishObserver.php  # auto-index recipes on create/update/delete
├── Jobs/SyncDishIndex.php      # queued indexing (runs after the response)
├── Models/                   # User, Dish, Review, ChatSession, ChatMessage
└── Policies/                 # DishPolicy, ReviewPolicy (admin override via before())

ai-service/                    # Python FastAPI RAG microservice
├── app/services/             # chunking, embeddings, vector_store, llm, chat, prompts
├── app/knowledge/bengali_knowledge.json  # editable Bengali cooking knowledge base
├── tests/
└── docker-compose.yml / Dockerfile
```

## 📜 License

Open-sourced under the [MIT license](https://opensource.org/licenses/MIT).
