# CLAUDE.md — Webkul/TabbyPayment

Guidance for Claude Code when working inside this package.

**Read [AGENTS.md](AGENTS.md) first.** It is the source of truth for architecture, the Tabby API's
sharp edges, commands, and the gotchas specific to this gateway. This file covers only how to *work*
here — it deliberately does not repeat that content, so it cannot drift out of sync with it.

The root `../../../CLAUDE.md` describes Bagisto as a whole and still applies.

## This package is a separate repository

It is developed in its own repo and mounted into a Bagisto checkout at
`packages/Webkul/TabbyPayment/`. Everything downstream of that follows:

- **Scope every change to this directory.** Registration lives in the host app (root
  `composer.json` PSR-4 and `bootstrap/providers.php`) and is not yours to edit.
- **Write commits as if the package root were the repo root** — paths relative to
  `packages/Webkul/TabbyPayment/`, never Bagisto-root files. The user commits from their own clone.
- If a task genuinely needs a host-app change, say so and stop rather than making it.

### Commit messages

Use a plain imperative summary, then a body explaining *why*:

```
Place the order from whichever side of the payment reports back first
```

Not Conventional Commits — no `fix(scope):` prefixes. State the reason a change was needed, not just
what changed, and name the core file whose convention you followed when you followed one.

## Money moves here, so verify before you claim

This is a payment gateway that issues its own captures. A wrong assumption charges someone. Prefer
evidence:

- **Read the core code that consumes a setting** before concluding what it does, and compare against
  the Bagisto packages in this checkout rather than against documentation. `PhonePeController` is the
  closest core precedent for this package's shape; PayPal's `Ipn` helper is the closest for the
  notification half.
- **Clear the config cache before trusting a result.** Prettus caches config reads to the file
  driver, so they survive across processes. Run `php artisan cache:clear`.
- **Prove a claim at runtime.** A throwaway script against the mock gateway settles most questions
  in a minute — assert on what the gateway recorded (captures, refunds, statuses) and on what landed
  in the database, then roll the transaction back.
- **Check whether a bug is reachable from the UI** before writing it up. Several findings on this
  package turned out to describe states Bagisto cannot produce. If a finding is refuted, withdraw it
  plainly and move on.
- **Watch out for assertions that cannot fail.** `($x ?? 'default') === null` can never be true.

## Working on findings

`UPGRADE-v2.4.8.md` is the running record: what remains, what behaviour changed, how to test without
a merchant account.

- When a finding is fixed, **remove its section entirely** rather than marking it done, and update
  the counts in §1. The document should describe the package as it is now, not its history. Its
  shrinking is intentional — the git history is the record of what changed.
- **Clear the dangling references too.** A deleted finding usually leaves mentions behind in the
  headline verdict, the planned change list, the go-live order and the manual test pass.
- Behaviour changes that could affect a running store belong in the design notes, however small.
- Fix one finding per request unless asked otherwise, and verify each before moving on.

## Running the E2E suite locally

```bash
php artisan serve --no-reload                            # from Bagisto root
cd packages/Webkul/TabbyPayment
npx playwright test --config=tests/e2e-pw/playwright.config.ts
```

`--no-reload` matters: without it the server is single-threaded and `http`-mode webhook delivery
deadlocks.

- **No comments in any test file.** That applies to the specs and to everything under
  `tests/e2e-pw/utils/`.
- The suite mutates store configuration and creates products, customers and orders. That is expected
  on a dev store — but **restore anything you toggle outside a test**, and say what you changed.
- It runs serially and shares state through module-level memoisation. A test that depends on the
  webhook being live should tolerate the cache having been cleared under it, not assume.
- `tests/e2e-pw/.state/admin-auth.json` holds a live admin session cookie. It is gitignored; keep it
  that way.

## Translations

The `en` locale is edited as work happens; the other 21 are back-filled in a single pass at the end.
Do not spend time on them mid-task unless asked — but never ship a key that exists only in `en`
without saying so.

## Scratch work

Put throwaway scripts and probes in the session scratchpad directory, not in the package or `/tmp`.
`php artisan tinker --execute` mangles inline PHP through the shell — write a script file and
`require` it from a small bootstrap instead. Wrap anything that writes to the database in a
transaction and roll it back, so a failed probe does not leave orders behind.
