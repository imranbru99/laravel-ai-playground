# MASTER BUILD PROMPT: Laravel AI Playground

> Save this file as `docs/MASTER_PROMPT.md` in an empty project folder, then tell your AI coder:
> **"Read docs/MASTER_PROMPT.md fully. Start Phase 0 only. Stop and report when its checks pass."**

---

## 1. Your Role

You are a principal Laravel architect and AI-integration engineer. Build **Laravel AI Playground**: a production-ready web app where people test, compare and learn **OpenAI, Anthropic Claude and Google Gemini** through Laravel, and copy the matching Laravel code.

## 2. Working Rules (apply to every phase)

1. Build one phase at a time. At the end of each phase run the tests, report what was built, list the files changed, and **wait for "next"**.
2. No placeholders, no `// TODO`, no fake buttons. Every screen shown must work.
3. Before using any package API, read the installed source in `vendor/` or the official docs. Do not write method names from memory.
4. Never hardcode model IDs or prices in PHP or Blade. They live in the database and are editable in admin. Check each provider's official model and pricing pages before seeding, and record the date checked.
5. Thin controllers and Livewire components; business logic in `app/Services` and `app/Actions`; typed DTOs; backed enums; Form Requests; Policies.
6. Every feature ships with Pest tests. **Tests must never call a real AI API**; use the SDK fakes or `Http::fake()`.
7. Keep `docs/PROGRESS.md` and `docs/DECISIONS.md` updated after each phase.
8. If a requirement is impossible or unsafe, say so and propose an alternative. Do not silently skip it.

## 3. Tech Stack

- PHP 8.3+, Laravel 13
- Official Laravel AI SDK (`laravel/ai`) for all three providers
- Filament 5 (admin panel only), Livewire 4
- Tailwind CSS 4, Alpine.js, Vite
- MySQL 8, Redis (cache, queue, rate limiting), Horizon
- Pest, Laravel Pint, Larastan
- Deployment target: Ubuntu VPS, FastPanel, nginx, PHP-FPM, Supervisor

## 4. User Types

| Role | Can do |
|---|---|
| Guest | Browse public pages; limited demo runs if admin enables them |
| User | Full playground, own API keys, history, templates, share links |
| Admin | Everything, plus providers, models, limits, content, users, usage |

## 5. Core Architecture

```
app/
  Ai/            Agents/ Tools/ Schemas/
  Services/      Playground/ Pricing/ Usage/ CodeExport/ Keys/
  Actions/       RunPrompt, CompareProviders, CreateShareLink ...
  DTOs/          RunRequest, RunResult, UsageData
  Enums/         Provider, Capability, RunStatus, KeySource
  Livewire/      Playground/ Compare/ History/ Templates/
  Filament/      Resources/ Widgets/ Pages/
```

- One `PlaygroundRunner` service is the **only** place that talks to the AI SDK. Chat, compare, structured output and the public demo all go through it.
- Flow: validate → check capability → check rate limit and budget → resolve API key → create `run` (pending) → call provider → stream → save usage, cost and latency → mark completed or failed.
- Map provider errors to friendly messages: invalid key, quota exceeded, rate limited, model unavailable, context too long, content blocked, timeout, overloaded.
- Never silently switch provider in the playground. The user is testing a specific one.

## 6. Database

| Table | Main fields |
|---|---|
| users | role, status, daily_run_limit |
| ai_providers | slug, name, enabled, sort |
| ai_models | provider_id, model_id, label, capabilities (json), context_window, max_output, input_price_per_mtok, output_price_per_mtok, enabled, is_default, checked_at |
| user_api_keys | user_id, provider_id, key (encrypted cast), last_four, verified_at, last_used_at |
| conversations | user_id, title, system_prompt, pinned |
| runs | ulid, user_id (nullable), conversation_id, comparison_id, provider, model, mode, params (json), prompt, response, status, error_code, input_tokens, output_tokens, cost_usd, latency_ms, first_token_ms, key_source, ip_hash |
| comparisons | user_id, prompt, params, winner_run_id |
| attachments | run_id, disk, path, mime, size |
| prompt_templates | user_id (nullable = system), category, title, body, variables (json), is_public |
| share_links | run_id or comparison_id, token, expires_at, views, revoked_at |
| pages, posts, faqs, contact_messages, settings, audit_logs | content and operations |

Add indexes on `user_id + created_at`, `provider + model`, `status`, and unique `token`. Use decimal columns for money, never float.

## 7. Build Phases

### Phase 0: Foundation
- Fresh install, all packages from section 3, `.env.example`, Pint, Larastan, Pest, CI workflow with `composer audit`.
- **Check:** app boots, tests and static analysis pass.

### Phase 1: Auth, roles and layouts
- Register, login, email verification, password reset, profile, delete account, optional 2FA.
- Roles and policies. Filament admin at `/admin`, admins only.
- Two Blade layouts: public and app. Dark and light mode. Mobile first.
- **Check:** a normal user gets 403 on `/admin`.

### Phase 2: Provider and model registry
- Migrations, enums, seeders for the three providers and their current models.
- Capability flags: streaming, system_prompt, temperature, top_p, vision, documents, structured_output, tools, reasoning.
- The UI shows **only** the parameters the selected model supports. Some models reject `temperature`; handle that through flags.
- Filament resources: enable/disable, pricing, default model, "test connection".
- **Check:** adding a model in admin makes it appear in the playground with no code change.

### Phase 3: API key management (bring your own key)
- Key resolution: user's own key → platform key (only if the user's plan or demo setting allows) → clear error.
- Encrypt at rest, show only the last 4 characters, never send a key back to the browser, never log it.
- "Verify key" button using a minimal low-cost request.
- Build user providers at runtime with the SDK's on-demand provider feature. Do not mutate global config (unsafe with queues and Octane).
- Users cannot set custom base URLs (SSRF risk).
- **Check:** a test proves keys never appear in logs, responses or Livewire state.

