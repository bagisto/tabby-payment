# Tabby Payment Docs

Tabby payment gateway provide a way to make payment in 4 installments.
Offer flexible payments to shoppers by letting them split their purchase in 4. Pay in 4 can be used with any debit and credit card from the GCC, including MADA cards.


## Tabby configuration description

Admin can follow the following steps to enable Tabby Payment Gateway for the website

* Enable/Disable payment method from the admin panel.

* Admin can configure TabbyPayment payment method.

* Admin can save tabby keys for production and test environment, keys will work according to live mode status.

* Buyer can do payment using TabbyPayment payment method.

* Once the Tabby Payment enable from the admin, buyer can see Tabby payment availability on product detail page.

* Set the payment method title


### 2. Requirements:

* **Bagisto**: v2.4.0-beta4

### 3. Manual Installation:

* Unzip the respective extension zip and then merge "packages" and "storage" folders into project root directory.
* Goto config/app.php file and add following line under 'providers'

    ```
    Webkul\TabbyPayment\Providers\TabbyPaymentServiceProvider::class,
    ```

* Goto composer.json file and add following line under 'psr-4'

    ```
    "Webkul\\TabbyPayment\\": "packages/Webkul/TabbyPayment/src"
    ```

* In the config/bagisto-vite.php file, add the following line under the 'viters' section:

    ```php
        'tabbypayment' => [
            'hot_file'                 => 'tabbypayment-vite.hot',
            'build_directory'          => 'themes/tabbypayment/build',
            'package_assets_directory' => 'src/Resources/assets',
        ],
    ```

* Run these commands below to complete the setup

    ```
    composer dump-autoload
    ```

    ```
    php artisan optimize:clear
    ```

    ```
    php artisan migrate
    ```

    ```
    php artisan vendor:publish --provider="Webkul\TabbyPayment\Providers\TabbyPaymentServiceProvider" --force
    ```

### Or Using Installer: ###

* Unzip the respective extension zip and then merge "packages" and "storage" folders into project root directory.
* Goto `config/app.php` file and add following line under 'providers'

    ```
    Webkul\TabbyPayment\Providers\TabbyPaymentServiceProvider::class
    ```

* Goto `composer.json` file and add following line under 'psr-4'

    ```
    "Webkul\\TabbyPayment\\": "packages/Webkul/TabbyPayment/src"
    ```

* In the `config/bagisto-vite.php` file, add the following line under the 'viters' section:

    ```php
        'tabbypayment' => [
            'hot_file'                 => 'tabbypayment-vite.hot',
            'build_directory'          => 'themes/tabbypayment/build',
            'package_assets_directory' => 'src/Resources/assets',
        ],
    ```

* Run the below command

    ```
    composer dump-autoload
    ```

    ```
    php artisan bagisto-tabby:install
    ```

> After Installation, you are ready to work with Tabby Payment Method.
