<?php

return [
    'configuration' => [
        'index' => [
            'sales' => [
                'payment-methods' => [
                    'tabbypayment' => [
                        'name' => 'Tabby Payment Gateway',
                        'title' => 'Pay in 4, No interest, No fees',
                        'description' => 'Pay in 4 installments, No interest, No fees',
                        'info' => 'Tabby payment module enables customers to make purchases and pay for them in installments.',

                        'fields' => [
                            'accepted-currencies' => 'Accepted currencies',
                            'accepted-currencies-info' => 'Add currency code comma separated e.g. USD,INR,...',
                            'logo' => 'Logo',
                            'logo-information' => 'Recommended size: 55 x 45 pixels.',
                            'title' => 'Title',
                            'description' => 'Description',
                            'public' => 'Public Key',
                            'secret' => 'Secret Key',
                            'status' => 'Status',
                            'live-mode' => 'Live Mode',
                            'sort-order' => 'Sort',
                            'info' => 'Applicable in production mode',
                            'sandbox-info' => 'Applicable in sandbox mode',
                            'merchant-code' => 'Merchant Code',
                            'merchant-info' => 'Merchant Code',
                            'mock-mode' => 'Mock Mode',
                            'mock-mode-info' => 'Simulates Tabby locally instead of calling the API, so the checkout, order, refund and webhook screens can be tested without credentials. Ignored while Live Mode is on. Never enable it on a live store.',
                            'mock-rejection' => 'Mock Rejection Reason',
                            'mock-rejection-info' => 'Rejection reported by the simulated checkout call. Keep it on "None" for an approved checkout.',

                            'mock-rejections' => [
                                'none' => 'None (approve the checkout)',
                                'amount-too-high' => 'Order amount too high',
                                'amount-too-low' => 'Order amount too low',
                                'not-available' => 'Not available',
                            ],

                            'mock-webhook-delivery' => 'Mock Webhook Delivery',
                            'mock-webhook-delivery-info' => 'How the simulated gateway delivers the notifications Tabby would send. Payments are captured by the notification handler, so switching this off leaves the browser return as the only path. Deliveries go to the webhooks registered under Tabby -> Webhooks; register one first or nothing is notified.',

                            'mock-webhook-deliveries' => [
                                'inline' => 'In process (works everywhere)',
                                'http' => 'Over HTTP (needs a server that answers concurrent requests)',
                                'off' => 'Do not deliver',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],

    'shop' => [
        'error' => 'Something went wrong!',
        'cancel' => 'You aborted the payment. Please retry or choose another payment method',
        'failure' => 'Sorry, Tabby is unable to approve this purchase, please use an alternative payment method for your order appears',
        'not-available' => 'Sorry, Tabby is unable to approve this purchase, please use an alternative payment method for your order',
        'order-amount-too-high' => 'Tabby payment not available due to high amount',
        'order-amount-low' => 'Tabby payment not available due to low amount.',
        'not-enough-limit' => 'Not enough limit',
        'currency-not-supported' => 'Tabby cannot be paid in this currency. Switch to :currencies, or choose another payment method.',

        'mock' => [
            'title' => 'Tabby Checkout (Simulated)',
            'heading' => 'Simulated Tabby checkout',
            'notice' => 'Mock Mode is on, so this page stands in for Tabby\'s hosted checkout. Nothing is sent to Tabby and no money moves. Turn Mock Mode off before going live.',
            'payment-id' => 'Payment ID',
            'reference' => 'Order Reference',
            'status' => 'Payment Status',
            'amount' => 'Amount Payable',
            'choose' => 'Choose the scenario you want to test',
            'no-webhook' => 'No webhook is registered, so the simulated gateway has nothing to notify — exactly as Tabby would have nothing. Payments are captured by the notification handler, so register one under Tabby -> Webhooks in the admin panel before testing the money path.',
            'settled' => 'What the simulated gateway recorded',
            'captured' => 'Captures',
            'refunded' => 'Refunds',
            'deliver' => 'Deliver the authorization notification now',
            'deliver-info' => 'Sends the authorization Tabby would have sent, as though it arrived late. Use it after the "notification never arrives" scenario to check that a late delivery does not capture or invoice a second time.',
            'delivered' => 'The authorization notification was delivered. Check the log and the order to see what the store did with it.',
            'tab-closed-done' => 'The shopper never came back. Tabby has notified the store — check whether an order exists for this payment.',
            'unknown-payment' => 'No simulated Tabby payment was found for this request. It may have been created before the cache was cleared — start the checkout again.',

            'scenarios' => [
                'approve' => 'Approve the payment',
                'approve-info' => 'The usual journey: Tabby notifies the store, then returns the shopper through the success URL. This is the ordering a real purchase most often has.',
                'approve-tab-closed' => 'Approve, then close the tab',
                'approve-tab-closed-info' => 'Tabby notifies the store but the shopper never returns. Tabby documents this as a required test case — the payment is still captured, so check whether the store ends up with an order for it.',
                'approve-no-webhook' => 'Approve, notification never arrives',
                'approve-no-webhook-info' => 'The shopper returns through the success URL but nothing is notified, which is what a delayed or lost delivery looks like. The browser return has to complete the purchase on its own.',
                'approve-duplicate-webhook' => 'Approve, notification delivered twice',
                'approve-duplicate-webhook-info' => 'Tabby warns that the same event may be delivered twice. The second delivery must not capture, invoice or charge anything a second time.',
                'reject' => 'Reject the payment',
                'reject-info' => 'Leaves the payment REJECTED and returns through the failure URL, the same as Tabby refusing the purchase at the OTP step.',
                'cancel' => 'Cancel the payment',
                'cancel-info' => 'Leaves the payment EXPIRED and returns through the cancel URL, the same as a shopper abandoning Tabby with the back button.',
                'unauthorized-return' => 'Return to success without authorizing',
                'unauthorized-return-info' => 'Edge case: returns through the success URL while the payment is still REJECTED, so the success handler can be checked against an unpaid return.',
            ],
        ],
    ],

    'sales' => [
        'refunds' => [
            'create' => [
                'sendbox-error' => 'API request failed',
            ],
        ],

    ],

    'admin' => [
        'webhook' => [
            'title' => 'Tabby Webhook',
            'generate' => 'Generate Webhook',
            'generate-msg' => 'Webhook generated successfully',
            'generate-error' => 'Webhook registration failed. Check the Tabby keys and that the notification URL is reachable over HTTPS.',
            'datagrid' => [
                'id' => 'Webhook ID',
                'url' => 'Webhook URL',
                'code' => 'Code',
                'env-status' => 'Webhook Type',
                'test' => 'Test',
                'production' => 'Production',
                'created-at' => 'Created At',
            ],
        ],
    ],
];
