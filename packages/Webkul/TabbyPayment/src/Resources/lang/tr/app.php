<?php

return [
    'configuration' => [
        'index' => [
            'sales' => [
                'payment-methods' => [
                    'tabbypayment' => [
                        'name' => 'Tabby Ödeme Ağ Geçidi',
                        'title' => '4 taksitte ödeyin, faizsiz, masrafsız',
                        'description' => '4 taksitte ödeyin, faizsiz, masrafsız',
                        'info' => 'Tabby ödeme modülü müşterilerin alışveriş yapmasına ve bedelini taksitle ödemesine olanak tanır.',

                        'fields' => [
                            'accepted-currencies' => 'Kabul Edilen Para Birimleri',
                            'accepted-currencies-info' => 'Para birimi kodunu virgülle ayırarak ekleyin, örn. USD, INR, ...',
                            'logo' => 'Logo',
                            'logo-information' => 'Önerilen boyut: 55 x 45 piksel.',
                            'title' => 'Başlık',
                            'description' => 'Açıklama',
                            'public' => 'Açık Anahtar',
                            'secret' => 'Gizli Anahtar',
                            'status' => 'Durum',
                            'live-mode' => 'Canlı Mod',
                            'sort-order' => 'Sıralama',
                            'info' => 'Üretim modunda geçerlidir',
                            'sandbox-info' => 'Kum havuzu modunda geçerlidir',
                            'merchant-code' => 'Satıcı Kodu',
                            'merchant-info' => 'Satıcı Kodu',
                            'mock-mode' => 'Simülasyon Modu',
                            'mock-mode-info' => 'API çağırmak yerine Tabby\'yi yerel olarak simüle eder; böylece ödeme, sipariş, iade ve webhook ekranları kimlik bilgileri olmadan test edilebilir. Canlı Mod açıkken yok sayılır. Canlı bir mağazada asla etkinleştirmeyin.',
                            'mock-rejection' => 'Simüle edilen ret nedeni',
                            'mock-rejection-info' => 'Simüle edilen ödeme çağrısının bildirdiği ret. Ödemenin onaylanması için «Yok» olarak bırakın.',

                            'mock-rejections' => [
                                'none' => 'Yok (ödemeyi onayla)',
                                'amount-too-high' => 'Sipariş tutarı çok yüksek',
                                'amount-too-low' => 'Sipariş tutarı çok düşük',
                                'not-available' => 'Kullanılamıyor',
                            ],

                            'mock-webhook-delivery' => 'Simüle edilen webhook teslimi',
                            'mock-webhook-delivery-info' => 'Simüle edilen ağ geçidinin, Tabby\'nin göndereceği bildirimleri nasıl ilettiği. Ödemeler bildirim işleyicisi tarafından tahsil edilir; bunu kapatmak geriye tek yol olarak tarayıcı dönüşünü bırakır. Teslimler Tabby -> Webhook\'lar altında kayıtlı webhook\'lara gider; önce bir tane kaydedin, aksi hâlde hiçbir bildirim gitmez.',

                            'mock-webhook-deliveries' => [
                                'inline' => 'Süreç içinde (her yerde çalışır)',
                                'http' => 'HTTP üzerinden (eşzamanlı isteklere yanıt veren bir sunucu gerekir)',
                                'off' => 'Teslim etme',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],

    'shop' => [
        'error' => 'Bir şeyler ters gitti!',
        'cancel' => 'Ödemeyi iptal ettiniz. Lütfen tekrar deneyin veya başka bir ödeme yöntemi seçin',
        'failure' => 'Üzgünüz, Tabby bu satın alma işlemini onaylayamıyor, lütfen siparişiniz için başka bir ödeme yöntemi kullanın',
        'not-available' => 'Üzgünüz, Tabby bu satın alma işlemini onaylayamıyor, lütfen siparişiniz için başka bir ödeme yöntemi kullanın',
        'order-amount-too-high' => 'Tutar yüksek olduğu için Tabby ile ödeme yapılamıyor',
        'order-amount-low' => 'Tutar düşük olduğu için Tabby ile ödeme yapılamıyor.',
        'not-enough-limit' => 'Yeterli limit yok',
        'currency-not-supported' => 'Tabby ile bu para biriminde ödeme yapılamaz. :currencies para birimine geçin veya başka bir ödeme yöntemi seçin.',

        'mock' => [
            'title' => 'Tabby Ödeme (Simülasyon)',
            'heading' => 'Simüle edilmiş Tabby ödemesi',
            'notice' => 'Simülasyon Modu açık, bu nedenle bu sayfa Tabby\'nin barındırılan ödeme sayfasının yerine geçiyor. Tabby\'ye hiçbir şey gönderilmez ve para hareketi olmaz. Canlıya geçmeden önce Simülasyon Modu\'nu kapatın.',
            'payment-id' => 'Ödeme kimliği',
            'reference' => 'Sipariş referansı',
            'status' => 'Ödeme durumu',
            'amount' => 'Ödenecek tutar',
            'choose' => 'Test etmek istediğiniz senaryoyu seçin',
            'no-webhook' => 'Kayıtlı webhook yok, bu yüzden simüle edilen ağ geçidinin bildirecek kimsesi yok — tıpkı Tabby\'nin de olmayacağı gibi. Ödemeler bildirim işleyicisi tarafından tahsil edilir; para akışını test etmeden önce yönetim panelinde Tabby -> Webhook\'lar altında bir tane kaydedin.',
            'settled' => 'Simüle edilen ağ geçidinin kaydettikleri',
            'captured' => 'Tahsilatlar',
            'refunded' => 'İadeler',
            'deliver' => 'Yetkilendirme bildirimini şimdi ilet',
            'deliver-info' => 'Tabby\'nin göndereceği yetkilendirmeyi, geç ulaşmış gibi gönderir. «Bildirim hiç gelmiyor» senaryosundan sonra kullanarak geç gelen bir teslimin ikinci kez tahsilat veya fatura oluşturmadığını doğrulayın.',
            'delivered' => 'Yetkilendirme bildirimi iletildi. Mağazanın bununla ne yaptığını görmek için günlüğü ve siparişi kontrol edin.',
            'tab-closed-done' => 'Alıcı hiç geri dönmedi. Tabby mağazayı bilgilendirdi — bu ödeme için bir sipariş oluşup oluşmadığını kontrol edin.',
            'unknown-payment' => 'Bu istek için simüle edilmiş bir Tabby ödemesi bulunamadı. Önbellek temizlenmeden önce oluşturulmuş olabilir — ödemeyi yeniden başlatın.',

            'scenarios' => [
                'approve' => 'Ödemeyi onayla',
                'approve-info' => 'Olağan akış: Tabby mağazayı bilgilendirir, ardından alıcıyı başarı adresi üzerinden geri gönderir. Gerçek bir satın almada en sık görülen sıra budur.',
                'approve-tab-closed' => 'Onayla, sonra sekmeyi kapat',
                'approve-tab-closed-info' => 'Tabby mağazayı bilgilendirir ama alıcı hiç geri dönmez. Tabby bunu zorunlu bir test senaryosu olarak belgeler — ödeme yine de tahsil edilir, bu yüzden mağazada buna karşılık bir sipariş oluşup oluşmadığını kontrol edin.',
                'approve-no-webhook' => 'Onayla, bildirim hiç gelmiyor',
                'approve-no-webhook-info' => 'Alıcı başarı adresi üzerinden geri döner ama hiçbir bildirim gitmez; gecikmiş veya kaybolmuş bir teslim böyle görünür. Satın almayı tarayıcı dönüşünün tek başına tamamlaması gerekir.',
                'approve-duplicate-webhook' => 'Onayla, bildirim iki kez iletilsin',
                'approve-duplicate-webhook-info' => 'Tabby aynı olayın iki kez iletilebileceği konusunda uyarır. İkinci teslim hiçbir şeyi ikinci kez tahsil etmemeli, faturalandırmamalı veya tahsil ettirmemelidir.',
                'reject' => 'Ödemeyi reddet',
                'reject-info' => 'Ödemeyi REJECTED durumunda bırakır ve hata adresi üzerinden geri döner; Tabby\'nin OTP adımında satın almayı reddetmesiyle aynıdır.',
                'cancel' => 'Ödemeyi iptal et',
                'cancel-info' => 'Ödemeyi EXPIRED durumunda bırakır ve iptal adresi üzerinden geri döner; alıcının geri tuşuyla Tabby\'den ayrılmasıyla aynıdır.',
                'unauthorized-return' => 'Yetkilendirmeden başarı sayfasına dön',
                'unauthorized-return-info' => 'Uç durum: ödeme hâlâ REJECTED durumundayken başarı adresi üzerinden dönülür; böylece başarı işleyicisi ödenmemiş bir dönüşe karşı sınanabilir.',
            ],
        ],
    ],

    'sales' => [
        'refunds' => [
            'create' => [
                'sendbox-error' => 'API isteği başarısız oldu',
            ],
        ],

    ],

    'admin' => [
        'webhook' => [
            'title' => 'Tabby Webhook',
            'generate' => 'Webhook oluştur',
            'generate-msg' => 'Webhook başarıyla oluşturuldu',
            'generate-error' => 'Webhook kaydı başarısız oldu. Tabby anahtarlarını ve bildirim adresinin HTTPS üzerinden erişilebilir olduğunu kontrol edin.',
            'datagrid' => [
                'id' => 'Webhook kimliği',
                'url' => 'Webhook adresi',
                'code' => 'Kod',
                'env-status' => 'Webhook türü',
                'test' => 'Test',
                'production' => 'Üretim',
                'created-at' => 'Oluşturulma tarihi',
            ],
        ],
    ],
];
