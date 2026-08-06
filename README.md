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

### 2. Requirements:

- **Bagisto**: v2.4.8

- **PHP**: 8.3 or higher

- **Currency**: Tabby accepts AED, SAR and KWD, so the sales channel must offer at least one of them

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
