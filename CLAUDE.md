# CLAUDE.md — Webkul/TabbyPayment

Guidance for Claude Code when working inside this package.

The root `../../../CLAUDE.md` and `../../../AGENTS.md` describe Bagisto 2.5.x as a whole and still apply: PHP 8.4, Laravel 13, Tailwind CSS 4, Vite 6, and the code style, docblock and database rules in `AGENTS.md`. This file covers only how to *work* here.

## Where things live

- `src/Helpers/Tabby.php` — every call to the Tabby API, currency and amount formatting, the mock switch.
- `src/Services/CaptureManager.php` — the only place a payment is captured. Per-payment lock, status re-read inside the lock.
- `src/Services/OrderManager.php` — the only place an order, invoice and `order_transactions` row are created. Per-cart lock.
- `src/Http/Controllers/PaymentController.php` — browser return. `PaymentNotificationController.php` — webhook.
- `src/Services/Mock*.php` and `MockCheckoutController` — the local simulation of Tabby.
- `UPGRADE.md` — upgrade guide per version. `README.md` — install and configuration.

Do not add a second capture or order-creation path. Both the browser return and the webhook must go through `CaptureManager` and `OrderManager`, or the once-only guarantee breaks.

## This package is a separate repository

It is developed in its own repo and mounted into a Bagisto checkout at `packages/Webkul/TabbyPayment/`. Everything downstream of that follows:

- **Scope every change to this directory.** Registration lives in the host app (root `composer.json` PSR-4 and `bootstrap/providers.php`) and is not yours to edit.
- **Write commits as if the package root were the repo root** — paths relative to `packages/Webkul/TabbyPayment/`, never Bagisto-root files. The user commits from their own clone.
- If a task genuinely needs a host-app change, say so and stop rather than making it.

### Commit messages

Use a plain imperative summary, then a body explaining *why*:

```
Place the order from whichever side of the payment reports back first
```

Not Conventional Commits — no `fix(scope):` prefixes. State the reason a change was needed, not just what changed, and name the core file whose convention you followed when you followed one.

## Money moves here, so verify before you claim

This is a payment gateway that issues its own captures. A wrong assumption charges someone. Prefer evidence:

- **Read the core code that consumes a setting** before concluding what it does, and compare against the Bagisto packages in this checkout rather than against documentation. `PhonePeController` is the closest core precedent for this package's shape; PayPal's `Ipn` helper is the closest for the notification half; Stripe's controller is the precedent for recording an `order_transactions` row.
- **Clear the config cache before trusting a result.** Prettus caches config reads to the file driver, so they survive across processes. Run `php artisan cache:clear`.
- **Prove a claim at runtime.** A throwaway script against the mock gateway settles most questions in a minute — assert on what the gateway recorded (captures, refunds, statuses) and on what landed in the database, then roll the transaction back.
- **Check whether a bug is reachable from the UI** before writing it up. Several findings on this package turned out to describe states Bagisto cannot produce. If a finding is refuted, withdraw it plainly and move on.
- **Watch out for assertions that cannot fail.** `($x ?? 'default') === null` can never be true.

## Compatibility rules

- Keep the package working on MySQL 8.0, MariaDB 10.11 and PostgreSQL 16, and with `DB_PREFIX` set: schema builder and query builder only, no raw SQL naming a table.
- Locks use `Tabby::cache()->lock()`. Never replace them with a bare `add()` flag that outlives the request.
- A failed capture must never place an order.
- Every Tailwind class in a Blade view must exist in core's compiled CSS or in the package's own CSS. Run `.claude/skills/bagisto-v2.5-compatibility/scripts/check-classes.py` from the Bagisto root after touching a view.

## Working on findings

`UPGRADE.md` describes what changed per version and what a store owner must do about it.

- A behaviour change that could affect a running store gets an entry in the newest version section, with its impact level, however small.
- Clear the dangling references too. A change usually leaves mentions behind in the section list at the top, the upgrade steps and `README.md`.
- Fix one finding per request unless asked otherwise, and verify each before moving on.

## Running the E2E suite locally

```bash
php artisan serve --no-reload                            # from Bagisto root
cd packages/Webkul/TabbyPayment
npx playwright test --config=tests/e2e-pw/playwright.config.ts
```

`--no-reload` matters: without it the server is single-threaded and `http`-mode webhook delivery deadlocks.

- **No comments in any test file.** That applies to the specs and to everything under `tests/e2e-pw/utils/`.
- The suite mutates store configuration and creates products, customers and orders. That is expected on a dev store — but **restore anything you toggle outside a test**, and say what you changed.
- It runs serially and shares state through module-level memoisation. A test that depends on the webhook being live should tolerate the cache having been cleared under it, not assume.
- `tests/e2e-pw/.state/admin-auth.json` holds a live admin session cookie. It is gitignored; keep it that way.

## Frontend

Build from this directory, never the Bagisto root, and never hand-edit `publishable/`:

```bash
npm install && npm run build
```

## Translations

The `en` locale is edited as work happens; the other 22 are back-filled in a single pass at the end. Do not spend time on them mid-task unless asked — but never ship a key that exists only in `en` without saying so. `php artisan bagisto:translations:check` must pass before a change is done.

## Scratch work

Put throwaway scripts and probes in the session scratchpad directory, not in the package or `/tmp`. `php artisan tinker --execute` mangles inline PHP through the shell — write a script file and `require` it from a small bootstrap instead. Wrap anything that writes to the database in a transaction and roll it back, so a failed probe does not leave orders behind.
