<?php

return [
    [
    'key'  => 'sales.payment_methods.tabbypayment',
    'name' => 'tabbypayment::app.configuration.index.sales.payment-methods.tabbypayment.name',
    'info' => 'tabbypayment::app.configuration.index.sales.payment-methods.tabbypayment.info',
    'sort' => 1,
        'fields' => [
            [
                'name'          => 'title',
                'title'         => 'tabbypayment::app.configuration.index.sales.payment-methods.tabbypayment.fields.title',
                'type'          => 'text',
                'validation'    => 'required',
                'channel_based' => true,
                'locale_based'  => true,
            ], [
                'name'          => 'description',
                'title'         => 'tabbypayment::app.configuration.index.sales.payment-methods.tabbypayment.fields.description',
                'type'          => 'textarea',
                'channel_based' => true,
                'locale_based'  => true,
            ], [
                'name'          => 'merchant_code',
                'title'         => 'tabbypayment::app.configuration.index.sales.payment-methods.tabbypayment.fields.merchant_code',
                'type'          => 'text',
                'validation'    => 'required',
                'placeholder'   => 'Merchant Code',
                'channel_based' => true,
                'locale_based'  => false,
                'info'          => 'tabbypayment::app.configuration.index.sales.payment-methods.tabbypayment.fields.merchant_info',
            ], [
                'name'          => 'live_mode',
                'title'         => 'tabbypayment::app.configuration.index.sales.payment-methods.tabbypayment.fields.live-mode',
                'type'          => 'boolean',
                'channel_based' => true,
                'locale_based'  => false,
            ], [
                'name'          => 'public',
                'title'         => 'tabbypayment::app.configuration.index.sales.payment-methods.tabbypayment.fields.public',
                'type'          => 'depends',
                'depend'        => 'live_mode:1',
                'validation'    => 'required_if:live_mode,1',
                'channel_based' => true,
                'locale_based'  => false,
                'info'          => 'tabbypayment::app.configuration.index.sales.payment-methods.tabbypayment.fields.info',
            ], [
                'name'          => 'secret',
                'title'         => 'tabbypayment::app.configuration.index.sales.payment-methods.tabbypayment.fields.secret',
                'type'          => 'depends',
                'depend'        => 'live_mode:1',
                'validation'    => 'required_if:live_mode,1',
                'channel_based' => true,
                'locale_based'  => false,
                'info'          => 'tabbypayment::app.configuration.index.sales.payment-methods.tabbypayment.fields.info',
            ], [
                'name'          => 'test_public',
                'title'         => 'tabbypayment::app.configuration.index.sales.payment-methods.tabbypayment.fields.public',
                'type'          => 'text',
                'validation'    => 'required',
                'channel_based' => true,
                'locale_based'  => false,
                'info'          => 'tabbypayment::app.configuration.index.sales.payment-methods.tabbypayment.fields.sandbox_info',
            ], [
                'name'          => 'test_secret',
                'title'         => 'tabbypayment::app.configuration.index.sales.payment-methods.tabbypayment.fields.secret',
                'type'          => 'text',
                'validation'    => 'required',
                'channel_based' => true,
                'locale_based'  => false,
                'validation'    => 'required',
                'info'          => 'tabbypayment::app.configuration.index.sales.payment-methods.tabbypayment.fields.sandbox_info',
            ], [
                'name'  => 'active',
                'title' => 'tabbypayment::app.configuration.index.sales.payment-methods.tabbypayment.fields.status',
                'type'  => 'boolean',
            ], [
                'name'  => 'sort',
                'title' => 'tabbypayment::app.configuration.index.sales.payment-methods.tabbypayment.fields.sort_order',
                'type'  => 'select',
                'options' => [
                    [
                        'title' => '1',
                        'value' => 1,
                    ], [
                        'title' => '2',
                        'value' => 2,
                    ], [
                        'title' => '3',
                        'value' => 3,
                    ], [
                        'title' => '4',
                        'value' => 4,
                    ],
                ],
            ],

        ],
    ],
];
