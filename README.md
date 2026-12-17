<div align="center">

# Laravel AI Playground

### Test, Compare, Benchmark, and Ship **OpenAI**, **Anthropic Claude**, and **Google Gemini** in Laravel — with One-Click Runnable Code Export

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/badge/PHP-8.3%2B%20%7C%208.4-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.3+">
  <img src="https://img.shields.io/badge/Laravel_AI_SDK-v1.6-6366F1?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel AI SDK">
  <img src="https://img.shields.io/badge/Filament-5.x-FDAE4B?style=for-the-badge&logo=filament&logoColor=black" alt="Filament 5">
  <img src="https://img.shields.io/badge/Livewire-4.x-FB70A9?style=for-the-badge&logo=livewire&logoColor=white" alt="Livewire 4">
  <img src="https://img.shields.io/badge/Tailwind_CSS-4.x-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white" alt="Tailwind CSS 4">
  <img src="https://img.shields.io/badge/Pest-52%20Tests%20Passing-10B981?style=for-the-badge&logo=pest&logoColor=white" alt="Pest Tests">
  <img src="https://img.shields.io/badge/Larastan-Level%206%20%E2%9C%93-0EA5E9?style=for-the-badge" alt="Larastan Level 6">
</p>

<p align="center">
  <strong>Stop juggling three provider consoles, fragile ad-hoc scripts, and guesswork token costs.</strong><br>
  Build, benchmark, govern, and export production-ready Laravel AI workflows from a single self-hosted workbench.
</p>

<p align="center">
  <a href="#-visual-tour">Visual Tour</a> •
  <a href="#-business-value--time-savings">Business ROI &amp; Time Savings</a> •
  <a href="#-complete-feature-breakdown">All Features</a> •
  <a href="#-every-opportunity-this-unlocks">Use Cases</a> •
  <a href="#-security--privacy-by-design">Security</a> •
  <a href="#-5-minute-quickstart">Quickstart</a> •
  <a href="docs/DEPLOYMENT.md">Deployment Guide</a>
</p>

<br>

![Laravel AI Playground Hero](docs/screenshots/01-home-hero.png)

</div>

---

## Why Laravel AI Playground?

Shipping AI features in a real Laravel business usually burns weeks on repetitive plumbing: wiring OpenAI, Anthropic, and Google SDKs separately, debugging why a reasoning model rejected `temperature`, building SSE streaming without nginx buffering bugs, rewriting prompt tests into Laravel code, and worrying about runaway API spend or leaked keys.

**Laravel AI Playground solves all of it out of the box.** It is a complete, production-hardened Laravel 13 application powered by the official **`laravel/ai` SDK** that lets developers, product teams, agencies, and founders:

1. **Test and stream** OpenAI, Anthropic Claude, and Google Gemini from one unified workspace.
2. **Compare 2 or 3 models concurrently** side-by-side (including unbiased **Blind Mode** voting, automatic **Fastest** & **Cheapest** badges, and fault-isolated streams).
3. **Prototype advanced AI patterns** visually: **Structured JSON Output**, **Sandboxed Tool Calling**, and **Vision & PDF Document analysis**.
4. **Export syntax-verified Laravel code** (`php -l` tested) from any run — Agent class, SSE streaming controller, plain `Http::` client, cURL, and `.env` lines — so experiments become production commits in seconds.
5. **Control every dollar and every key** with encrypted BYOK storage, runtime on-demand providers (`AiManager::build()`), atomic reserve-then-settle platform budget caps, rate limits, and a full Filament 5 admin panel.

---

## Business Value & Time Savings

### How Much Engineering & Operational Time Does This Save?

Building a multi-provider AI workbench, cost-governance layer, admin CMS, and code-export pipeline from scratch typically takes **4–6 weeks of senior Laravel engineering time (160–240 hours)**. Deploying this repository gives your team that entire foundation on Day 1 — and keeps saving hours every single week:

