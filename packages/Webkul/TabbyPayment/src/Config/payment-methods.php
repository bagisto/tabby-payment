<?php

use Webkul\TabbyPayment\Payment\TabbyPayment;

return [
    'tabbypayment' => [
        'code' => 'tabbypayment',
        'title' => 'Pay in 4, No interest, No fees',
        'description' => 'Tabby Payment Gateway',
        'class' => TabbyPayment::class,
        'accepted_currencies' => 'AED,SAR,KWD',
        'live_mode' => false,
        'mock_mode' => false,
        'mock_rejection_reason' => 'none',
        'active' => false,
        'sort' => 9,
    ],
];
