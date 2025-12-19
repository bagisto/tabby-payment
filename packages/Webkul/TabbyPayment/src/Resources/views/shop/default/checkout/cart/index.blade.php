{{-- SEO Meta Content --}}
@push('meta')
    <meta name="description" content="@lang('essenzi::app.checkout.cart.index.cart')"/>

    <meta name="keywords" content="@lang('essenzi::app.checkout.cart.index.cart')"/>
@endPush

<x-shop::layouts
    :has-header="true"
    :has-feature="false"
    :has-footer="true"
>
    {{-- Page Title --}}
    <x-slot:title>
        @lang('essenzi::app.checkout.cart.index.cart')
    </x-slot>

    <div class="flex-auto">
        <div class="container  max-xl:px-[30px] mt-[30px]">
            {{-- Breadcrumbs --}}
            <x-shop::breadcrumbs name="cart"></x-shop::breadcrumbs>

            {{-- title --}}
            <div>
                <div class="flex justify-between items-center">
                    <p class="text-[24px] font-normal">
                        @lang('essenzi::app.checkout.cart.mini-cart.shopping-cart')
                    </p>
                </div>
    
                <p class="text-[14px] text-[#858585]">
                    @lang('essenzi::app.checkout.cart.mini-cart.offer-on-orders')
                </p>
            </div>

            <v-cart ref="vCart">
                {{-- Cart Shimmer Effect --}}
                <x-shop::shimmer.checkout.cart :count="3"></x-shop::shimmer.checkout.cart>
            </v-cart>
        </div>
    </div>

    @pushOnce('scripts')
        <script type="text/x-template" id="v-cart-template">
            <div>
                <!-- Cart Shimmer Effect -->
                <template v-if="isLoading">
                    <x-shop::shimmer.checkout.cart :count="3"></x-shop::shimmer.checkout.cart>
                </template>

                <!-- Cart Information -->
                <template v-else>
                    <div 
                        class="flex flex-wrap gap-[56px] pb-[30px]"
                        v-if="cart?.items?.length"
                    >
                        <div class="flex flex-1 flex-col flex-wrap gap-[25px]">
                            <!-- Cart Mass Action Container -->
                            <div class="flex justify-between items-center pb-[10px] border-b-[1px] border-[#E9E9E9] max-sm:block">
                                <div 
                                    class="max-sm:ml-[35px] max-sm:mt-[10px]"
                                    v-if="selectedItemsCount"
                                >
                                    <span
                                        class="text-[16px] text-[#0A49A7] cursor-pointer" 
                                        @click="removeSelectedItems"
                                    >
                                        @lang('essenzi::app.checkout.cart.index.remove')
                                    </span>

                                    @if (auth()->guard()->check())
                                        <span class="mx-[10px] border-r-[2px] border-[#E9E9E9]"></span>

                                        <span
                                            class="text-[16px] text-[#0A49A7] cursor-pointer" 
                                            @click="moveToWishlistSelectedItems"
                                        >
                                            @lang('essenzi::app.checkout.cart.index.move-to-wishlist')
                                        </span>    
                                    @endif
                                </div>
                            </div>
                        
                            {!! view_render_event('bagisto.shop.checkout.cart.item.before') !!}

                            <!-- Cart Item Listing Container -->
                            <div 
                                class="grid gap-y-[25px]" 
                                v-for="item in cart?.items"
                            >
                                <div class="flex gap-x-[10px] justify-between flex-wrap pb-[18px] border-b-[1px] border-[#E9E9E9]">
                                    <div class="flex gap-x-[20px]">

                                        <!-- Cart Item Image -->
                                        <a :href="`{{ route('shop.product_or_category.index', '') }}/${item.product_url_key}`">
                                            <x-shop::media.images.lazy
                                                class="h-[146px] min-w-[114px] max-w[114px]"
                                                ::src="item.base_image.small_image_url"
                                                ::alt="item.name"
                                                width="110"
                                                height="110"
                                                ::key="item.id"
                                                ::index="item.id"
                                            >
                                            </x-shop::media.images.lazy>
                                        </a>

                                        <!-- Cart Item Options Container -->
                                        <div class="grid place-content-start gap-y-[10px]">

                                            {!! view_render_event('bagisto.shop.checkout.cart.name.before') !!}

                                            <p 
                                                class="text-[14px] font-normal uppercase text-[#858585]" 
                                                v-text="item.brand_label"
                                            >
                                            </p>

                                            <p 
                                                class="text-[16px] font-medium" 
                                                v-text="item.name"
                                            >
                                            </p>

                                            <p 
                                                class="text-[20px] font-semibold" 
                                                v-text="item.formatted_total"
                                            >
                                            </p>
                                    
                                            {!! view_render_event('bagisto.shop.checkout.cart.name.after') !!}

                                            <!-- Cart Item Options Container -->
                                            <div
                                                class="grid gap-x-[10px] gap-y-[6px] select-none"
                                                v-if="item.options.length"
                                            >
                                                <!-- Details Toggler -->
                                                <div class="">
                                                    <p
                                                        class="flex gap-x-[15px] text-[16px] items-center cursor-pointer whitespace-nowrap"
                                                        @click="item.option_show = ! item.option_show"
                                                    >
                                                        @lang('essenzi::app.checkout.cart.index.see-details')

                                                        <span
                                                            class="text-[24px]"
                                                            :class="{'icon-arrow-up': item.option_show, 'icon-arrow-down': ! item.option_show}"
                                                        ></span>
                                                    </p>
                                                </div>
                                                

                                                <!-- Option Details -->
                                                <div class="grid gap-[8px]" v-show="item.option_show">
                                                    <div class="" v-for="option in item.options">
                                                        <p class="text-[14px] font-medium">
                                                            @{{ option.attribute_name + ':' }}
                                                        </p>

                                                        <p class="text-[14px]">
                                                            @{{ option.option_label }}
                                                        </p>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="flex gap-[10px] items-center">
                                                <span>
                                                    @lang('essenzi::app.checkout.cart.index.quantity')
                                                </span>
                                                <x-shop::quantity-changer
                                                name="quantity"
                                                ::value="item?.quantity"
                                                class="flex gap-x-[10px] border border-[#E5E5E5] py-[5px] px-[14px] items-center max-w-max text-[#858585]"
                                                @change="setItemQuantity(item.id, $event)"
                                            >
                                            </x-shop::quantity-changer>
                                            </div>

                                            <div class="sm:hidden">
                                                <span
                                                    class="flex items-center gap-[8px] text-[16px] text-[#858585] cursor-pointer" 
                                                    @click="removeItem(item.id)"
                                                >
                                                    @lang('essenzi::app.checkout.cart.index.remove') 

                                                    <span class="icon-bin text-[20px] text-[#FF0000]"></span>
                                                </span>
                                                
                                            </div>
                                        </div>
                                    </div>

                                    <div class="max-sm:hidden flex items-end">
                                        <!-- Cart Item Remove Button -->
                                        <span
                                            class="flex items-center gap-[8px] text-[16px] text-[#858585] cursor-pointer" 
                                            @click="removeItem(item.id)"
                                        >
                                            @lang('essenzi::app.checkout.cart.index.remove')

                                            <span class="icon-bin text-[20px] text-[#FF0000]"></span>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            {!! view_render_event('bagisto.shop.checkout.cart.item.after') !!}

                            {!! view_render_event('bagisto.shop.checkout.cart.controls.before') !!}
        
                            <!-- Cart Item Actions -->
                            <div class="flex flex-wrap gap-[30px] justify-end max-sm:gap-[15px]">
                                <a
                                    class="flex secondary-button h-[41px] max-h-[41px] max-w-[205px] w-[205px] items-center p-0 justify-center uppercase border-2 max-sm:w-full max-sm:max-w-full"
                                    href="{{ route('shop.home.index') }}"
                                >
                                    @lang('essenzi::app.checkout.cart.index.continue-shopping')
                                </a> 

                                <button
                                    class="flex secondary-button h-[41px] max-h-[41px] max-w-[205px] w-[205px] items-center p-0 justify-center uppercase border-2 max-sm:w-full max-sm:max-w-full"
                                    @click="update()"
                                >
                                    @lang('essenzi::app.checkout.cart.index.update-cart')
                                </button>
                            </div>

                            {!! view_render_event('bagisto.shop.checkout.cart.controls.after') !!}
                            
                        </div>

                        {!! view_render_event('bagisto.shop.checkout.cart.summary.before') !!}

                        <!-- Cart Summary -->
                        @include('shop::checkout.cart.summary')

                        {!! view_render_event('bagisto.shop.checkout.cart.summary.after') !!}


                    </div>

                    <!-- Empty Cart Section -->
                    <div
                        class="grid items-center justify-items-center w-[100%] m-auto h-[476px] place-content-center text-center"
                        v-else
                    >
                        <img src="{{ bagisto_asset('images/thank-you.png') }}"/>
                        
                        <p class="text-[20px]">
                            @lang('essenzi::app.checkout.cart.index.empty-product')
                        </p>
                    </div>

                    <div class="grid items-center justify-items-center w-[40%] m-auto place-content-center text-center">
                        {!! view_render_event('bagisto.shop.checkout.cart.continue-shopping-update-cart.after') !!}
                    </div>

                </template>
            </div>
        </script>

        <script type="module">
            app.component("v-cart", {
                template: '#v-cart-template',

                data() {
                    return  {
                        cart: [],

                        allSelected: false,

                        applied: {
                            quantity: {},
                        },

                        isLoading: true,
                    }
                },

                mounted() {
                    this.get();
                },

                computed: {
                    selectedItemsCount() {
                        return this.cart.items.filter(item => item.selected).length;
                    },
                },

                methods: {
                    get() {
                        this.$axios.get('{{ route('shop.api.checkout.cart.index') }}')
                            .then(response => {
                                this.cart = response.data.data;

                                this.isLoading = false;

                                if (response.data.message) {
                                    this.$emitter.emit('add-flash', { type: 'info', message: response.data.message });
                                }
                            })
                            .catch(error => {});     
                    },

                    selectAll() {
                        for (let item of this.cart.items) {
                            item.selected = this.allSelected;
                        }
                    },

                    updateAllSelected() {
                        this.allSelected = this.cart.items.every(item => item.selected);
                    },

                    update() {
                        this.$axios.put('{{ route('shop.api.checkout.cart.update') }}', { qty: this.applied.quantity })
                            .then(response => {
                                this.cart = response.data.data;

                                this.$emitter.emit('update-mini-cart', response.data.data);

                                this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });
                            })
                            .catch(error => {});
                    },

                    setItemQuantity(itemId, quantity) {
                        this.applied.quantity[itemId] = quantity;
                    },

                    removeItem(itemId) {
                        this.$emitter.emit('open-confirm-modal', {
                            agree: () => {
                                this.$axios.post('{{ route('shop.api.checkout.cart.destroy') }}', {
                                        '_method': 'DELETE',
                                        'cart_item_id': itemId,
                                    })
                                    .then(response => {
                                        this.cart = response.data.data;

                                        this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });

                                    })
                                    .catch(error => {});
                            }
                        });
                    },

                    removeSelectedItems() {
                        this.$emitter.emit('open-confirm-modal', {
                            agree: () => {
                                const selectedItemsIds = this.cart.items.flatMap(item => item.selected ? item.id : []);

                                this.$axios.post('{{ route('shop.api.checkout.cart.destroy_selected') }}', {
                                        '_method': 'DELETE',
                                        'ids': selectedItemsIds,
                                    })
                                    .then(response => {
                                        this.cart = response.data.data;

                                        this.$emitter.emit('update-mini-cart', response.data.data );

                                        this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });

                                    })
                                    .catch(error => {});
                            }
                        });
                    },

                    moveToWishlistSelectedItems() {
                        this.$emitter.emit('open-confirm-modal', {
                            agree: () => {
                                const selectedItemsIds = this.cart.items.flatMap(item => item.selected ? item.id : []);

                                this.$axios.post('{{ route('shop.api.checkout.cart.move_to_wishlist') }}', {
                                        'ids': selectedItemsIds,
                                    })
                                    .then(response => {
                                        this.cart = response.data.data;

                                        this.$emitter.emit('update-mini-cart', response.data.data );

                                        this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });

                                    })
                                    .catch(error => {});
                            }
                        });
                    },
                }
            });
        </script>
    @endpushOnce
</x-shop::layouts>