| Business Workflow | Traditional Way (Without This App) | With Laravel AI Playground | Estimated Time Saved |
|---|---|---|---|
| **Evaluating OpenAI vs. Claude vs. Gemini** | Open 3 tabs, copy-paste prompts manually, track latency & pricing in spreadsheets | One prompt → 3 concurrent SSE streams with **Fastest**, **Cheapest**, and **Blind Mode** voting | **70–85% faster** model selection (~3–5 hrs/week) |
| **Turning Prompt Experiments into Laravel Code** | Hand-write Agent classes, SSE controllers, `Http::` fallbacks, and cURL test commands | 1-click **Laravel Code Export** (Agent, SSE Controller, `Http::`, cURL, `.env` — `php -l` verified) | **2–4 hours saved per AI feature** |
| **Updating Models & Pricing When Providers Launch New Models** | Hardcode model IDs in PHP/Blade, redeploy every time a model or price changes | Edit or add models, capabilities & USD pricing live in **Filament 5 Admin** — zero code deploy | **Zero engineering deploys** for catalog updates |
| **Preventing Runaway AI Spend & Abuse** | Discover surprise $1,000+ bills on next month's invoice | **Atomic reserve-then-settle** daily/monthly budget caps (`SELECT ... FOR UPDATE`), per-user & per-IP rate limits, concurrent stream limits, and admin email alerts | **100% hard-cap spend protection** |
| **Structured JSON & Tool Calling Prototyping** | Write throwaway Artisan commands to test JSON schemas and tool loops | Visual **JSON Schema Builder** + validated output + **Tool Call Trace** timeline in browser | **4–8 hours saved per integration** |
| **Team Prompt Reuse & Bilingual Operations** | Prompts scattered in Slack messages and Notion docs | Shared **Prompt Library** with 33+ English & Bangla templates, auto `{{variable}}` forms, and 1-click launch | **30–60 min/day per team member** |
| **Building an Internal / Public AI SaaS Foundation** | Build auth, 2FA, BYOK encryption, history, sharing, blog, SEO, Filament admin & security headers yourself | Complete, tested, Larastan Level 6 codebase ready to brand, extend, or deploy | **160–240 engineering hours saved upfront** |

---

## Every Opportunity This Unlocks

Whether you are an agency, SaaS founder, engineering leader, or solo Laravel developer, you can use **Laravel AI Playground** in multiple high-leverage ways:

- **Launch a Public Developer SaaS or Community Workbench**: Turn on registration, let developers bring their own encrypted keys (zero AI COGS for you!), optionally enable the captcha-protected **Guest Demo** on cheap models with hard daily/monthly budget caps, and grow organic traffic with built-in SEO (`/models`, `/templates`, `/compare`, `/docs`, `/blog`, `/sitemap.xml`, JSON-LD).
- **Deploy as a Private Internal AI Hub for Your Company**: Give engineering, marketing, operations, and support teams one governed workspace with shared company prompt templates, encrypted key isolation, daily run limits, and full cost attribution by user and provider.
- **Accelerate Client AI Delivery (Agencies & Consultants)**: Run live client workshops in **Compare Mode** (with Blind Voting) to prove which model delivers the best accuracy-to-cost ratio, share read-only `noindex` result snapshots (`/s/{token}`), and export production Laravel code straight into the client's codebase.
- **Cut Monthly AI API Bills by 40–80%**: Use side-by-side benchmarking and per-run decimal cost metrics (`cost_usd`) to identify where fast low-cost models (`gpt-6-luna`, `claude-haiku-5-5`, `gemini-3.1-flash-lite`) match flagship quality at a fraction of the price.
- **Teach & Onboard Laravel Teams on `laravel/ai`**: Use the live Request/Response Inspector, safe sandboxed Tool Calling lab, and runnable Agent/Controller exports as a hands-on training platform for PHP/Laravel developers adopting AI.
- **Support English & Bangla Workflows Out of the Box**: Includes curated bilingual English & Bangla templates for translation, technical writing, customer support, and meeting summaries — immediately valuable for South Asian and global teams.

---

## Visual Tour

### 1. Three-Panel Streaming Playground (`/playground`)
Multi-turn conversations with pin/rename/delete/search, real-time SSE streaming, safe sanitized Markdown rendering, per-answer metrics (`in/out tokens`, `estimated cost`, `TTFT`, `total latency`), sanitized Request/Response Inspector, Markdown/JSON export, keyboard shortcuts (`Ctrl/Cmd+Enter` to run, `Esc` to stop), and **capability-driven parameters** (unsupported controls like `temperature` on reasoning models hide automatically).

![Streaming Playground Workspace](docs/screenshots/03-playground.png)

