# CHANGELOG for v2.5.2.0

This changelog consists of the bug & security fixes and new features being included in the releases listed below.

## **v2.5.2.0 (4th of December 2026)** - *Release*

+ Added Buy Now support, so a Buy Now cart is paid for, returned to and turned into an order on its own without touching the shopper's basket.

+ Added the Swahili (sw) translation.

! Fixed the success page accepting a payment that was not started from the shopper's own session.

! Fixed a payment being captured before checking that it matches the cart's total, currency and payment method.

! Fixed the notification endpoint accepting deliveries when no webhook token is registered.

! Fixed the order being built in the browsing currency instead of the cart's currency.

! Fixed a captured payment being kept when its order could not be placed because of stock or a used-up coupon; the payment is now refunded.

! Fixed the notification capturing a payment for a cart that is out of stock or below the minimum order amount.

! Fixed the order being built from a cart that changed after the payment was checked.

! Fixed reloading the success page after the order was placed showing an error.

! Fixed webhooks registered before the signing token was added; `bagisto-tabby:install` now re-registers them, and `php artisan tabby:webhook` should be run after upgrading.

! Fixed the order items sent to Tabby listing a configurable product twice and sending unformatted unit prices.

* Updated the module to be compatible with Bagisto v2.5.2.

* Updated the Playwright suite for the searchable configuration selects.
