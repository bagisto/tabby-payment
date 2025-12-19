@if(core()->getCurrentCurrencyCode() == 'AED')
    <v-tabby-promotion :cart="cart"></v-tabby-promotion>
@endif

@pushOnce('scripts')
    <script src="https://checkout.tabby.ai/tabby-promo.js"></script>

    <script type="text/x-template" id="v-tabby-promotion-template">
        <div class="grid gap-y-[179px] max-w-[720px] w-[762px] max-sm:w-full max-sm:max-w-full">
            <div id="tabby"></div>
        </div>
    </script>

    <script type="module">
        app.component('v-tabby-promotion', {
            template: '#v-tabby-promotion-template',

            props: ['cart'],

            data() {
                return {
                    totalPrice: this.cart.grand_total
                }
            },

            watch: {
                cart(newCart, oldCart) {
                   this.totalPrice = newCart.grand_total;

                   this.initializationTabby();
                }
            },

           mounted() {
               this.initializationTabby();
           },

           methods : {
               initializationTabby() {
                new TabbyPromo({
                    selector: '#tabby',
                    lang: `{{ core()->getRequestedLocaleCode() }}`,
                    price: this.totalPrice,
                    currency: `{{ core()->getCurrentCurrencyCode() }}`,
                });
               }
           }
        });
    </script>

    <style scoped>
        .styles__tabbyPromoSnippet--ed9ac {
            width:50% !important;
        }
    </style>
@endPushOnce
