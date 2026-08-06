# UPGRADE Guide

* [Upgrading to v2.4.8 from v2.4.0-beta4](#upgrading-to-v248-from-v240-beta4)

## High Impact Changes (v2.4.8)

* [API Requests Now Authenticate With The Secret Key](#api-requests-now-authenticate-with-the-secret-key)
* [Existing Webhooks Must Be Re-registered](#existing-webhooks-must-be-re-registered)
* [Tabby Is Now Offered In SAR And KWD As Well As AED](#tabby-is-now-offered-in-sar-and-kwd-as-well-as-aed)
* [The Webhook Now Places Orders](#the-webhook-now-places-orders)

## Medium Impact Changes (v2.4.8)

* [Mock Mode Must Be Off In Production](#mock-mode-must-be-off-in-production)
* [Do Not Prune Carts Belonging To Pre-upgrade Orders](#do-not-prune-carts-belonging-to-pre-upgrade-orders)
* [Tabby Is Shown At Checkout In Every Currency](#tabby-is-shown-at-checkout-in-every-currency)
* [Declined Payments No Longer Create Orders](#declined-payments-no-longer-create-orders)
* [Rejection Messages Now Reach The Shopper](#rejection-messages-now-reach-the-shopper)
* [Custom Admin Roles Must Be Re-saved](#custom-admin-roles-must-be-re-saved)
* [Admin Routes Renamed And Re-grouped](#admin-routes-renamed-and-re-grouped)

## Low Impact Changes (v2.4.8)

* [The Payment Method Logo Moved Out Of Storage](#the-payment-method-logo-moved-out-of-storage)
* [The Installer No Longer Registers The Webhook](#the-installer-no-longer-registers-the-webhook)
* [Config And Class Files Removed Or Renamed](#config-and-class-files-removed-or-renamed)
* [Front-end Build Upgraded](#front-end-build-upgraded)
* [Translation Keys Added](#translation-keys-added)

---

## Upgrading to v2.4.8 from v2.4.0-beta4

> [!NOTE]
> v2.4.8 brings the module in line with **Bagisto v2.4.8**, which requires **PHP 8.3** and ships on Laravel 12. Upgrade Bagisto first, following its own `UPGRADE.md`, then update this package:

```bash
composer dump-autoload
php artisan migrate
php artisan optimize:clear
```

> [!IMPORTANT]
> **There is one schema change.** A new migration adds nullable `header_title` and `header_value` columns to `tabby_webhooks`. Both additions are guarded with `Schema::hasColumn`, and nothing existing is altered or rewritten. The two `cart` columns this package added in v2.4.0-beta4 — `tabby_payment_txn` and `tabby_payment` — are **kept**.

> [!WARNING]
> Three of these changes affect money or who can pay. API calls were signing with the wrong key, an approved payment could be captured with the shopper left order-less, and the payment method now offers itself in two currencies it previously did not. Read every High Impact section before taking live orders.

---

## High Impact Changes

### API Requests Now Authenticate With The Secret Key

**Impact Level: High**

Every call to `api.tabby.ai` is now signed with the **secret** key for the current environment, chosen by the **Live Mode** switch — the production pair when it is on, the test pair when it is off.

```php
'Authorization' => 'Bearer '.$secret,
```

> [!WARNING]
> If you have been running this package against live keys, **fill in the Secret Key fields before taking further orders**. Go to **Admin → Configuration → Sales → Payment Methods → Tabby** and confirm both the public and secret key are present for the environment you are running in. A missing secret key now fails the request outright rather than failing quietly.

---

### Existing Webhooks Must Be Re-registered

**Impact Level: High**

The notification endpoint used to act on anything POSTed to it, taking the payment id, status and cart reference straight from the request body. A forged request could capture money against another shopper's cart.

It now does two things instead:

1. **Authenticates the caller.** Registration issues a 48-character secret that Tabby echoes back in an `X-Tabby-Webhook-Token` header on every delivery, verified with `hash_equals`. This is the only authentication scheme Tabby's webhook API offers — there is no signature.
2. **Re-fetches the payment from Tabby** and takes every identifier from *that* answer, never from the posted body.

Webhooks registered before this upgrade have no token stored. To stay backward compatible the endpoint still accepts them — and logs a warning on every delivery — so **authentication is off until you re-register**:

```bash
php artisan tabby:webhook
```

Or use **Admin → Tabby → Webhooks → Generate Webhook**. Re-registering removes the old registration at Tabby and issues a fresh token, so it is safe to run more than once.

> [!WARNING]
> Until you re-register, your notification endpoint is unauthenticated. Do this before going live.

---

### Tabby Is Now Offered In SAR And KWD As Well As AED

**Impact Level: High**

The method was hard-limited to AED. It now offers itself in every currency Tabby's checkout API accepts — **AED, SAR and KWD** — and a new **Accepted Currencies** setting narrows that list, read the same way core reads PayPal's:

| Accepted Currencies | Tabby is offered in |
|---|---|
| *(empty)* | AED, SAR, KWD |
| `AED` | AED only |
| `AED,SAR` | AED and SAR |

> [!WARNING]
> **The field is empty after upgrading**, so a store that previously showed Tabby only to AED shoppers will now show it to SAR and KWD shoppers too. If that is not what you want, set **Accepted Currencies** to `AED` before your next deployment.

Anything you type is intersected with what the API actually accepts, so a typo can never offer a shopper a currency Tabby would refuse. Tabby's marketing pages name Bahrain and Qatar, but BHD and QAR are not in the API enum and are not supported.

Amounts are now formatted to each currency's own decimals — **three for KWD**, two otherwise — and sent as strings, as the schema declares.

---

### The Webhook Now Places Orders

**Impact Level: High**

Tabby's approval only *authorises* a payment; the money moves when the store issues a **capture**. Previously only the shopper's return through the success URL did that and created the order. A shopper who approved and then closed the tab was charged and left with no order — Tabby lists closing the tab as a required integration test.

Both paths now complete the purchase, and only one of them ever will:

| | Before | After |
|---|---|---|
| Shopper returns to the store | Captures, creates the order | Unchanged |
| Shopper closes the tab | **Money captured, no order** | Notification captures and creates the order |
| Notification arrives twice | Could capture twice | One capture, one order, one invoice |
| Notification arrives late | Could capture again | Recognised and ignored |

Captures and refunds now carry a `reference_id` — `capture_<cart id>` and `refund_<refund id>` — which is what makes them idempotent at Tabby's end.

> [!IMPORTANT]
> This only works if a webhook is registered. If you have never registered one, orders are still placed by the browser return alone and the closed-tab case remains unprotected. See [Existing Webhooks Must Be Re-registered](#existing-webhooks-must-be-re-registered).

---

## Medium Impact Changes

### Mock Mode Must Be Off In Production

**Impact Level: Medium**

A new **Mock Mode** setting replaces the Tabby API and the hosted checkout page with a local simulation, so the whole payment journey can be walked through without merchant credentials. It ships **off**, and every mock route returns 404 while it is off.

> [!WARNING]
> With Mock Mode on, **no money moves and nothing reaches Tabby** — but orders are still created and invoiced. Confirm it is off in your production channel before going live. The simulated checkout page carries a banner saying so.

Two companion settings appear only while it is on: **Mock Rejection Reason** and **Mock Webhook Delivery**.

---

### Do Not Prune Carts Belonging To Pre-upgrade Orders

**Impact Level: Medium**

Tabby's payment id is now written to `order_payment.additional` at order creation, which is where Bagisto keeps gateway identifiers and where core's own PhonePe integration writes. Orders are permanent; carts are not.

Orders placed **before** this upgrade have no id on the order, so refunds fall back to `cart.tabby_payment_txn`. That column is still written, and the migration that added it is kept.

> [!WARNING]
> If you prune old `cart` rows, any pre-upgrade Tabby order whose cart is deleted **can no longer be refunded** — the payment id exists nowhere else. Orders placed after this upgrade are unaffected.

---

### Tabby Is Shown At Checkout In Every Currency

**Impact Level: Medium**

The method used to remove itself from the payment list whenever the shopper was browsing in a currency Tabby does not accept, which left them no way to find out why it had gone.

It now follows core: a payment method the admin has switched on is **always offered**, and the problem is reported when the shopper places the order. PayPal's Smart Button behaves the same way — neither PayPal class overrides `isAvailable()`.

| | Before | After |
|---|---|---|
| Browsing in AED | Tabby offered | Unchanged |
| Browsing in USD | Tabby silently absent | Tabby offered |
| Placing an order in USD | *(unreachable)* | Sent back to the cart with "Tabby cannot be paid in this currency. Switch to AED, SAR, KWD, or choose another payment method." |

The instalment widgets on the product and cart pages are unaffected — they still appear only in a currency Tabby accepts, because they quote a real instalment plan.

> [!NOTE]
> No order is ever created on this path. The check runs before the checkout session is created at Tabby, so nothing is charged and the cart is left intact.

---

### Declined Payments No Longer Create Orders

**Impact Level: Medium**

The success handler acted on any arrival at the success URL without checking what Tabby said about the payment. Since every merchant URL carries the payment id, a declined shopper could reach it by editing `failure` to `success` in the address bar and receive an order.

It now retrieves the payment and proceeds only when Tabby reports `AUTHORIZED` or `CLOSED`. Anything else sends the shopper back to the cart with the failure message and leaves the cart intact.

> [!NOTE]
> If your order volume included orders created this way, they were never paid for. This upgrade stops new ones; it does not identify existing ones.

---

### Rejection Messages Now Reach The Shopper

**Impact Level: Medium**

When Tabby refuses a purchase it returns one of three reasons — amount too high, amount too low, or not available. All three were read *after* a guard that always returned first, so the shopper only ever saw the generic error.

Each reason now shows its own message. Shoppers who previously saw "Something went wrong" at checkout will now be told the order value is outside Tabby's limits.

---

### Custom Admin Roles Must Be Re-saved

**Impact Level: Medium**

The package now ships `src/Config/acl.php`, merged into `acl` by the service provider, declaring two permission keys:

```diff
+ settings.tabby           // the Tabby webhook screen
+ settings.tabby.generate  // registering a webhook
```

Bagisto filters the admin menu through these keys — `Core/src/Menu.php` drops any item whose key the current role does not hold — so **an admin whose role does not grant `settings.tabby` no longer sees the Tabby entry under Settings**.

> [!WARNING]
> Roles with **Access Control** set to *All* are unaffected. Any role set to *Custom* was saved before these keys existed and therefore does not hold them, so the Tabby menu entry disappears for those admins after upgrading. Open **Admin → Settings → Roles**, edit each custom role, tick the Tabby permissions and save.

Two things this does **not** do, both matching core behaviour rather than diverging from it:

* Core Bagisto has no route-level ACL middleware. The keys filter the menu and gate action buttons inside views; the URL itself stays reachable by any authenticated admin.
* Nothing in the package reads `settings.tabby.generate` yet, so the **Generate Webhook** button is shown to every admin who can reach the screen. Core guards its own action buttons with `@if (bouncer()->hasPermission('...'))` in the view.

---

### Admin Routes Renamed And Re-grouped

**Impact Level: Medium**

The two admin webhook routes were misspelled and have been corrected:

| Before | After |
|---|---|
| `tabbypament.admin.webhook` | `admin.tabbypayment.webhooks.index` |
| `tabbypament.admin.webhook.store` | `admin.tabbypayment.webhooks.generate` |

The URLs are unchanged. Update any custom code, menu entry or view override that calls `route('tabbypament...')`.

The middleware stack on that group now matches the one core's own `AdminServiceProvider` applies to every admin route:

```diff
- ['admin', NoCacheMiddleware::class]
+ ['web', PreventRequestsDuringMaintenance::class, 'admin', NoCacheMiddleware::class]
```

The practical effect is that the webhook screen now honours `php artisan down` instead of answering during maintenance.

---

## Low Impact Changes

### The Payment Method Logo Moved Out Of Storage

**Impact Level: Low**

The logo shown against the method at checkout used to be served from `storage`, which meant it only appeared once `vendor:publish` **and** `php artisan storage:link` had both run — and it broke outright when `APP_URL` carried a trailing slash, producing a `//storage/...` URL.

It is now served from the package's own Vite build, the way core serves every other payment method's logo:

```diff
- Storage::url('tabby-payment/tabby-payment.png')
+ bagisto_asset('images/tabby-payment.png', 'tabbypayment')
```

The `tabbypayment` viter that resolves comes from the package itself — the service provider merges `src/Config/bagisto-vite.php` into `bagisto-vite.viters`, so **the project's own `config/bagisto-vite.php` does not need editing**. The built files moved with it: `vendor:publish` now copies `publishable/public/themes/tabbypayment/build/` into `public/`, which `bagisto-tabby:install` already does with `--force`.

> [!NOTE]
> Re-run `php artisan bagisto-tabby:install` (or `vendor:publish --provider="Webkul\TabbyPayment\Providers\TabbyPaymentServiceProvider" --force`) as part of this upgrade. If you added a `tabbypayment` entry to the project's `config/bagisto-vite.php` by hand, it is now redundant and can be removed.

An image uploaded through the **Logo** setting still wins over the bundled one, and is still served from storage.

---

### The Installer No Longer Registers The Webhook

**Impact Level: Low**

`php artisan bagisto-tabby:install` used to call `tabby:webhook` as part of installation, before any keys existed for it to authenticate with. It now migrates, publishes the payment method logo, clears the cache, and tells you to add your keys and register the webhook afterwards.

---

### Config And Class Files Removed Or Renamed

**Impact Level: Low**

| File | Change |
|---|---|
| `src/Config/paymentmethods.php` | Renamed to `payment-methods.php` |
| `src/Config/bagisto-vite.php` | Kept, and now actually merged into `bagisto-vite.viters` |
| `src/Config/acl.php` | New — see [Custom Admin Roles Must Be Re-saved](#custom-admin-roles-must-be-re-saved) |
| `src/Payment/Tabby.php` | Removed — an empty abstract class |
| `src/Routes/tabby-route.php` | Split into `admin-routes.php` and `shop-routes.php`, both required from `src/Routes/web.php` |

Both original migrations were rewritten in the anonymous-class style Laravel 12 and Bagisto core now use. Timestamps and table definitions are unchanged, so already-migrated stores are unaffected.

The webhooks datagrid gained the `code` column and now renders translated *Test* / *Production* environment labels.

---

### Front-end Build Upgraded

**Impact Level: Low**

Vite 6 and `laravel-vite-plugin` 1.x, matching core. Five unused dependencies were dropped and the package is marked `"type": "module"`, which moves the PostCSS config to `postcss.config.cjs`. Run `npm install` inside the package if you build its assets.

---

### Translation Keys Added

**Impact Level: Low**

New keys were added for the mock checkout page, the webhook screen and the datagrid columns. If you maintain custom locale files for this package, copy the new keys across from `src/Resources/lang/en/app.php`.
