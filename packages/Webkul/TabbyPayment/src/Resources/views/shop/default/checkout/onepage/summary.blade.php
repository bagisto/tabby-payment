{!! view_render_event('bagisto.shop.checkout.cart.summary.before') !!}

<v-cart-summary
    ref="vCartSummary"
    :cart="cart"
    :is-cart-loading="isCartLoading"
>
</v-cart-summary>

{!! view_render_event('bagisto.shop.checkout.cart.summary.after') !!}

@pushOnce('scripts')
    <script type="text/x-template" id="v-cart-summary-template">
        <template v-if="isCartLoading">
            <!-- onepage Summary Shimmer Effect -->
            <x-shop::shimmer.checkout.onepage.cart-summary/>
        </template>

        <template v-else>
            <div class="sticky top-[30px] h-max w-[317px] max-xl:max-w-full max-w-full px-[16px] py-[24px] max-xl:w-auto max-xl:max-w-[317px] bg-[#F6F6F6]">
                <h2 class="text-[16px] font-normal max-sm:text-[20px] pb-[12px] border-b border-[#E9E9E9]">
                    @lang('essenzi::app.checkout.onepage.summary.cart-summary')
                </h2>
                
                <div class="grid">
                    <div 
                        class="flex gap-[13px] py-[12px] border-b border-[#E9E9E9]"
                        v-for="item in cart.items"
                    >
                        <img
                            class="max-w-[114px]"
                            :src="item.base_image.small_image_url"
                            :alt="item.name"
                            width="114"
                            height="146"
                        />

                        <div>
                            <p 
                                class="text-[16px] text-black max-sm:text-[14px] max-sm:font-medium" 
                                v-text="item.name"
                            >
                            </p>

                            <p class="mt-[10px] text-[20px] font-normal">
                                @{{ item.formatted_price }}
                                <span class="text-[#858585]">X @{{ item.quantity }}</span>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="grid gap-[12px] py-[12px] border-b border-[#E9E9E9]">
                    {!! view_render_event('bagisto.shop.checkout.onepage.summary.sub-total.before') !!}

                    <div class="flex text-right justify-between">
                        <p class="text-[14px] max-sm:text-[14px] max-sm:font-normal text-[#858585]">
                            @lang('essenzi::app.checkout.onepage.summary.sub-total')
                        </p>

                        <p 
                            class="text-[14px] font-medium max-sm:text-[14px]"
                            v-text="cart.base_sub_total"
                        >
                        </p>
                    </div>

                    {!! view_render_event('bagisto.shop.checkout.onepage.summary.sub-total.after') !!}

                    <div 
                        class="flex text-right justify-between"
                        v-for="(amount, index) in cart.base_tax_amounts"
                        v-if="parseFloat(cart.base_tax_total)"
                    >
                        <p class="text-[14px] max-sm:text-[14px] max-sm:font-normal text-[#858585]">
                            @lang('essenzi::app.checkout.onepage.summary.tax') (@{{ index }})%
                        </p>

                        <p 
                            class="text-[14px] font-normal max-sm:text-[14px]"
                            v-text="amount"
                        >
                        </p>
                    </div>

                    <div 
                        class="flex text-right justify-between"
                        v-if="cart.selected_shipping_rate"
                    >
                        <p class="text-[14px] text-[#858585]">
                            @lang('essenzi::app.checkout.onepage.summary.delivery-charges')
                        </p>

                        <p 
                            class="text-[16px] font-normal"
                            v-text="cart.selected_shipping_rate"
                        >
                        </p>
                    </div>

                    <div 
                        class="flex text-right justify-between"
                        v-if="cart.base_discount_amount && parseFloat(cart.base_discount_amount) > 0"
                    >
                        <p class="text-[14px] text-[#858585]">
                            @lang('essenzi::app.checkout.onepage.summary.discount-amount')
                        </p>

                        <p 
                            class="text-[16px] font-normal"
                            v-text="cart.formatted_base_discount_amount"
                        >
                        </p>
                    </div>
                    {!! view_render_event('bagisto.shop.checkout.onepage.summary.coupon.before') !!}

                    @include('shop::checkout.onepage.coupon')

                    {!! view_render_event('bagisto.shop.checkout.onepage.summary.coupon.after') !!}
                </div>

                {!! view_render_event('bagisto.shop.checkout.onepage.summary.grand-total.before') !!}

                <div class="py-[12px] border-b border-[#E9E9E9]">
                    <div class="flex text-right justify-between items-center">
                        <p class="text-[14px]  text-[#858585]">
                            @lang('essenzi::app.checkout.onepage.summary.grand-total')
                        </p>

                        <p 
                            class="text-[24px] font-normal"
                            v-text="cart.base_grand_total"
                        >
                        </p>
                    </div>
                </div>

                {!! view_render_event('bagisto.shop.checkout.onepage.summary.grand-total.after') !!}

                <template v-if="canPlaceOrder">
                    <div v-if="selectedPaymentMethod?.method == 'paypal_smart_button'">
                        <v-paypal-smart-button></v-paypal-smart-button>
                    </div>

                    <div
                        class="grid pt-[12px]"
                        v-else
                    >
                        <button
                            v-if="! isLoading"
                            class="block w-full py-[11px] px-[43px] bg-black text-white text-base font-bold text-center cursor-pointer max-sm:text-[14px] max-sm:px-[25px] max-sm:mb-[40px]"
                            @click="placeOrder"
                        >
                            @lang('essenzi::app.checkout.onepage.summary.place-order')  
                        </button>

                        <button
                            v-else
                            class="flex gap-[10px] items-center w-full py-[11px] px-[32px] bg-black text-white text-base font-bold text-center max-sm:text-[14px] max-sm:px-[25px] max-sm:mb-[40px]"
                        >
                            <!-- Spinner -->
                            <svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle
                                    class="opacity-25"
                                    cx="12"
                                    cy="12"
                                    r="10"
                                    stroke="currentColor"
                                    stroke-width="4"
                                >
                                </circle>

                                <path
                                    class="opacity-75"
                                    fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                >
                                </path>
                            </svg>

                            @lang('essenzi::app.checkout.onepage.summary.processing')
                        </button>

                        {!! view_render_event('bagisto.shop.summary.place-order-button.after') !!}
                    </div>
                </template>
            </div>
        </template>
    </script>

    <script type="module">
        app.component('v-cart-summary', {
            template: '#v-cart-summary-template',
            
            props: ['cart', 'isCartLoading'],

            data() {
                return {
                    canPlaceOrder: false,

                    selectedPaymentMethod: null,

                    isLoading: false,
                }
            },

            methods: {
                placeOrder() {
                    this.isLoading = true;

                    this.$axios.post('{{ route('shop.checkout.onepage.orders.store') }}')
                        .then(response => {
                            if (response.data.data.redirect) {
                                window.location.href = response.data.data.redirect_url;
                            } else {
                                window.location.href = '{{ route('shop.checkout.onepage.success') }}';
                            }
                        })
                        .catch(error => console.log(error));
                },
            },
        });
    </script>
@endPushOnce