### 2. Side-by-Side Compare Mode (`/app/compare`) & Advanced Labs (`/labs`)
Compare 2 or 3 models concurrently over independent SSE streams (a failure in one column never interrupts the others) with **Blind Mode** voting, or switch to **Advanced Labs** for visual Structured Output JSON schema building, safe Tool Calling traces, and private Vision/PDF analysis.

<table>
  <tr>
    <td width="50%">
      <strong>Concurrent Compare Mode + Blind Voting</strong><br><br>
      <img src="docs/screenshots/04-compare-mode.png" alt="Compare Mode">
    </td>
    <td width="50%">
      <strong>Advanced Labs — Visual JSON Schema Builder</strong><br><br>
      <img src="docs/screenshots/05-advanced-labs.png" alt="Advanced Labs">
    </td>
  </tr>
</table>

### 3. Runnable Laravel Code Export (`/runs/{run}/code`) & Live Model Registry (`/models`)
Export any completed run into five copy-ready formats — **Laravel AI SDK Agent**, **SSE Streaming Controller**, **Plain `Http::` Client**, **cURL**, and **`.env` lines** (keys referenced only via `env()`). Browse the live database-backed catalog of capabilities, context limits, USD pricing per 1M tokens, and verified dates.

<table>
  <tr>
    <td width="50%">
      <strong>Runnable Laravel Code Export (5 Tabs)</strong><br><br>
      <img src="docs/screenshots/06-code-export.png" alt="Laravel Code Export">
    </td>
    <td width="50%">
      <strong>Live Database-Backed Models &amp; Pricing</strong><br><br>
      <img src="docs/screenshots/02-models-pricing.png" alt="Live Models and Pricing">
    </td>
  </tr>
</table>

### 4. User Usage Analytics (`/dashboard`) & Filament 5 Admin Panel (`/admin`)
Track personal runs, daily limits, token totals, provider latency, and 14-day spend on the user dashboard — and govern the entire platform from the admin-only Filament 5 control plane with spend/error-rate KPIs, model latency tables, CMS, settings, and audit logs.

<table>
  <tr>
    <td width="50%">
      <strong>User Usage &amp; Cost Dashboard</strong><br><br>
      <img src="docs/screenshots/07-usage-dashboard.png" alt="Usage Dashboard">
    </td>
    <td width="50%">
      <strong>Filament 5 Admin Dashboard (Admins Only)</strong><br><br>
      <img src="docs/screenshots/08-admin-panel.png" alt="Filament 5 Admin Panel">
    </td>
  </tr>
</table>

---

## Complete Feature Breakdown

### Core AI Workbench
- **Three Frontier Providers via Official `laravel/ai` SDK**: OpenAI, Anthropic Claude, and Google Gemini through one unified `PlaygroundRunner` service — never silently switching providers when you are testing a specific one.
- **Database-Driven Capability Registry**: Every model stores flags for `streaming`, `system_prompt`, `temperature`, `top_p`, `vision`, `documents`, `structured_output`, `tools`, and `reasoning`, plus `context_window`, `max_output`, decimal `input_price_per_mtok` & `output_price_per_mtok`, `is_default`, `is_demo_allowed`, and `checked_at`.
- **Real-Time Server-Sent Events (SSE) Streaming**: Releases the PHP session lock (`session()->save()`) before streaming, emits `X-Accel-Buffering: no`, supports instant **Stop** cancellation via `AbortController`, and preserves partial text and usage on mid-stream errors or cancellations.
- **Honest Decimal Cost Estimation**: Calculated with `bcmath` on `decimal` columns (never `float`). When a provider omits token usage, the UI displays **`estimate unavailable`** instead of a misleading `$0.00`.
- **Friendly Provider Error Mapping**: Translates raw upstream failures into clear codes and actionable messages (`invalid_key`, `quota_exceeded`, `rate_limited`, `model_unavailable`, `context_too_long`, `content_blocked`, `timeout`, `overloaded`).

