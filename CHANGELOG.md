# **CHANGELOG for v2.4.8**

### **v2.4.8 - Release**

### **[Compatibility]**

* The module is compatible with Bagisto v2.4.8

### **[New Features]**

* Added **Mock Mode**, a simulated Tabby gateway that stands in for the API and the hosted checkout page, so the whole payment journey can be tested without merchant credentials.

* Added **seven hosted-page scenarios** to Mock Mode — approve, approve then close the tab, notification never arrives, notification delivered twice, reject, cancel, and return to success without authorising — plus on-demand delivery of a late authorisation.

* Added **Mock Mode**, **Mock Rejection Reason** and **Mock Webhook Delivery** settings to the payment method configuration.

* Added **webhook authentication**. The store registers an `X-Tabby-Webhook-Token` header with Tabby and verifies it on every delivery.

* Added a **`WebhookManager`** service owning webhook registration, rotation and removal, and a migration adding `header_title` and `header_value` to `tabby_webhooks`.

* Added **multi-currency support** for AED, SAR and KWD, with a new **Accepted Currencies** setting read the same way core reads PayPal's.

* Added a **payment method logo** setting, so the checkout image can be replaced from the admin panel.

* Added an **end-to-end Playwright suite** — 30 tests across 7 specs covering configuration, webhooks, the notification endpoint, the storefront widgets, checkout, every mock scenario, order placement and refunds. See `README.md`.

* Added a copyable **CI workflow** at `tests/e2e-pw/.github/workflows/playwright.yml`.

### **[Enhancements]**

* Added an **`OrderManager`** service shared by the success handler and the notification handler, so either can place the order and neither can place a second one, following core's `PhonePeController`.

* Tabby's **payment id is now stored on the order** in `order_payment.additional` instead of on the transient cart, with a cart fallback so orders placed before this version can still be refunded.

* **Amounts are now sent as strings**, formatted to the currency's own decimals — three for KWD, two otherwise.

* The **buyer order history** sent to Tabby now eager-loads its relations, is bounded to the last ten orders, and maps Bagisto's order statuses onto Tabby's vocabulary.

* The **webhooks datagrid** gained the `code` column and now renders translated *Test* / *Production* environment labels.

* Renamed `Config/paymentmethods.php` to **`payment-methods.php`**, and consolidated the route files.

* Removed the duplicate **`Config/bagisto-vite.php`** and the empty abstract **`Payment/Tabby.php`**.

### **[Bug Fixes]**

* Fixed the shopper being **charged with no order created** when Tabby approved and the tab was closed instead of returning to the store.

* Fixed an **order being created even when Tabby declined** the payment.

* Fixed the **notification endpoint acting on anything POSTed to it**, which allowed a forged request to capture money against another shopper's cart.

* Fixed the **Tabby Webhook admin screen never loading**, as the controller returned the DataGrid object rather than a response.

* Fixed the **street address being sent to Tabby empty**, after core renamed `addresses.address1` to `address`.

* Fixed **`payment_method` violating its enum** on every order-history entry — Tabby accepts `card` or `cod`.

* Fixed **captures and refunds being sent without `reference_id`**, which is what stops a retried delivery capturing or refunding twice.

* Fixed API requests **authenticating with the wrong key**.

* Fixed the **buyer order history breaking on orders with no shipping address**, such as fully virtual orders.

* Fixed **`prepareInvoiceData()` being duplicated** across both controllers, with one copy returning `null` on failure.

* Fixed **`Tabby::updateWebhook()`** referencing an undefined variable. The method had no callers and has been removed.

* Fixed a **duplicate `price` key** in a Vue component's `data()`, which Vue 3 rejects.
