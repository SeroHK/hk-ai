# HK.AI (`hkai.news`) — Daily AI News, Without the Buzzwords

**HK.AI** is a full-stack **Laravel 11 + Vue 3 SPA** monorepo that aggregates AI news from official research labs, gaming outlets, YouTube podcasts, and tech publications—then enriches every story with a one-click **Technical ↔ ✨ Simple Mode** toggle that translates dense jargon into plain English with everyday analogies.

Crafted by **Heddy Kurniawan (HK)** (`@SeroHK`).

---

## Key Features

- **Technical ↔ ✨ Simple Mode Switch:** Smoothly cross-fades every headline and summary on the page between concise factual technical summaries and plain-English explanations—persisted in `localStorage`.
- **Multi-Source Ingestion Pipeline (`php artisan news:fetch`):** Pulls RSS 2.0, Atom, and YouTube Channel Atom feeds across 4 source types (`official`, `gaming`, `podcast`, `industry`), filters general gaming feeds by AI keywords, deduplicates by `guid` / `source_url`, and enriches stories with strict JSON output from any OpenAI-compatible LLM (Groq or Gemini).
- **Top Daily Digest & Smart Filtering:** 48-hour high-signal digest strip (`relevance_score >= 8`), category pills, source-type chips, `Latest` vs `Most Popular` sort, clickable tags, and 300ms debounced search.
- **Reader Engagement & Deep-Link Sharing:**
  - Session-deduplicated views via `IntersectionObserver` + original article clicks (`POST /api/news/{id}/view`).
  - Optimistic like button with pop animation and safe rollback (`POST /api/news/{id}/like`).
  - Local Saved Reading List (`Bookmark` icon + live navbar counter).
  - Shareable story URLs (`/?story=<slug>`) with clipboard copy / Web Share API fallback and spotlight highlight banner.
- **Feature-Flagged Ad/Support Strip (`VITE_ENABLE_ADS`):** Launches ad-free (`false`) with a sleek community support banner, or flips to a zero-layout-shift (`min-h-[130px]`) 2/3 sponsored + 1/3 support layout when enabled (`true`).
- **Creator Support Hub (`/support`):** Linktree-style page driven dynamically by `GET /api/support-links` with transparent affiliate disclosure labels and `rel="noopener noreferrer sponsored"`.

---

## Tech Stack

| Layer | Technology |
| --- | --- |
| **Backend** | Laravel 11 (PHP 8.2+), Eloquent ORM, REST API (`routes/api.php`) |
| **Database** | SQLite locally; PostgreSQL (Neon / Supabase) or MySQL in production |
| **Frontend** | Vue 3 (`<script setup>`), Vue Router 4, Tailwind CSS (`darkMode: 'class'`), Lucide icons, Vite |
| **AI Enrichment** | OpenAI-compatible HTTP client (Groq `llama-3.3-70b-versatile` or Gemini) with structured JSON output & 429 retry backoff |
| **Deployment** | Multi-stage `Dockerfile` (Node 20 + Composer + PHP 8.2-FPM/Nginx) + GitHub Actions 6-hour cron |

---

## Security & Resilience Hardening

- **XXE & DoS Defense on RSS/Atom Parsing:** Rejects XML containing `<!DOCTYPE` or `<!ENTITY`, parses with `LIBXML_NONET`, enforces a 5 MB payload cap, and uses a `Cache::lock` to prevent overlapping ingestion runs.
- **Prompt Injection & Output Sanitization:** Strips HTML/scripts from feed bodies, instructs the LLM to treat article text as untrusted data, and validates/sanitizes all returned JSON fields before persistence.
- **Safe URL Enforcement:** `NewsItem::sanitizeUrl()` and client-side `safeExternalUrl()` allow only `http://` and `https://` URLs (blocking `javascript:` / `data:` payloads), and the Vue frontend avoids `v-html` completely.
- **Timing-Safe Cron Auth:** `POST /api/cron/fetch-news` validates `X-Cron-Secret` via `hash_equals()` and fails closed (`503`) if `CRON_SECRET` is unset or shorter than 16 characters.
- **Rate Limiting & Atomic Counters:** Throttled API endpoints (`120/min` reads, `60/min` views, `30/min` likes, `5/min` cron), strict query validation (including `ids` cap and LIKE wildcard escaping), and atomic SQL `increment`/`decrement` floored at `0`.
- **Defense-in-Depth Headers:** Global `SecurityHeaders` middleware adds `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`, and `HSTS` in production.

