# AGENTS.md — Webkul/TabbyPayment

Instructions for any coding agent working on this package.

## Overview

Adds **Tabby** — a buy-now-pay-later gateway for the GCC — to **Bagisto 2.5.2** (Laravel 13, PHP 8.4). The shopper is redirected to Tabby's hosted checkout, approves the instalment plan there, and comes back through a merchant URL. Tabby also notifies the store out of band.

The package is **maintained in its own repository** and is mounted into a Bagisto checkout at `packages/Webkul/TabbyPayment/`. Everything you change must live under that directory — see *Critical rules*. The Bagisto root `AGENTS.md` (code style, docblocks, database rules) still applies.

**The single most important thing to understand: this package moves the money.** Tabby's approval only *authorises* a payment. The funds do not move until something issues a **capture**, and that something is our code — both `PaymentController::success()` and `PaymentNotificationController::notify()` can trigger it, through `Services/CaptureManager.php`. Most Bagisto gateways only record what the provider already did; this one does not. Reason about every change with that in mind.

Three switches, and the difference matters when debugging:

| Setting | Behaviour |
|---|---|
| **Mock Mode** (`mock_mode = 1`) | `MockGatewayHandler` answers instead of `api.tabby.ai`, and `/tabbypayment/mock/checkout` stands in for the hosted page. **Never contacts Tabby.** |
| **Live Mode** (`live_mode = 1`) | Uses the production key pair. Off, it uses the test pair. Tabby picks the environment from the key itself. |
| **Mock Webhook Delivery** | `inline` (default, delivered in-process), `http` (a real request to the notification route), or `off` (nothing is notified). |

If a payment behaves strangely, check which mode you are in **first**.

## The payment lifecycle

```
CREATED ──approve──> AUTHORIZED ──capture──> CLOSED ──refund──> CLOSED (+ refunds)
   │                     │
   ├──reject──> REJECTED │
   └──expire──> EXPIRED  └──expire──> EXPIRED
```

Two things can report the same payment, either can arrive first, and either can fail to arrive at all:

- **The browser return** — the shopper comes back through the `success` merchant URL.
- **The notification** — Tabby POSTs to `/tabbypayment/sandbox-notification`.

A shopper who closes the tab on Tabby's page never returns, so the notification has to be able to complete the purchase alone. A lost or delayed notification means the browser return has to. Both paths therefore capture and place the order, and two services stop either from doing it twice:

- `Services/CaptureManager.php` takes a per-payment lock, re-reads the payment **inside** the lock, and captures only an `AUTHORIZED` payment. `CLOSED` counts as already captured.
- `Services/OrderManager.php` takes a per-cart lock and creates the order, the invoice and the `order_transactions` row exactly once.

A failed capture places no order on either path.

## How it plugs into Bagisto

| Concern | File |
|---|---|
| Bootstrapping, config merge, storefront render events | `src/Providers/TabbyPaymentServiceProvider.php` |
| Payment method registration + defaults | `src/Config/payment-methods.php` |
| Admin configuration form | `src/Config/admin/system.php` |
| Admin menu and permissions | `src/Config/admin/menu.php`, `src/Config/admin/acl.php` |
| Availability, accepted currencies, logo | `src/Payment/TabbyPayment.php` |
| Every HTTP call to Tabby | `src/Helpers/Tabby.php` |
| Checkout payload (cart, buyer, order history) | `src/Services/DataPreparationHandler.php` |
| Redirect, success, failure, cancel | `src/Http/Controllers/PaymentController.php` |
| Webhook receipt, authentication | `src/Http/Controllers/PaymentNotificationController.php` |
| Capture, once per payment | `src/Services/CaptureManager.php` |
| Order, invoice and transaction, once per cart | `src/Services/OrderManager.php` |
| Webhook registration, rotation, removal | `src/Services/WebhookManager.php` |
| Refund at Tabby after Bagisto records one | `src/Listeners/Refund.php` |
| Simulated gateway (state machine) | `src/Services/MockGatewayHandler.php` |
| Simulated notification delivery | `src/Services/MockWebhookDispatcher.php` |
| Simulated hosted checkout page | `src/Http/Controllers/MockCheckoutController.php` |

Registration lives in the **host** Bagisto app, not here:

- `composer.json` → PSR-4 `"Webkul\\TabbyPayment\\": "packages/Webkul/TabbyPayment/src"`
- `bootstrap/providers.php` → `TabbyPaymentServiceProvider::class`

