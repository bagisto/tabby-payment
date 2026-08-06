<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Tabby Payment Vite Configuration
    |--------------------------------------------------------------------------
    |
    | Merged into `bagisto-vite.viters` by the service provider, so the host
    | application's own `config/bagisto-vite.php` never has to be edited for
    | `bagisto_asset()` to resolve this package's assets.
    |
    */

    'tabbypayment' => [
        'hot_file' => 'tabbypayment-vite.hot',
        'build_directory' => 'themes/tabbypayment/build',
        'package_assets_directory' => 'src/Resources/assets',
    ],
];
