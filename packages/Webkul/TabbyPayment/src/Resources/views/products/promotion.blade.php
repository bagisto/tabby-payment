@php
    $tabbyHelper = app(\Webkul\TabbyPayment\Helpers\Tabby::class);

    $tabbyPublicKey = $tabbyHelper->getPublic();

    $tabbyMerchantCode = $tabbyHelper->getConfigData('merchant_code');

    $price = $tabbyHelper->getPromoPrice($product);
@endphp

@if (
    $tabbyHelper->isCurrencySupported()
    && $tabbyPublicKey
    && $tabbyMerchantCode
)
    <!-- Product Page Tabby Promo -->
    <v-tabby-promotion :price="{{ $price }}"></v-tabby-promotion>

    @pushOnce('scripts')
        <script src="https://checkout.tabby.ai/tabby-promo.js"></script>

        <script
            type="text/x-template"
            id="v-tabby-promotion-template"
        >
            <div
                class="shimmer h-20 w-full max-w-[820px]"
                v-if="isMounted"
            ></div>

            <div
                id="tabby"
                v-else
            ></div>
        </script>

        <script type="module">
            app.component('v-tabby-promotion', {
                template: '#v-tabby-promotion-template',

                props: ['price'],

                data() {
                    return {
                        isMounted: true,
                    };
                },

                mounted() {
                    this.initializationPromo()
                        .then(function(data) {
                            this.isMounted = data;
                        }.bind(this))
                        .catch(function(error) {
                            console.error('Error initializing Tabby Promo:', error);
                        }.bind(this));
                },

                methods: {
                    initializationPromo() {
                        return new Promise((resolve, reject) => {
                            if (typeof TabbyPromo === 'undefined') {
                                reject(new Error('Tabby Promo script not loaded.'));

                                return;
                            }

                            new TabbyPromo({
                                selector: '#tabby',
                                publicKey: @json($tabbyPublicKey),
                                merchantCode: @json($tabbyMerchantCode),
                                currency: @json(core()->getCurrentCurrencyCode()),
                                lang: @json($tabbyHelper->getLanguageCode()),
                                price: this.price,
                                source: 'product',
                            });

                            resolve(false);
                        });
                    },
                },
            });
        </script>

        <style>
            .styles__containerPortal--c9f84 {
                justify-content: center;
            }
        </style>
    @endPushOnce
@endif
