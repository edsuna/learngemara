# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

LearnGemara is a Laravel 13 TALL stack application (Tailwind CSS, Alpine.js, Livewire, Laravel) for creating and sharing Talmudic learning cases. It supports bilingual Hebrew/English UI, Google OAuth, and public/private case sharing.

## Common Commands

```bash
# Development
composer dev             # Run server + queue + logs + Vite together (concurrently)
php artisan serve        # Start local dev server only
npm run dev              # Start Vite dev server only

# Production
npm run build            # Minified production asset build (Vite)

# First-time setup (installs deps, copies .env, generates key, migrates, builds)
composer setup

# Database
php artisan migrate      # Run migrations

# Testing — Backend (PHPUnit)
composer test                                          # Run all tests (clears config, then artisan test)
php artisan test                                        # Run all tests
./vendor/bin/phpunit tests/Feature/GemaraCaseTest.php  # Run single test file
./vendor/bin/phpunit --filter testMethodName           # Run single test method

# Testing — Frontend (Vitest unit + Playwright E2E)
npm test                 # Run Vitest unit tests once (resources/js/__tests__/)
npm run test:watch       # Vitest in watch mode
npm run test:e2e         # Run Playwright E2E tests (tests/e2e/); auto-starts `php artisan serve`
npm run test:e2e:ui      # Playwright in interactive UI mode

# Dependencies
composer install && npm install
```

### Spec coverage

```bash
composer spec            # which docs/spec scenarios have no test referencing them
```

`docs/spec/` records what the application does today as Gherkin scenarios with stable IDs
(`DIAG-07`, `SAVE-03`). A test claims a scenario by naming its ID in a test name, docblock or
comment. `bin/spec-coverage.php` reports any ID nothing references, and exits non-zero — that is
the completeness check for the suite. Scenarios tagged `@defect` describe intended rather than
current behavior; their tests are marked incomplete (PHPUnit) or `test.fixme` (Playwright) so they
stay visible without failing the build.

### Development method

New behavior follows this order, one step at a time:

1. **Spec.** Prose plus Gherkin scenarios with stable IDs in `docs/spec/`. Each scenario is one thing a person can observe. Visible changes such as colors and logos go through the spec too.
2. **Spec review.** The spec is reviewed before anything else is written.
3. **Schema alone.** A database change lands in its own PR, with no new behavior and the full suite green.
4. **Red tests.** Tests claiming each ID are written and run, and they fail. Keep the failing output for the PR.
5. **Code.** Until all suites are green. Never bend a test to pass: fix the requirement, the scenario or the code, whichever owns the cause.
6. **Verify.** Read every scenario against the code and tests, and rate gaps as must fix, should fix or suggestion. Anything not checked is stated as not checked.
7. **PR.** Why, what changes, capabilities (scenario IDs and `composer spec` output), impact.

A test must check what the person actually sees, not only an internal value. A test that mocks an outside service, such as Google, does not prove the real service works, so say so in the PR. Commits land in the order above, so the history shows the method was followed.

### Testing notes
- **Backend** tests live in `tests/Feature/` and `tests/Unit/` (PHPUnit).
- **Frontend unit** tests live in `resources/js/__tests__/` (Vitest, config in `vitest.config.js`).
- **E2E** tests live in `tests/e2e/` (Playwright, config in `playwright.config.js`). The config auto-starts `php artisan serve` on `127.0.0.1:8000` and reuses an existing server if one is running. E2E tests need built assets (`npm run build`), a running MySQL database with seeded tractates (`php artisan db:seed`), and the Playwright browsers installed (`npx playwright install chromium`).

## Environments

| Environment | Location | Branch | Database | Purpose |
|---|---|---|---|---|
| Local dev | `/home/eds/learngemara` | feature branch | `learngemara` | active development |
| Local prod-parity | `~/learngemara-prod` | `production` | `learngemara_prod` | reproduce production bugs, A/B compare |
| Remote dev | dev.howtolearngemara.org | any (`./deploy.sh test <branch>`) | `howtolearn_dev` | integration testing on real hosting |
| Production | app.howtolearngemara.org | `master` (`./deploy.sh production`) | `howtolearn_laravel` | live |

### Knowing what is deployed

The `production` branch records the commit currently running in production.
`./deploy.sh production` fast-forwards and pushes it after a successful deploy, so
`git log production` answers "what is live" without SSHing to the server. Do not commit to
this branch by hand.

### Local prod-parity checkout

A git worktree pinned to `production`, for reproducing a production issue against the code that is
actually running while your main checkout is somewhere ahead.

```bash
git worktree add ~/learngemara-prod production
cd ~/learngemara-prod
cp /home/eds/learngemara/.env .env      # then set DB_DATABASE=learngemara_prod, APP_URL=http://localhost:8001
composer install && npm ci && npm run build
php artisan serve --port=8001
```