### Compare, Prompt Library & Advanced Labs
- **Concurrent Compare Mode (`/app/compare`)**: Runs 2 or 3 independent SSE fetches in parallel (`Promise.allSettled`), isolates per-column errors, highlights **Fastest** and **Cheapest**, and supports **Blind Mode** (hiding provider & model badges until the user votes).
- **Prompt Library (`/app/templates` & `/templates`)**: 33 seeded system templates across **Laravel**, **Coding**, **Writing**, **Marketing**, **Data Extraction**, and **Bangla & English**. Automatically extracts `{{variable}}` placeholders into a live form, supports duplicating, saving from any run, CRUD on personal templates, and 1-click launch into Playground.
- **Lab 1 — Structured Output**: Visual schema builder (`string`, `integer`, `number`, `boolean`, `array<string>`, required flags), server-side JSON schema validation via `DynamicSchemaBuilder`, and highlighted schema warnings.
- **Lab 2 — Safe Tool Calling**: Includes only safe, read-only/in-memory demo tools (`CalculatorTool`, `CurrentTimeTool`, `ProductSearchTool`), hard-capped steps (max 5), and a structured call/argument/result trace viewer. Zero shell execution, zero raw SQL, zero arbitrary outbound URL fetches.
- **Lab 3 — Vision & Documents**: Validates MIME (`jpg`, `jpeg`, `png`, `webp`, `pdf`) and file size (max 10 MB), stores uploads on the private `local` disk, and automatically deletes them after **24 hours** via the scheduled `attachments:prune` command.
- **Capability-Gated UI**: Every lab automatically disables with a clear explanation when the selected model lacks the required capability.

### Code Export, History, Sharing & Analytics
- **5-Tab Laravel Code Export (`/runs/{run}/code`)**: Runnable `laravel/ai` Agent class, SSE streaming Controller + route, plain `Http::` client tailored to OpenAI/Anthropic/Gemini REST schemas, cURL command, and `.env` lines — all keys strictly via `env()`.
- **Searchable Run History (`/history`)**: Filter by keyword, provider, model, status, date range, and min/max cost.
- **Revocable Share Links (`/s/{token}`)**: Cryptographically random 48-char tokens, configurable expiry (1/7/30 days), instant revoke, `noindex, nofollow` meta + `X-Robots-Tag` header, explicit privacy warning before publishing, and **attachments always excluded**.
- **Conversation Export**: Export any multi-turn thread as clean **Markdown (`.md`)** or structured **JSON (`.json`)**.
- **Usage Dashboard (`/dashboard`)**: Total runs, daily quota progress, input/output tokens, estimated total cost, per-provider breakdown (with average latency), and 14-day daily activity table.

### Auth, Admin, Public Site & Operations
- **Complete Auth & Optional 2FA**: Register, throttled login, email verification, password reset, profile management, full account & file deletion, and built-in TOTP 2FA with inline SVG QR codes and one-time recovery codes.
- **Role-Based Access & Policies**: `UserPolicy`, `UserApiKeyPolicy`, `ConversationPolicy`, `ComparisonPolicy`, `RunPolicy`, `PromptTemplatePolicy`, `ShareLinkPolicy`. Normal users and suspended accounts receive `403` on `/admin` and Horizon.
- **Complete Public Site & SEO**: `/`, `/features`, `/models`, `/compare`, `/templates`, `/docs`, `/blog`, `/blog/{slug}`, `/about`, `/contact` (honeypot + captcha spam protection), `/privacy`, `/terms`, `/sitemap.xml`, `/robots.txt`, Open Graph, canonical links, JSON-LD, and custom `403`, `404`, `419`, `429`, `500`, `503` pages.
- **Filament 5 Admin Panel (`/admin`)**:
  - KPI widgets: Runs Today, Spend Today, Spend This Month, 24h Error Rate, Model Latency & Volume, Top Users
  - Full management of Providers (with **Test connection**), Models, Users, Prompt Templates, Pages, Blog Posts, FAQs, Contact Messages, Share Links, Run Telemetry, Audit Logs, and Platform Settings
  - Configurable `data:prune-retention` daily cleanup command

---

## Architecture

```mermaid
flowchart LR
    UI["Livewire 4 + Alpine.js UI<br/>Playground · Compare · Labs · Guest Demo"] -->|"POST /playground/stream (SSE)<br/>or Livewire Action"| Runner["PlaygroundRunner<br/>(Single AI SDK Gateway)"]
    Runner --> Registry["ModelRegistry<br/>DB Providers & Capability Flags"]
    Runner --> Guard["BudgetAndLimitGuard<br/>Rate Limits · Daily Caps · Atomic Budget"]
    Runner --> Keys["ApiKeyResolver + RuntimeProviderBuilder<br/>Encrypted BYOK → AiManager::build()"]
    Keys --> SDK["Official laravel/ai SDK v1.6"]
    SDK --> OpenAI["OpenAI API"]
    SDK --> Anthropic["Anthropic API"]
    SDK --> Gemini["Google Gemini API"]
    Runner --> DB["MySQL 8 / SQLite<br/>runs · conversations · comparisons · budget_buckets"]
```

