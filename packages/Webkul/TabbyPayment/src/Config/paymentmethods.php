<?php

return [
    'tabbypayment' => [
        'code'        => 'tabbypayment',
        'title'       => 'Pay in 4, No interest, No fees',
        'description' => 'Tabby Payment Gateway',
        'class'       => 'Webkul\TabbyPayment\Payment\TabbyPayment',
        'live_mode'   => false,
        'active'      => false,
        'sort'        => 1,
    ],
];
