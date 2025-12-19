@if(core()->getCurrentCurrencyCode() == 'AED')
    <v-tabby-card :cart="cart" :selectedPaymentMethod="selectedPaymentMethod" ></v-tabby-card>
@endif

@pushOnce('scripts')
    <script src="https://checkout.tabby.ai/tabby-card.js"></script>

    <script type="text/x-template" id="v-tabby-card-template">

        <div id="tabbyCard" v-if="isTabbySelected"></div>
       
    </script>

    <script type="module">
        app.component('v-tabby-card', {
            template: '#v-tabby-card-template',

            props: ['cart', 'selectedPaymentMethod'],

            data() {
                return {
                    totalPrice: this.cart.grand_total,

                    isTabbySelected: false,
                }
            },

            watch: {
                cart(newCart, oldCart) {
                   this.totalPrice = newCart.grand_total;

                   this.initializationTabbyCard();
                },

                selectedPaymentMethod(newPayment, oldPayment) {
                    this.isTabbySelected = false;

                    if (newPayment.method == 'tabbypayment') {
                        this.isTabbySelected = true;
                    }

                    this.initializationTabbyCard();
                }
            },
            
           mounted() {
                if (this.selectedPaymentMethod.method == 'tabbypayment') {
                    this.isTabbySelected = true;
                }

                this.initializationTabbyCard();
           },

           methods : {
               initializationTabbyCard() {
                new TabbyCard({
                    selector: '#tabbyCard', 
                    currency: `{{ core()->getCurrentCurrencyCode() }}`,
                    lang: `{{ core()->getRequestedLocaleCode() }}`,
                    price: this.totalPrice, 
                    size: 'wide', 
                    theme: 'black',
                    header: false 
                  });
               }
           }
        });
    </script>
@endPushOnce