The provider self-registers its own `ModuleServiceProvider`, so **no `config/concord.php` entry is needed** even though the package declares a model.

## Folder map

```
src/Config/              payment-methods.php (defaults), bagisto-vite.php, admin/{system,menu,acl}.php.
src/Console/Commands/    bagisto-tabby:install, tabby:webhook (#[Signature] / #[Description] attributes).
src/DataGrids/Admin/     Webhooks listing.
src/Database/Migrations/ tabby_webhooks, the two cart columns, the webhook header columns.
src/Helpers/Tabby.php    The only place that talks to api.tabby.ai. Mock branches live here too.
src/Http/Controllers/    Shop payment + notification, admin webhook, mock hosted page.
src/Listeners/           Refund, on sales.refund.save.after.
src/Models/              TabbyWebhook + proxy (#[Table] / #[Guarded] attributes).
src/Payment/             TabbyPayment, extends core Payment.
src/Repositories/        TabbyWebhookRepository.
src/Resources/lang/      23 locales. Every key must exist in all 23.
src/Resources/views/     Shop widgets (promo, cart promo, checkout card), the mock page, admin grid.
src/Services/            Capture and order placement, webhook registration, payload prep, the mock gateway.
tests/e2e-pw/            Playwright end-to-end suite.
```

## Tabby API facts that are easy to get wrong

**Statuses change case depending on where they come from.** The REST API returns them **UPPERCASE** (`AUTHORIZED`, `CLOSED`, `REJECTED`, `EXPIRED`); webhook payloads use **lowercase** (`authorized`, `closed`). Compare against the right one — `PaymentNotificationController` keeps both (`EVENT_AUTHORIZED` for the payload, `AUTHORIZED` for the re-fetched payment).

**The error envelope has no `errors` array.** Tabby returns `{status, errorType, error}` where `error` is a **string**. Code that reads `$response['errors'][0]['message']` is reading something that does not exist in the specification.

**`reference_id` is what makes captures and refunds idempotent.** The package uses `capture_<cart id>` and `refund_<refund id>`. Sending a capture without one means a retried notification captures twice.

**Webhooks have no signature scheme.** The only authentication Tabby offers is a `header` object `{title, value}` supplied at registration, which it echoes on every delivery. `WebhookManager` issues a 48-character token per registration and `PaymentNotificationController::isFromTabby()` verifies it with `hash_equals`.

**Deliveries are unordered, may repeat, and may not arrive.** Tabby documents a 60-second timeout and four retries on any non-200 response, so every handled path must answer **200**.

**The API accepts AED, SAR and KWD only.** `TabbyPayment::SUPPORTED_CURRENCIES` is the enum from "create a session". Tabby's marketing names Bahrain and Qatar, but BHD and QAR would be rejected.

**KWD has three decimals.** `Tabby::formatAmount()` formats against the currency being declared in the same payload, so the decimals always agree.

**Amounts are strings in the schema**, not floats.

## Commands

Run from the **Bagisto root**, not the package directory.

```bash
vendor/bin/pint --test packages/Webkul/TabbyPayment      # style check
vendor/bin/pint packages/Webkul/TabbyPayment             # style fix

php artisan bagisto:translations:check
php artisan optimize:clear                               # after any config change

php artisan bagisto-tabby:install                        # migrate, publish, clear
php artisan tabby:webhook                                # register the notification endpoint
```

Config reads go through Prettus `CacheableRepository`. With a file cache driver those reads **persist across processes**, so a value changed in the database keeps returning the old result until `php artisan cache:clear`. This has produced false-positive runs before — clear the cache before trusting a config-dependent result.

### Frontend

Tailwind CSS 4 and Vite 6. Build from the package directory, never the Bagisto root, and never hand-edit `publishable/`:

```bash
cd packages/Webkul/TabbyPayment
npm install && npm run build
```

Every Tailwind class in a Blade view must exist in core's compiled CSS or in the package's own CSS. The package stylesheet imports utilities into the standard `utilities` layer so it cannot leak onto other pages.

### End-to-end tests

```bash
cd packages/Webkul/TabbyPayment/tests/e2e-pw
npm install
npx playwright install chromium

cd packages/Webkul/TabbyPayment
npx playwright test --config=tests/e2e-pw/playwright.config.ts
```

