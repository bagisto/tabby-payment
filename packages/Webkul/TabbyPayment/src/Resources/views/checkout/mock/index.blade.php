@php
    use Webkul\TabbyPayment\Services\MockGatewayHandler;

    $scenarios = [
        MockGatewayHandler::OUTCOME_APPROVE => [
            'id' => 'tabby-mock-approve',
            'class' => 'text-green-700',
        ],

        MockGatewayHandler::OUTCOME_APPROVE_TAB_CLOSED => [
            'id' => 'tabby-mock-approve-tab-closed',
            'class' => 'text-green-700',
        ],

        MockGatewayHandler::OUTCOME_APPROVE_NO_WEBHOOK => [
            'id' => 'tabby-mock-approve-no-webhook',
            'class' => 'text-green-700',
        ],

        MockGatewayHandler::OUTCOME_APPROVE_DUPLICATE_WEBHOOK => [
            'id' => 'tabby-mock-approve-duplicate-webhook',
            'class' => 'text-green-700',
        ],

        MockGatewayHandler::OUTCOME_REJECT => [
            'id' => 'tabby-mock-reject',
            'class' => 'text-red-600',
        ],

        MockGatewayHandler::OUTCOME_CANCEL => [
            'id' => 'tabby-mock-cancel',
            'class' => '',
        ],

        MockGatewayHandler::OUTCOME_UNAUTHORIZED_RETURN => [
            'id' => 'tabby-mock-unauthorized-return',
            'class' => '',
        ],
    ];

    /**
     * A payment only sits on Tabby's page until the shopper decides. Once it
     * has, what matters is what the store did about it.
     */
    $isPending = $payment['status'] === MockGatewayHandler::STATUS_CREATED;
@endphp

<x-shop::layouts
    :has-header="true"
    :has-feature="false"
    :has-footer="true"
