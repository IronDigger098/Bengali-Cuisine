# 🍛 Bengali Cuisine — Recipe Sharing Platform

A full-stack recipe-sharing platform for authentic Bengali food, built with the **TALL stack** (Tailwind CSS, Alpine-style interactivity via Livewire, Laravel 11, Livewire 3).

Users can share recipes with photos, structured ingredients and step-by-step instructions, rate and review each other's dishes, and build a list of favorites — with live search and filtering, role-based authorization, and a personal dashboard.

## 📸 Screenshots

| Home | Browse & Live Search | Recipe Details |
|---|---|---|
| ![Home](docs/screenshots/home.png) | ![Browse](docs/screenshots/browse.png) | ![Recipe](docs/screenshots/recipe.png) |

![Dashboard](docs/screenshots/dashboard.png)

## ✨ Features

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

## 🧱 Tech Stack

| Layer | Technology |
|---|---|
| Backend | Laravel 11, PHP 8.2+ |
| Frontend | Blade, Tailwind CSS 3, Livewire 3 |
| Database | MySQL (SQLite in-memory for tests) |
| Build | Vite |
| CI | GitHub Actions, Laravel Pint, PHPUnit |

## 🗂 Data Model

```mermaid
erDiagram
    USERS ||--o{ DISHES : "shares"
    USERS ||--o{ REVIEWS : "writes"
    USERS ||--o{ FAVORITES : "saves"
    DISHES ||--o{ REVIEWS : "receives"
    DISHES ||--o{ FAVORITES : "is saved as"

    USERS {
        bigint id PK
        string name
        string username UK
        string email UK
        string role
        string photo
    }
    DISHES {
        bigint id PK
        bigint user_id FK
        string name
        string slug UK
        string category
        text ingredients
        text spices
        longtext steps
        string difficulty
    }
    REVIEWS {
        bigint id PK
        bigint user_id FK
        bigint dish_id FK
        tinyint rating
        text body
    }
    FAVORITES {
        bigint user_id FK
        bigint dish_id FK
    }
```

## 🚀 Getting Started

**Requirements:** PHP 8.2+, Composer, Node 20+, MySQL (or change `DB_CONNECTION` to sqlite)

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

## 🧪 Tests

```bash
php artisan test
```

Feature tests cover registration & login (username and email), dish CRUD with file uploads, owner/admin authorization via policies, review rules (no self-review, no duplicates, rating bounds) and favorite toggling.

## 📁 Project Structure Highlights

```
app/
├── Http/
│   ├── Controllers/     # Thin controllers (Auth, Dish, Review, Favorite, Profile, Dashboard, Home)
│   └── Requests/        # Form Request validation classes
├── Livewire/
│   └── DishSearch.php   # Live search / filter / sort component
├── Models/              # User, Dish, Review — scopes, accessors, relationships
└── Policies/            # DishPolicy, ReviewPolicy (admin override via before())
```

## 📜 License

Open-sourced under the [MIT license](https://opensource.org/licenses/MIT).