Needs a running server and a seeded store with a Tabby currency on the channel. The suite switches Mock Mode on itself, so no Tabby account is required. It runs serially (`workers: 1`) and shares a product, an admin session and a webhook registration across specs through module-level memoisation in `utils/tabby.ts`.

There are **no PHP tests**, and the package is not registered in the root `phpunit.xml`.

## Critical rules

- **Never edit anything outside `packages/Webkul/TabbyPayment/`.** Not Bagisto core packages, not `bootstrap/providers.php`, not `config/concord.php`, not root `composer.json`, not `config/bagisto-vite.php`, not `vendor/`. If a change appears to require one, stop and say so.
- **Do not add dependencies** without approval.
- **Keep the payment code consistent** across `Config/payment-methods.php`, `Config/admin/system.php` and `Payment/TabbyPayment.php`. The code `tabbypayment` appears as a literal in several places.
- **Translation keys are all-or-nothing.** Adding, renaming or removing a key means updating all 23 locale files, in the same order. Verify with `bagisto:translations:check`.
- **Never let a failure path write the same state as success.** A capture that failed must not leave the cart, the order, the invoice, the transaction or the payment record looking paid.
- **One capture path, one order path.** Never capture or create an order outside `CaptureManager` and `OrderManager`, and never replace their locks with a bare `add()` flag.
- **Every webhook path answers 200.** A non-200 makes Tabby retry, which is worse than acknowledging something you decided to ignore.
- **Take identifiers from Tabby's response, never from the posted body.** The notification handler re-fetches the payment and reads the cart from `order.reference_id` on *that*, because the request body is attacker-controlled.
- **Stay portable.** MySQL 8.0, MariaDB 10.11 and PostgreSQL 16, with or without `DB_PREFIX`: schema builder and query builder only, no raw SQL naming a table.

## Known fragile areas

**The mock gateway's webhook registry lives in the cache.** `php artisan optimize:clear` empties it, after which approvals are no longer notified and nothing captures. The hosted page renders `#tabby-mock-no-webhook` when this happens; re-register from **Admin → Tabby → Webhooks**.

**The locks need a cache store that supports `Cache::lock()`.** On more than one server it must be shared (Redis or database). `Tabby::cache()` falls back to the `file` store for the `array` and `null` drivers.

**`required_if` needs the fully-qualified path.** The config form posts a nested `sales[payment_methods][tabbypayment][…]` payload and Laravel resolves the rule against the request root, so a bare `required_if:active,1` silently never fires — and an unconditional `required` blocks the whole Sales configuration page from saving while the method is switched off. Write the dotted path in full.

**`Order::shipping_address()` and `billing_address()` are not relations.** They filter the loaded `addresses` collection, so eager-loading `shipping_address` does nothing — eager-load `addresses`.

**`payment_method` in the order history payload is an enum of `card` and `cod`.** Bagisto's own method codes are not valid values.

**Tabby's payment id lives on the order**, in `order_payment.additional`, read through `OrderManager::paymentIdOf()`. `cart.tabby_payment_txn` is a **fallback for orders placed before v2.4.8 only** — carts are pruned with age. Do not reintroduce it as the primary source.

**Orders placed before v2.5.0 have no `order_transactions` row.** They do not appear under Sales > Transactions until backfilled from the payment id above.

**`php artisan serve` ignores `PHP_CLI_SERVER_WORKERS` unless `--no-reload` is passed.** Without it the server is single-threaded, and an `http`-mode webhook delivery deadlocks against the request that triggered it until the 60-second timeout.

**The Vite bundle carries only the payment logo.** `TabbyPayment::getImage()` serves it through `bagisto_asset('images/tabby-payment.png', 'tabbypayment')`; an image uploaded in the **Logo** setting wins and is served from storage. The package CSS and JS are otherwise empty.

## After every task

1. `vendor/bin/pint --test packages/Webkul/TabbyPayment`
2. `php -l` on each changed PHP file
3. `php artisan bagisto:translations:check` if any language file changed
4. `php artisan optimize:clear`, then re-register the webhook if you cleared the cache
5. Walk one payment end to end on the mock hosted page — approve, and confirm an order exists, is invoiced, has a transaction under Sales > Transactions, and shows exactly one capture
6. Add the change to `UPGRADE.md` and `CHANGELOG.md` when a store owner could notice it