- **Thin controllers & Livewire components**: Domain logic lives in `app/Services/`, `app/Actions/`, typed `app/DTOs/`, backed `app/Enums/`, Form Requests, and Policies.
- **Single SDK boundary**: `App\Services\Playground\PlaygroundRunner` is the **only** runtime service executing prompts against `laravel/ai`.

---

## Security & Privacy by Design

| Control | Implementation |
|---|---|
| **Encrypted BYOK Keys** | Stored via Laravel `encrypted` cast, `#[Hidden(['key'])]`, masked to `••••••••1234`, cleared immediately from Livewire state after save, never sent back to browser, never logged (`SecretRedactor`), and forbidden to admins (`UserApiKeyPolicy`). |
| **Zero Global Config Mutation** | Runtime keys use `AiManager::build()` on-demand providers and flush cleanly in `finally` — safe under queues and Octane. |
| **SSRF Protection** | Users cannot specify custom provider base URLs; requests always hit official OpenAI, Anthropic, or Google endpoints. |
| **Untrusted AI Output Sanitization** | All AI Markdown is parsed with `html_input => 'strip'`, `allow_unsafe_links => false`, and passed through `Symfony\Component\HtmlSanitizer\HtmlSanitizer`. |
| **Atomic Budget Caps** | Platform-funded runs lock daily and monthly `budget_buckets` with `SELECT ... FOR UPDATE` inside a DB transaction before calling any provider, then settle actual cost afterward. |
| **Prompt Privacy in Admin** | User prompts and responses are hidden from `/admin/runs` by default. Inspecting a prompt requires explicitly enabling `abuse_review_enabled` and records an immutable `audit_logs` entry on every view. |
| **HTTP Security Headers & CSP** | Global `SecurityHeaders` middleware applies `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`, `HSTS` (on HTTPS), and `Content-Security-Policy`. |
| **Private Auto-Expiring Uploads** | Vision images and PDFs are stored on the private `local` disk, excluded from shared links, auto-purged after 24 hours, and deleted immediately if a user deletes their account. |

---

## Tech Stack & Verified Versions

| Layer | Technology |
|---|---|
| **Backend** | PHP `8.3+` / `8.4`, Laravel `13.48`, `laravel/ai` `1.6` |
| **Admin & Reactive UI** | Filament `5.12`, Livewire `4.4`, Tailwind CSS `4.3`, Alpine.js, Vite `8.4` |
| **Data & Queues** | MySQL 8 (SQLite supported for quick local start), Redis (`predis` / `phpredis`), Laravel Horizon `5.52` |
| **Quality & Testing** | Pest `4.7`, Laravel Pint `1.33`, Larastan `3.16` (PHPStan `2.4`, Level 6), GitHub Actions CI + `composer audit` |

---

## 5-Minute Quickstart

### Prerequisites

- PHP `8.3+` with extensions: `bcmath`, `curl`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `pdo_sqlite`, `sodium`, `zip`
- Composer `2.7+`
- Node.js `22+` / `24+` and `npm`
- MySQL 8 + Redis (or SQLite for an instant local run)

### 1. Clone & Install Dependencies

```bash
git clone https://github.com/imranbru99/laravel-ai-playground.git
cd laravel-ai-playground

# Linux / macOS:
composer install

# Native Windows (Horizon requires ext-pcntl & ext-posix which are Linux/macOS-only):
composer install --ignore-platform-req=ext-pcntl --ignore-platform-req=ext-posix

npm ci
```

### 2. Configure Environment

```bash
cp .env.example .env
php artisan key:generate
```

For production/staging, set your MySQL 8 and Redis credentials in `.env`. For the fastest local run with SQLite:

```env
DB_CONNECTION=sqlite
CACHE_STORE=database
SESSION_DRIVER=database
QUEUE_CONNECTION=database
```

