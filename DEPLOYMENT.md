# Deployment Guide — Bengali Cuisine + AI Cooking Assistant

The application deploys as two parts. The Laravel site runs on cPanel shared
hosting the same way any Laravel app does. The AI microservice (`ai-service/`)
cannot run on shared hosting — it needs Docker — so it runs on one small Linux
server and the two talk over HTTPS. If the AI server is down, the site works
normally; only the chat widget shows an "unavailable" message.

## Part 1 — AI service on a VPS

Any small Ubuntu server works: a $6/month DigitalOcean/Hetzner droplet with
2 GB RAM, or Oracle Cloud's Always-Free ARM VM (free, 24 GB RAM — good student
option). You also need a subdomain, e.g. `ai.your-domain.com`, with an A record
pointing at the server's IP.

On the server:

```bash
# 1. Install Docker
curl -fsSL https://get.docker.com | sh

# 2. Get the code (only the ai-service folder matters here)
git clone <your-repo-url> app && cd app/ai-service

# 3. Create the production .env
cp .env.example .env
nano .env
#    ENVIRONMENT=production
#    INTERNAL_API_TOKEN=<generate a NEW one: python3 -c "import secrets; print(secrets.token_hex(32))">
#    GEMINI_API_KEY=<a NEW key from aistudio.google.com>
#    GEMINI_MODEL=gemini-3-flash-preview   (best quality for real users)

# 4. Set your domain in the Caddyfile
nano Caddyfile     # replace ai.your-domain.com

# 5. Launch (Caddy gets the HTTPS certificate automatically)
docker compose -f docker-compose.prod.yml up -d --build

# 6. Verify from anywhere
curl https://ai.your-domain.com/health
```

Note: in production mode the interactive API docs (`/docs`) are disabled
automatically, and every endpoint except `/health` requires the internal token.

## Part 2 — Laravel on cPanel

Deploy the Laravel app as usual for shared hosting (upload or git, point the
domain's document root at `public/`, create the MySQL database and import your
data, `composer install --no-dev` if SSH is available). Then set the production
`.env`:

```
APP_ENV=production
APP_DEBUG=false
APP_KEY=<run php artisan key:generate, or copy your existing key>

DB_...=<cPanel MySQL credentials>

AI_SERVICE_URL=https://ai.your-domain.com
AI_SERVICE_TOKEN=<the SAME new token you put on the VPS>
```

Finish with (via SSH or a temporary cron job):

```
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan storage:link
php artisan ai:index-dishes      # fills the vector index on the VPS
```

## Go-live checklist

- [ ] NEW `INTERNAL_API_TOKEN` generated for production (never reuse the dev one)
- [ ] NEW Gemini API key created for production; old dev keys deleted at aistudio.google.com
- [ ] Gemini quota decision made: free tier (~20 requests/day on flash models — fine
      for a demo, not for real users) or pay-as-you-go billing enabled (flash is cheap)
- [ ] `APP_DEBUG=false` on cPanel — never expose stack traces publicly
- [ ] `https://ai.your-domain.com/health` returns `"environment": "production"`
- [ ] `php artisan ai:index-dishes` reports every dish indexed
- [ ] Open a recipe on the live site, log in, chat in Bangla + English — replies arrive
- [ ] MySQL backups scheduled in cPanel; VPS: `docker compose ... up -d` survives reboot
      (it does — `restart: always`)

## Updating later

New recipes index automatically (observer). After editing the Bengali knowledge
base (`ai-service/app/knowledge/bengali_knowledge.json`), redeploy the service:
`docker compose -f docker-compose.prod.yml up -d --build` — seeding is idempotent.
To pin exact Python dependency versions after a working build:
`docker compose exec ai-service pip freeze > requirements.lock`.