>
    <!-- Page Title -->
    <x-slot:title>
        @lang('tabbypayment::app.shop.mock.title')
    </x-slot>

    <div class="container mt-8 px-[60px] max-lg:px-8">
        <div
            class="mx-auto grid max-w-[720px] gap-5"
            id="tabby-mock-checkout"
        >
            <!-- Simulation notice -->
            <div class="rounded-xl border border-amber-300 bg-amber-50 p-5">
                <p class="text-lg font-medium text-amber-900">
                    @lang('tabbypayment::app.shop.mock.heading')
                </p>

                <p class="mt-2.5 text-sm text-amber-800">
                    @lang('tabbypayment::app.shop.mock.notice')
                </p>
            </div>

            <!-- Tabby only notifies endpoints that were registered with it -->
            @if (! $hasWebhook)
                <div
                    class="rounded-xl border border-red-300 bg-red-50 p-5"
                    id="tabby-mock-no-webhook"
                >
                    <p class="text-sm text-red-800">
                        @lang('tabbypayment::app.shop.mock.no-webhook')
                    </p>
                </div>
            @endif

            <!-- Payment being simulated -->
            <div class="grid gap-2.5 rounded-xl border border-zinc-200 p-5">
                <div class="flex items-center justify-between gap-4">
                    <p class="text-sm text-zinc-500">
                        @lang('tabbypayment::app.shop.mock.payment-id')
                    </p>

                    <p
                        class="break-all text-sm font-medium"
                        id="tabby-mock-payment-id"
                    >
                        {{ $payment['id'] }}
                    </p>
                </div>

                <div class="flex items-center justify-between gap-4">
                    <p class="text-sm text-zinc-500">
                        @lang('tabbypayment::app.shop.mock.reference')
                    </p>

                    <p
                        class="text-sm font-medium"
                        id="tabby-mock-reference-id"
                    >
                        {{ $payment['order']['reference_id'] ?? '' }}
                    </p>
                </div>

                <div class="flex items-center justify-between gap-4">
                    <p class="text-sm text-zinc-500">
                        @lang('tabbypayment::app.shop.mock.status')
                    </p>

                    <p
                        class="text-sm font-medium"
                        id="tabby-mock-status"
                    >
                        {{ $payment['status'] }}
                    </p>
                </div>

                <div class="flex items-center justify-between gap-4">
                    <p class="text-sm text-zinc-500">
                        @lang('tabbypayment::app.shop.mock.amount')
                    </p>

                    <p
                        class="text-xl font-medium"
                        id="tabby-mock-amount"
                    >
                        {{ core()->formatPrice((float) $payment['amount'], $payment['currency']) }}
                    </p>
                </div>
            </div>

            <!-- Items exactly as they were prepared for Tabby -->
            @if (! empty($payment['order']['items']))
                <div class="grid gap-2.5 rounded-xl border border-zinc-200 p-5">
                    @foreach ($payment['order']['items'] as $item)
                        <div class="flex items-center justify-between gap-4">
                            <p class="text-sm">
                                {{ $item['title'] ?? '' }}

                                <span class="text-zinc-500">
                                    &times; {{ $item['quantity'] ?? 0 }}
                                </span>
                            </p>

                            <p class="text-sm font-medium">
                                {{ core()->formatPrice((float) ($item['unit_price'] ?? 0), $payment['currency']) }}
                            </p>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($isPending)
                <p class="font-medium">
                    @lang('tabbypayment::app.shop.mock.choose')
                </p>

                <!-- Scenarios -->
                <div class="grid gap-2.5">
                    @foreach ($scenarios as $value => $scenario)
                        <x-shop::form
                            method="POST"
                            :action="route('shop.tabbypayment.mock.outcome')"
                        >
                            <input
                                type="hidden"
                                name="payment_id"
                                value="{{ $payment['id'] }}"
                            >

                            <input
                                type="hidden"
                                name="outcome"
                                value="{{ $value }}"
                            >

                            <button
                                type="submit"
                                class="w-full rounded-xl border border-zinc-200 p-5 text-left transition-all hover:border-navyBlue"
                                id="{{ $scenario['id'] }}"
                            >
                                <span class="block font-medium {{ $scenario['class'] }}">
                                    @lang('tabbypayment::app.shop.mock.scenarios.'.$value)
                                </span>

                                <span class="mt-1.5 block text-sm text-zinc-500">
                                    @lang('tabbypayment::app.shop.mock.scenarios.'.$value.'-info')
                                </span>
                            </button>
                        </x-shop::form>
                    @endforeach
                </div>
            @else
                <!-- What the simulated gateway recorded -->
                <div class="grid gap-2.5 rounded-xl border border-zinc-200 p-5">
                    <p class="font-medium">
                        @lang('tabbypayment::app.shop.mock.settled')
                    </p>

                    <div class="flex items-center justify-between gap-4">
                        <p class="text-sm text-zinc-500">
                            @lang('tabbypayment::app.shop.mock.captured')
                        </p>

                        <p
                            class="text-sm font-medium"
                            id="tabby-mock-captured"
                        >
                            {{ count($payment['captures'] ?? []) }}
                        </p>
                    </div>

                    <div class="flex items-center justify-between gap-4">
                        <p class="text-sm text-zinc-500">
                            @lang('tabbypayment::app.shop.mock.refunded')
                        </p>

                        <p
                            class="text-sm font-medium"
                            id="tabby-mock-refunded"
                        >
                            {{ count($payment['refunds'] ?? []) }}
                        </p>
                    </div>
                </div>

                <!-- The late notification, delivered by hand -->
                <x-shop::form
                    method="POST"
                    :action="route('shop.tabbypayment.mock.deliver')"
                >
                    <input
                        type="hidden"
                        name="payment_id"
                        value="{{ $payment['id'] }}"
                    >

                    <button
                        type="submit"
                        class="w-full rounded-xl border border-zinc-200 p-5 text-left transition-all hover:border-navyBlue"
                        id="tabby-mock-deliver"
                    >
                        <span class="block font-medium">
                            @lang('tabbypayment::app.shop.mock.deliver')
                        </span>

                        <span class="mt-1.5 block text-sm text-zinc-500">
                            @lang('tabbypayment::app.shop.mock.deliver-info')
                        </span>
                    </button>
                </x-shop::form>
            @endif
        </div>
    </div>
</x-shop::layouts>