```bash
# Create SQLite file if using SQLite:
touch database/database.sqlite
```

### 3. Migrate, Seed Demo Data & Build Assets

```bash
php artisan migrate
php artisan db:seed --class=DemoSeeder
npm run build
php artisan serve
```

Visit **`http://127.0.0.1:8000`**.

### Demo Accounts (`DemoSeeder`)

| Role | Email | Password | Access |
|---|---|---|---|
| **Admin** | `admin@example.com` | `password` | Full workspace + `/admin` Filament Panel + Horizon |
| **User** | `demo@example.com` | `password` | Full Playground, Compare, Labs, Templates, History, BYOK Keys (403 on `/admin`) |

> Add your own OpenAI, Anthropic, or Google Gemini API key at **`/keys`** to run live prompts immediately.

---

## Testing, Static Analysis & Security Checks

All automated tests run completely offline using SDK fakes (`phpunit.xml` blanks all provider API keys so tests can never hit real endpoints).

```bash
# Run the full Pest test suite (52 tests, 377 assertions, including php -l linting of exported code)
php artisan test --compact

# Run Larastan static analysis (Level 6 — 0 errors)
vendor/bin/phpstan analyse --memory-limit=512M

# Check code formatting with Laravel Pint
vendor/bin/pint --test

# Audit Composer dependencies for security advisories
composer audit --locked
```

---

## Production Deployment

Ready for **Ubuntu VPS + FastPanel + nginx + PHP-FPM + Supervisor + Horizon**.
See **[docs/DEPLOYMENT.md](docs/DEPLOYMENT.md)** for:

- nginx SSE config (`fastcgi_buffering off`, `X-Accel-Buffering: no`, `gzip off`, raised read timeout only on `/playground/stream`)
- PHP-FPM worker sizing for concurrent SSE streams
- Supervisor configuration for Laravel Horizon
- Cron setup for hourly `attachments:prune` and daily `data:prune-retention`
- Zero-downtime deployment script & backup checklist

---

## Project Documentation

- **[docs/DEPLOYMENT.md](docs/DEPLOYMENT.md)** — Production FastPanel / nginx / Supervisor / Horizon deployment guide
- **[docs/PROGRESS.md](docs/PROGRESS.md)** — Phase-by-phase build log (Phases 0–13)
- **[docs/DECISIONS.md](docs/DECISIONS.md)** — Architecture & technical decision records

---

## Non-Affiliation & License

> **Laravel AI Playground** is an independent open-source developer tool built with Laravel and the official Laravel AI SDK. It is **not affiliated with, endorsed by, or sponsored by OpenAI, Anthropic, or Google**.

Released under the [MIT License](https://opensource.org/licenses/MIT).

---

## 🤝 Let's Connect & Collaborate

I am open to **Senior Remote Full-Stack Roles**, **AI Platform Architecture Contracts**, and **Enterprise Technical Advisory**.

- **Timezone:** `UTC+6` (Dhaka / Rangpur, Bangladesh) — Flexible overlap with US, UK, and European business hours.
- **Delivery Mode:** Async-ready, Slack, Discord, Jira, GitHub, and production-first accountability.

| Channel | Address / Handle | Quick Action |
|---|---|---|
| 🌐 **Primary Portfolio** | `imrandev.bd` | [Visit Site ↗](https://imrandev.bd) |
| 📦 **Packagist Packages** | `packagist.org/packages/imrandevbd/` | [View Packages ↗](https://packagist.org/packages/imrandevbd/) |
| 💼 **LinkedIn Profile** | `linkedin.com/in/imranbru99` | [Connect ↗](https://www.linkedin.com/in/imranbru99) |
| 🐙 **GitHub Profile** | `github.com/imranbru99` | [Follow ↗](https://github.com/imranbru99) |
| 💬 **WhatsApp Direct** | `+880 1576-918420` | [Chat Now ↗](https://wa.me/8801576918420) |
| 📧 **Direct Email** | `me@imrandev.bd` | [Send Email ↗](mailto:me@imrandev.bd) |
| 🐦 **X (Twitter)** | `@imrandev_bd` | [Follow ↗](https://x.com/imrandev_bd) |
| 📺 **YouTube Tech** | `@ImranDevBD` | [Subscribe ↗](https://www.youtube.com/@ImranDevBD) |

