# Architectural & Technical Decisions

## 2026-12-17 — Phase 0: Foundation & Package Constraints

### 1. Pest v4 (`^4.7`) over Pest v5 (`^5.4`)
- **Context:** The project targets `PHP 8.3+` (per `MASTER_PROMPT.md` Section 3) and Laravel 13 (`phpunit/phpunit: ^12.5.12`). Pest v5 requires `php: ^8.4` and PHPUnit 13.
- **Decision:** Installed `pestphp/pest` `v4.7.8` with `pestphp/pest-plugin-laravel` `v4.1.0` (resolving `phpunit/phpunit` to `12.5.33`). Preserves PHP 8.3 & 8.4 compatibility.

### 2. Laravel Horizon on Windows Development Environments
- **Context:** `laravel/horizon` `v5.52.0` requires `ext-pcntl` and `ext-posix` (unavailable on native Windows PHP; standard on Ubuntu VPS).
- **Decision:** Kept `laravel/horizon` in `composer.json` for production and Ubuntu CI. Documented `--ignore-platform-req=ext-pcntl --ignore-platform-req=ext-posix` for Windows developers.

### 3. Redis Client (`predis/predis`) & Alpine.js via Livewire 4
- **Decision:** Installed `predis/predis` `v3.8.1` for environments without `ext-redis` (`phpredis` recommended on Ubuntu VPS). Relied on Livewire 4's bundled Alpine.js runtime to avoid duplicate Alpine initialization.

---

## 2026-12-17 — Phases 1–5: Auth, Registry, BYOK, Playground & Compare

### 4. Built-in TOTP 2FA Using Installed Filament Dependencies
- **Decision:** Reused `pragmarx/google2fa` and `chillerlan/php-qrcode` (already installed via Filament 5) in `TwoFactorService` with encrypted `two_factor_secret` and `two_factor_recovery_codes` casts on `User`.

### 5. Single `PlaygroundRunner` Gateway + Runtime On-Demand Providers
- **Decision:** All AI executions (chat, compare, structured output, tool calling, vision/documents, guest demo) go through `App\Services\Playground\PlaygroundRunner`, which constructs per-run providers with `AiManager::build()` and flushes them in `finally`. Global `config('ai.*')` is never mutated and custom user base URLs are disallowed (SSRF defense).

### 6. Livewire 4 Reserved `$slots` Variable
- **Context:** Livewire 4 reserves `$slots` for `SlotProxy` in Blade templates.
- **Decision:** Named the Compare Mode model list property `$targets` in `CompareWorkspace` to avoid collision.

### 7. Session Lock Release Before SSE Streaming
- **Decision:** `PlaygroundStreamController::stream()` calls `$request->session()->save()` before returning `StreamedResponse` with `X-Accel-Buffering: no`, allowing concurrent Compare Mode streams per user without PHP session lock serialization.

---

## 2026-12-17 — Phases 6–13: Labs, Export, Budgets, Privacy & Operations

### 8. Atomic Reserve-Then-Settle Budget Buckets
- **Decision:** Platform-funded runs lock daily and monthly `budget_buckets` rows via `SELECT ... FOR UPDATE` inside a database transaction (`BudgetAndLimitGuard::reservePlatformBudget`) using `bcmath` decimal arithmetic. Exceeded-cap alerts mark `cap_alerted_at` outside the rolled-back transaction using an atomic `WHERE cap_alerted_at IS NULL` update so admins receive exactly one email per period.

### 9. Route Separation for Public vs Authenticated Compare & Templates
- **Decision:** Public SEO pages live at `/compare` (`public.compare`) and `/templates` (`public.templates`), while authenticated workspaces live at `/app/compare` (`compare`) and `/app/templates` (`templates.index`).

### 10. Strict Prompt Privacy & Audit Logging in Admin
- **Decision:** `RunResource` displays telemetry metadata only; prompts and responses are hidden by default. Enabling `abuse_review_enabled` in `/admin/platform-settings` reveals a confirmation-gated action that writes an immutable `audit_logs` entry (`abuse_review.view_prompt`) on every view. User API keys have no Filament resource and are forbidden to admins via `UserApiKeyPolicy`.
