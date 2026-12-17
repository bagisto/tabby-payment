@php
    $tabbyHelper = app(\Webkul\TabbyPayment\Helpers\Tabby::class);

    $tabbyPublicKey = $tabbyHelper->getPublic();

    $tabbyMerchantCode = $tabbyHelper->getConfigData('merchant_code');
@endphp

@if (
    $tabbyHelper->isCurrencySupported()
    && $tabbyPublicKey
    && $tabbyMerchantCode
)
    <v-tabby-promotion :cart="cart"></v-tabby-promotion>

    @pushOnce('scripts')
        <script src="https://checkout.tabby.ai/tabby-promo.js"></script>

        <script
            type="text/x-template"
            id="v-tabby-promotion-template"
        >
            <div class="grid w-full max-w-[720px]">
                <div id="tabby"></div>
            </div>
        </script>

        <script type="module">
            app.component('v-tabby-promotion', {
                template: '#v-tabby-promotion-template',

                props: ['cart'],

                data() {
                    return {
                        totalPrice: this.cart?.grand_total ?? 0,
                    };
                },

                watch: {
                    cart(newCart) {
                        this.totalPrice = newCart?.grand_total ?? 0;

                        this.initializationTabby();
                    },
                },

                mounted() {
                    if (this.totalPrice) {
                        this.initializationTabby();
                    }
                },

                methods: {
                    initializationTabby() {
                        new TabbyPromo({
                            selector: '#tabby',
                            publicKey: @json($tabbyPublicKey),
                            merchantCode: @json($tabbyMerchantCode),
                            currency: @json(core()->getCurrentCurrencyCode()),
                            lang: @json($tabbyHelper->getLanguageCode()),
                            price: this.totalPrice,
                            source: 'cart',
                        });
                    },
                },
            });
        </script>

        <style>
            .styles__tabbyPromoSnippet--ed9ac {
                width: 50% !important;
            }
        </style>
    @endPushOnce
@endif
