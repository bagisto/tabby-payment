<?php

return [
    'configuration' => [
        'index' => [
            'sales' => [
                'payment-methods' => [
                    'tabbypayment' => [
                        'name' => 'Tabby 支付网关',
                        'title' => '分 4 期付款，免息，免手续费',
                        'description' => '分 4 期付款，免息，免手续费',
                        'info' => 'Tabby 支付模块让客户可以购买商品并分期付款。',

                        'fields' => [
                            'accepted-currencies' => '接受的货币',
                            'accepted-currencies-info' => '请以逗号分隔添加货币代码。例如：USD、INR、...',
                            'logo' => '标志',
                            'logo-information' => '建议尺寸：55 x 45 像素。',
                            'title' => '标题',
                            'description' => '描述',
                            'public' => '公钥',
                            'secret' => '密钥',
                            'status' => '状态',
                            'live-mode' => '正式模式',
                            'sort-order' => '排序',
                            'info' => '适用于生产模式',
                            'sandbox-info' => '适用于沙盒模式',
                            'merchant-code' => '商户代码',
                            'merchant-info' => '商户代码',
                            'mock-mode' => '模拟模式',
                            'mock-mode-info' => '在本地模拟 Tabby，而不调用 API，因此无需凭据即可测试结账、订单、退款和 Webhook 界面。正式模式开启时将忽略此设置。切勿在正式店铺中启用。',
                            'mock-rejection' => '模拟拒绝原因',
                            'mock-rejection-info' => '模拟结账调用返回的拒绝原因。若要让结账获得批准，请保持为"无"。',

                            'mock-rejections' => [
                                'none' => '无（批准结账）',
                                'amount-too-high' => '订单金额过高',
                                'amount-too-low' => '订单金额过低',
                                'not-available' => '不可用',
                            ],

                            'mock-webhook-delivery' => '模拟 Webhook 投递',
                            'mock-webhook-delivery-info' => '模拟网关如何投递 Tabby 本应发送的通知。付款由通知处理程序完成扣款，因此关闭此项后，浏览器返回将成为唯一路径。投递将发送到在 Tabby -> Webhook 下注册的 Webhook；请先注册一个，否则不会发出任何通知。',

                            'mock-webhook-deliveries' => [
                                'inline' => '进程内（在任何环境下均可用）',
                                'http' => '通过 HTTP（需要能响应并发请求的服务器）',
                                'off' => '不投递',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],

    'shop' => [
        'error' => '出了点问题！',
        'cancel' => '您已取消付款。请重试或选择其他付款方式',
        'failure' => '抱歉，Tabby 无法批准此次购买，请为您的订单选择其他付款方式',
        'not-available' => '抱歉，Tabby 无法批准此次购买，请为您的订单选择其他付款方式',
        'order-amount-too-high' => '由于金额过高，无法使用 Tabby 付款',
        'order-amount-low' => '由于金额过低，无法使用 Tabby 付款。',
        'not-enough-limit' => '额度不足',
        'currency-not-supported' => '无法使用 Tabby 以该货币付款。请切换到 :currencies，或选择其他付款方式。',

        'mock' => [
            'title' => 'Tabby 结账（模拟）',
            'heading' => '模拟 Tabby 结账',
            'notice' => '模拟模式已开启，因此本页面代替了 Tabby 托管的结账页面。不会向 Tabby 发送任何内容，也不会发生资金往来。上线前请关闭模拟模式。',
            'payment-id' => '付款 ID',
            'reference' => '订单参考号',
            'status' => '付款状态',
            'amount' => '应付金额',
            'choose' => '请选择您要测试的场景',
            'no-webhook' => '尚未注册任何 Webhook，因此模拟网关没有可通知的对象——就像 Tabby 也没有一样。付款由通知处理程序完成扣款，因此在测试资金流程之前，请先在管理后台的 Tabby -> Webhook 中注册一个。',
            'settled' => '模拟网关记录的内容',
            'captured' => '扣款',
            'refunded' => '退款',
            'deliver' => '立即投递授权通知',
            'deliver-info' => '发送 Tabby 本应发送的授权通知，就像它迟到送达一样。请在"通知从未送达"场景之后使用，以确认迟到的投递不会重复扣款或重复开具发票。',
            'delivered' => '授权通知已投递。请查看日志和订单，确认店铺对其做了什么处理。',
            'tab-closed-done' => '顾客再也没有回来。Tabby 已通知店铺——请检查此笔付款是否已生成订单。',
            'unknown-payment' => '未找到与此请求对应的模拟 Tabby 付款。它可能是在清除缓存之前创建的——请重新开始结账。',

            'scenarios' => [
                'approve' => '批准付款',
                'approve-info' => '常规流程：Tabby 先通知店铺，然后通过成功 URL 将顾客送回。真实购买多数情况下就是这个顺序。',
                'approve-tab-closed' => '批准后关闭标签页',
                'approve-tab-closed-info' => 'Tabby 通知了店铺，但顾客再也没有回来。Tabby 将此列为必测用例——付款仍会被扣取，因此请检查店铺最终是否为其生成了订单。',
                'approve-no-webhook' => '批准，但通知从未送达',
                'approve-no-webhook-info' => '顾客通过成功 URL 返回，但没有发出任何通知，这正是投递延迟或丢失时的表现。此时必须由浏览器返回独自完成购买。',
                'approve-duplicate-webhook' => '批准，通知投递两次',
                'approve-duplicate-webhook-info' => 'Tabby 提醒同一事件可能被投递两次。第二次投递不得重复扣款、重复开票或重复收费。',
                'reject' => '拒绝付款',
                'reject-info' => '将付款保持为 REJECTED 状态并通过失败 URL 返回，与 Tabby 在验证码步骤拒绝购买的情形相同。',
                'cancel' => '取消付款',
                'cancel-info' => '将付款保持为 EXPIRED 状态并通过取消 URL 返回，与顾客用后退按钮离开 Tabby 的情形相同。',
                'unauthorized-return' => '未授权即返回成功页',
                'unauthorized-return-info' => '边界情况：在付款仍为 REJECTED 时通过成功 URL 返回，以便针对未付款的返回检验成功处理程序。',
            ],
        ],
    ],

    'sales' => [
        'refunds' => [
            'create' => [
                'sendbox-error' => 'API 请求失败',
            ],
        ],

    ],

    'admin' => [
        'webhook' => [
            'title' => 'Tabby Webhook',
            'generate' => '生成 Webhook',
            'generate-msg' => 'Webhook 生成成功',
            'generate-error' => 'Webhook 注册失败。请检查 Tabby 密钥，并确认通知 URL 可通过 HTTPS 访问。',
            'datagrid' => [
                'id' => 'Webhook ID',
                'url' => 'Webhook URL',
                'code' => '代码',
                'env-status' => 'Webhook 类型',
                'test' => '测试',
                'production' => '生产',
                'created-at' => '创建时间',
            ],
        ],
    ],
];