---

## Local Development Setup

### 1. Install Dependencies & Configure Environment
```bash
composer install
npm ci
cp .env.example .env
php artisan key:generate
```

Configure your `.env` (SQLite works out of the box):
```env
APP_NAME="HK.AI"
DB_CONNECTION=sqlite

LLM_BASE_URL=https://api.groq.com/openai/v1
LLM_API_KEY=your_groq_or_gemini_api_key
LLM_MODEL=llama-3.3-70b-versatile

CRON_SECRET=replace-with-a-random-32-char-secret
VITE_ENABLE_ADS=false
```

### 2. Migrate & Seed Demo Stories
```bash
php artisan migrate --seed
```
This seeds 12 pre-enriched AI stories (`NewsDemoSeeder`) and the creator support links (`SupportLinkSeeder`) so the app looks populated immediately.

### 3. Run Locally
In two terminals:
```bash
php artisan serve
npm run dev
```
Open `http://127.0.0.1:8000`.

### 4. Fetch Live AI News Manually
```bash
# Preview feed parsing without calling the LLM
php artisan news:fetch --dry-run --limit=3

# Fetch and enrich live stories via your configured LLM
php artisan news:fetch --limit=5
```

### 5. Run Automated Tests
```bash
php artisan test
```

---

## REST API Reference

| Method | Endpoint | Description |
| --- | --- | --- |
| `GET` | `/api/news` | Paginated feed (`12`/page) with `category`, `source_type`, `search`, `ids`, `sort` (`latest` \| `popular`), plus `featured_digest` (top 4 from last 48h). |
| `GET` | `/api/news/{slug}` | Fetch a single story by slug for deep-linked `/?story=<slug>` shares. |
| `POST` | `/api/news/{id}/view` | Atomically increment `views_count` (throttled `60/min`). |
| `POST` | `/api/news/{id}/like` | Body `{ "action": "like" \| "unlike" }`; atomically updates `likes_count` with floor `0` (throttled `30/min`). |
| `GET` | `/api/support-links` | Returns active support links grouped into `direct_support`, `affiliate_tools`, and `socials`. |
| `POST` | `/api/cron/fetch-news` | Triggers `php artisan news:fetch`; requires `X-Cron-Secret` header matching `CRON_SECRET`. |

---

## Free Cloud Deployment (Render + Neon/Supabase Postgres + GitHub Actions)

1. **Create a Free PostgreSQL Database** on [Neon](https://neon.tech) or [Supabase](https://supabase.com) and copy the connection details.
2. **Deploy Container on [Render](https://render.com) (or Koyeb):**
   - Connect your `SeroHK/hk-ai` GitHub repo and choose **Docker** runtime (automatically uses `./Dockerfile`).
   - Set environment variables:
     - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-app.onrender.com`
     - `APP_KEY=base64:...` (generate locally with `php artisan key:generate --show`)
     - `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT=5432`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE=require`
     - `LLM_BASE_URL`, `LLM_API_KEY`, `LLM_MODEL`
     - `CRON_SECRET` (strong random 32+ char secret)
     - `AUTO_SEED_DEMO=true` (optional on first deploy, then set to `false`)
   - Set Health Check Path to `/up`.
3. **Enable Automated 6-Hour News Fetching (GitHub Actions):**
   - In GitHub repo **Settings → Secrets and variables → Actions**, add:
     - `APP_URL` = `https://your-app.onrender.com`
     - `CRON_SECRET` = same secret set on Render
   - `.github/workflows/fetch-news.yml` will automatically trigger `POST /api/cron/fetch-news` every 6 hours (and can be triggered manually via **Actions → Fetch Daily AI News → Run workflow**).

---

## License

MIT — Crafted by **Heddy Kurniawan (HK)**.