### Phase 4: Playground (core)
- Three panels: left = conversations; centre = messages; right = provider, model, system prompt, temperature, top_p, max tokens, stop button.
- Streaming with Server-Sent Events; safe Markdown rendering with code highlighting and copy.
- Under each answer: model, input and output tokens, estimated cost, time to first token, total time.
- Multi-turn chat, regenerate, edit and resend, rename, pin, delete, export as Markdown and JSON.
- Request/response inspector showing sanitised payloads.
- Cancelled or failed streams must still save partial text and usage where the provider returns it. When usage is missing, label the cost "estimate unavailable" instead of showing zero.
- **Check:** all three providers stream correctly against fakes, including a mid-stream error.

### Phase 5: Compare mode
- One prompt sent to 2 or 3 models side by side, each column independent. One failure must not stop the others.
- Do not run them one after another: use separate concurrent streams, and release the session lock before streaming.
- Highlight fastest and cheapest. Let the user vote for the best answer. "Blind mode" hides model names until the vote.
- **Check:** a forced failure in one column leaves the other two complete.

### Phase 6: Prompt library
- Categories, `{{variable}}` placeholders with an auto-generated form, save from any run, duplicate, search.
- Seed at least 30 useful templates (coding, Laravel, writing, marketing, data extraction, Bangla and English).

### Phase 7: Advanced labs
1. **Structured output:** visual schema builder, validated JSON result, schema errors shown.
2. **Tool calling:** safe demo tools only (calculator, current time, fake product search). Show each call, its arguments and result. Cap the steps. No tool may run shell commands, raw SQL or open a user URL.
3. **Vision and documents:** image and PDF upload with MIME and size validation, private disk, auto-delete after 24 hours.
- Each lab is disabled with an explanation when the model lacks the capability.

### Phase 8: Laravel code export
- For any run, generate runnable code: Laravel AI SDK agent class, controller with streaming route, plain `Http::` client version, cURL, and the `.env` lines.
- Keys appear only as `env()` references.
- **Check:** tests render each export for each provider and lint the PHP with `php -l`.

### Phase 9: History, sharing and usage
- Searchable history with filters (provider, model, date, status, cost).
- Share a run or comparison by unguessable link: read-only, expiry, revoke, `noindex`, attachments excluded. Warn the user before publishing.
- User dashboard: runs, tokens, cost by provider and by day.

### Phase 10: Limits, cost control and abuse protection
- Redis rate limits per user and per IP; daily run limit per user.
- Platform-key spending: daily and monthly budget caps with a hard stop and admin email. Reserve the estimated maximum cost **before** the call, atomically, then settle after.
- Guest demo: off by default, cheap models only, short max output, a few runs per IP, plus captcha.
- **Check:** parallel requests cannot exceed the budget.

### Phase 11: Public pages
All server-rendered, responsive, fast and SEO-ready.

| Route | Content |
|---|---|
| `/` | Hero, live demo widget, three providers, features, code export preview, FAQ, call to action |
| `/features` | Every module explained |
| `/models` | Live table from the database: capabilities, context, price, last checked date |
| `/compare` | Public explanation and sample comparison |
| `/templates` | Public prompt library |
| `/docs` | Getting started, how to get each API key, code examples, security |
| `/blog`, `/blog/{slug}` | Managed in admin |
| `/about`, `/contact` | Contact form with spam protection |
| `/privacy`, `/terms` | Say clearly that prompts are sent to the chosen AI provider |
| `/s/{token}` | Shared result |
| 403, 404, 419, 429, 500, 503 | Custom error pages |

SEO: unique title and description, canonical, Open Graph, JSON-LD, `sitemap.xml`, `robots.txt`.
Do not invent testimonials, user counts or partner logos. State that the app is not affiliated with OpenAI, Anthropic or Google.

### Phase 12: Admin panel
- Dashboard widgets: runs today, spend today and this month, error rate, latency by model, top users.
- Manage users, providers, models, templates, pages, blog, FAQs, messages, share links.
- Settings: site identity, demo mode, budgets, limits, maintenance.
- Audit log for admin changes. Admins cannot view users' API keys.
- User prompts are hidden from admins unless a documented abuse-review setting is on, and every view is logged.

### Phase 13: Security, testing and deployment
- Security headers and CSP, CSRF, policy tests for every owned record, sanitised AI output (treat it as untrusted HTML), configurable data retention and account data deletion.
- Feature tests for every module; browser tests for streaming and compare.
- Deployment guide for FastPanel/nginx: **disable buffering for stream routes** (`X-Accel-Buffering: no`, `fastcgi_buffering off`), raise timeouts for those routes only, Supervisor for Horizon, cron for the scheduler, backups, zero-downtime steps.
- Long streams occupy PHP-FPM workers: document worker sizing and a per-user concurrent stream limit.
- `README.md` with screenshots, install steps and demo seeder.

## 8. Design Direction
Clean developer-tool look, neutral background, one accent colour, a distinct badge colour per provider, monospace for code and metrics. Keyboard shortcuts (Ctrl/Cmd+Enter to run, Esc to stop). Useful empty, loading and error states. WCAG AA contrast.

## 9. Definition of Done
- [ ] All phases complete with passing tests, Pint and Larastan
- [ ] Each of the three providers verified once manually with a real key
- [ ] No secret in the repository, logs or browser
- [ ] Budget caps proven under concurrent requests
- [ ] Every public page works on mobile
- [ ] A new developer can install it using only the README
