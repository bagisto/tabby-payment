# Tabby Payment Docs

Tabby payment gateway provide a way to make payment in 4 installments.
Offer flexible payments to shoppers by letting them split their purchase in 4. Pay in 4 can be used with any debit and credit card from the GCC, including MADA cards.

### 1. Tabby configuration description:

Admin can follow the following steps to enable Tabby Payment Gateway for the website

- Enable/Disable payment method from the admin panel.

- Admin can configure TabbyPayment payment method.

- Admin can save tabby keys for production and test environment, keys will work according to live mode status.

- Buyer can do payment using TabbyPayment payment method.

- Once the Tabby Payment enable from the admin, buyer can see Tabby payment availability on product detail page.

- Set the payment method title

- Admin can generate the Tabby notification webhook from the admin panel, so the order is placed even when the buyer never returns to the store.

- Every successful payment creates an order, an invoice and a transaction, so the payment is listed under Sales > Transactions in the admin panel.

- Refunds created in the admin panel are sent to Tabby.

- Admin can turn on mock mode to test the whole payment flow without calling Tabby.

### 2. Requirements:

- **Bagisto**: v2.5.2

- **Currency**: Tabby accepts AED, SAR and KWD, so the sales channel must offer at least one of them

- **Cache**: use a cache store shared by every server (Redis or database) when the store runs on more than one server. The payment capture and order placement locks depend on it.

### 3. Installation:

- Unzip the respective extension zip and then merge "packages" and "storage" folders into project root directory.
- Goto bootstrap/provider.php file and add following line under 'providers'

  ```
  use Webkul\TabbyPayment\Providers\TabbyPaymentServiceProvider;
  ```

  ```
  return [
      TabbyPaymentServiceProvider::class,
  ]
  ```

- Goto composer.json file and add following line under 'psr-4'

  ```
  "Webkul\\TabbyPayment\\": "packages/Webkul/TabbyPayment/src"
  ```

- Run these commands below to complete the setup

  ```
  composer dump-autoload
  ```

  ```
  php artisan bagisto-tabby:install
  ```

The installer migrates the package tables, publishes the payment method logo, and clears the cache.

> After Installation, you are ready to work with Tabby Payment Method.

### 4. Configuration:

Go to Configure > Sales > Payment Methods > Tabby Payment.

- Fill in the merchant code and the public and secret keys. The test keys are used until Live Mode is on.
- Select the currencies Tabby accepts for the store.
- Run `php artisan tabby:webhook`, or use Generate on the Tabby webhooks page in the admin panel, to register the notification webhook with Tabby. Tabby only notifies endpoints registered this way.

### 5. Payment flow:

- The buyer is sent to the Tabby hosted page, and returns to the store through the success URL.
- The browser return and the webhook can both arrive. A per-payment lock and a per-cart lock make sure the payment is captured once and only one order, invoice and transaction are created.
- If the capture fails, no order is placed and the buyer is returned to the cart.

### 6. Mock mode:

Turn on Mock Mode in the payment method configuration to simulate Tabby. The mock checkout page lets you pick the outcome (approved, tab closed, rejected, late webhook) and how the webhook is delivered, without any live call to Tabby.

### 7. Frontend assets:

The package builds with Tailwind CSS 4 and Vite 6. To rebuild, run these from `packages/Webkul/TabbyPayment`:

```
npm install
npm run build
```