- Use `npm ci`, not `npm install` — the latter rewrites the `name` field in `package-lock.json`
  to match the directory, dirtying the worktree.
- Use built assets (`npm run build`), not the Vite dev server; that is what production serves.
- Refresh it after a production deploy: `git -C ~/learngemara-prod pull --ff-only`
- Never deploy from it. `deploy.sh` refuses to run from a linked worktree or while on `production`.
- Keep it on port 8001: `playwright.config.js` targets 8000 with `reuseExistingServer`, so a stray
  server on 8000 would silently absorb the E2E run.

### Copying production data down

```bash
./deploy.sh copydb          # production DB -> dev DB (both on the server)
./deploy.sh copydb local    # production DB -> local learngemara_prod
```

`copydb local` verifies real `COUNT(*)` per table against production afterwards and fails on any
mismatch — `mysqldump` has silently under-dumped on this host before. The `learngemara_prod`
database must be created once by a MySQL admin; the app user lacks `CREATE DATABASE` rights.

### Deterministic CSS builds

`resources/css/app.css` begins with `@import 'tailwindcss' source(none)` followed by explicit
`@source` lines. **Do not remove `source(none)`.** Tailwind v4 otherwise auto-scans every
non-gitignored file in the project, which made the production CSS depend on local state: compiled
Blade views in `storage/framework/views/` pulled in ~21 kB of Laravel's exception-renderer styles,
and stray Markdown files contributed utilities from ordinary English words. Two checkouts of the
same commit produced different CSS. With explicit sources they build byte-identically.

## Architecture

### Backend
- **Controllers:** `app/Http/Controllers/` — `GemaraCaseController` handles CRUD, `Home` serves the landing page
- **Livewire Components:** `app/Livewire/` — `GemaraCases` (list with search/filter/pagination), `TopBar` (navigation), plus `Auth/` (auth components)
- **Models:** `app/Models/` — `User`, `GemaraCase`, `Tractate`
- **Routes:** `routes/web.php` (pages + form submissions), `routes/api.php` (JSON endpoints for tractates)

### Frontend
- **Build tool:** Vite (`vite.config.js`), via `laravel-vite-plugin`. Entry inputs: `resources/css/app.css` and `resources/js/app.js`.
- **Key JS modules** (in `resources/js/`):
  - `gemara_case.js` — Main SPA logic for case create/edit forms, exposes `window.gemaraCase()`
  - `language.js` — Hebrew/English toggle state
  - `arrows.js` — SVG diagram drawing
- **Blade templates:** `resources/views/` with layouts in `layouts/`, Livewire views in `livewire/`
- **Styles:** Tailwind CSS v4, configured via the `@tailwindcss/vite` plugin (no `tailwind.config.js`); entry stylesheet `resources/css/app.css`

### Color scheme
Course pages follow Atara's design. Every color, font and corner shape they use is a named value in the `@theme` block of `resources/css/app.css`. Templates use the names, never a raw color code, font name or one-off size, so a change there reaches every course page. `COURSE-18` fails the build if a course template writes a raw value. The tool's pages keep their existing colors for now.

Colors are named by what they are for:

| Name | Use for |
|---|---|
| `paper` | Page background |
| `ink` | Text, buttons, the dark panels |
| `act` | First numbered box, the mark on the headline. Too light for text on `paper` |
| `conditions` | Second numbered box. Too light for text on `paper` |
| `ruling` | Third numbered box, the mark and button on the closing panel, the edge of an error message. Too light for text on `paper` |
| `wash` | Questions panel, notices |
| `card` | White surfaces inside a picture or a form, text on `ink` |
| `line` | Thin grey lines inside pictures |

Text on `act`, `conditions`, `ruling`, `wash` and `paper` is always `ink`; text on `ink` is `card`. Those pairs meet 4.5 to 1 contrast.

Fonts are `font-display` (headings), `font-body` (text) and `font-hebrew`, self-hosted from `@fontsource` packages and imported at the top of `app.css`. Import only the weights in use. Corners are `rounded-panel`, `rounded-box`, `rounded-field`, `rounded-mark` and `rounded-button`.

Shared parts live in `resources/views/components/course/`: `button`, `panel`, `heading`, `mark`, `box`, `question`. Build a course page from these rather than repeating their classes. All wording, including the questions and answers, lives in `lang/en/course.php`.

### Data Flow
Forms submit via AJAX (Alpine.js → POST/PUT to GemaraCaseController → JSON response). Livewire handles the case listing page with real-time filtering. The `/api/tractates` endpoint provides tractate data for form dropdowns.

### Authentication
Email/password auth via Livewire components plus Google OAuth via Socialite (`/auth/google`, `/auth/callback`).

### Database
MySQL with three main tables: `users` (with google_id for OAuth), `tractates` (reference data for 37 tractates), `gemara_cases` (cases with dynamic condition fields like consequences, when, where, who, etc.).
