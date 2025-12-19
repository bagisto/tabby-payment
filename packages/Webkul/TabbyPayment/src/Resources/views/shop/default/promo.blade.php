@php
    if (
        $product->type == 'simple'
        || $product->type == 'downloadable'
        || $product->type == 'virtual'
    ) {
        $price = $product->getTypeInstance()->getProductPrices()['regular']['price'];
        
    } else if ($product->type == 'bundle') {
        $productOptions = app('Webkul\Product\Helpers\BundleOption')->getBundleConfig($product)['options'];

        $price = 0;

        foreach ($productOptions as $key => $product) {
            $price += $product['products'][0]['price']['regular']['price'];
        }

    } else if ($product->type == 'grouped') {
        $groupedProducts = $product->grouped_products()->orderBy('sort_order')->get();
        foreach ($groupedProducts as $groupedProduct) {
           
            if ($groupedProduct->associated_product->getTypeInstance()->isSaleable()) {
                $minPrices[] = $product->getTypeInstance()->getProductPrices()['final']['price'];
            }
        }

        $price = empty($minPrices) ? 0 : min($minPrices);

    } else if ($product->type == 'configurable') {
        $minPrices = collect(app('Webkul\Product\Helpers\ConfigurableOption')
                        ->getConfigurationConfig($product)['variant_prices'])
                        ->pluck('regular.price')
                        ->toArray();
       
        $price = empty($minPrices) ? 0 : min($minPrices);

    }
@endphp

@if(core()->getCurrentCurrencyCode() == 'AED')
    <v-tabby-promotion :price="{{$price}}"></v-tabby-promotion>
@endif

@pushOnce('scripts')
    <script src="https://checkout.tabby.ai/tabby-promo.js"></script>    

    <script type="text/x-template" id="v-tabby-promotion-template">
          
            <div class="shimmer w-[820px] h-[80px]" v-if="isMounted"></div>

            <div id="tabby" v-else ></div>
    </script>

    <script type="module">
        app.component('v-tabby-promotion', {
            template: '#v-tabby-promotion-template',

            props: ['price'],

            data() {
                return {
                    price: this.price,

                    isMounted: true
                }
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

           methods : {
                initializationPromo() {
                    return new Promise((resolve, reject) => {
                        if (typeof TabbyPromo === 'undefined') {
                            reject(new Error('Tabby Promo script not loaded.'));
                            return;
                        }

                        new TabbyPromo({
                            selector: '#tabby',
                            lang: `{{ core()->getRequestedLocaleCode() }}`,
                            price: this.price,
                            currency: `{{ core()->getCurrentCurrencyCode() }}`
                        });

                        resolve(false);
                    });
                },
           },

        });
    </script>
    <style scoped>
        .styles__containerPortal--c9f84 {
            justify-content: center;
        }
    </style>
@endPushOnce