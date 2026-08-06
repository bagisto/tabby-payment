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
    <!-- Checkout Page Tabby Instalment Card -->
    <v-tabby-card
        :cart="cart"
        :selectedPaymentMethod="selectedPaymentMethod"
    ></v-tabby-card>

    @pushOnce('scripts')
        <script src="https://checkout.tabby.ai/tabby-card.js"></script>

        <script
            type="text/x-template"
            id="v-tabby-card-template"
        >
            <div id="tabbyCard" v-if="isTabbySelected"></div>
        </script>

        <script type="module">
            app.component('v-tabby-card', {
                template: '#v-tabby-card-template',

                props: {
                    cart: {
                        type: Object,
                        required: true,
                        default: () => null,
                    },

                    selectedPaymentMethod: {
                        type: String,
                        required: false,
                        default: () => null,
                    },
                },

                data() {
                    return {
                        totalPrice: this.cart?.grand_total ?? 0,

                        isTabbySelected: false,
                    }
                },

                watch: {
                    cart(newCart) {
                        this.totalPrice = newCart?.grand_total ?? 0;

                        this.isTabbySelected = this.isTabbyChosen();

                        this.initializationTabbyCard();
                    },

                    selectedPaymentMethod() {
                        this.isTabbySelected = this.isTabbyChosen();

                        this.initializationTabbyCard();
                    },
                },

                mounted() {
                    this.isTabbySelected = this.isTabbyChosen();

                    this.initializationTabbyCard();
                },

                methods: {
                    isTabbyChosen() {
                        return (this.selectedPaymentMethod || this.cart?.payment_method) == 'tabbypayment';
                    },

                    /**
                     * Render the Tabby instalment card for the current cart total.
                     */
                    initializationTabbyCard() {
                        if (! this.isTabbySelected || ! this.totalPrice) {
                            return;
                        }

                        this.$nextTick(() => {
                            new TabbyCard({
                                selector: '#tabbyCard',
                                publicKey: @json($tabbyPublicKey),
                                merchantCode: @json($tabbyMerchantCode),
                                currency: @json(core()->getCurrentCurrencyCode()),
                                lang: @json($tabbyHelper->getLanguageCode()),
                                price: this.totalPrice,
                                size: 'wide',
                                theme: 'black',
                                header: false,
                            });
                        });
                    },
                },
            });
        </script>
    @endPushOnce
@endif
