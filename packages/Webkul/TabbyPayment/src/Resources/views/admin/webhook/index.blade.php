<x-admin::layouts>
    <x-slot:title>
        @lang('tabbypayment::app.admin.webhook.title')
    </x-slot>

    <div class="flex items-center justify-between max-sm:flex-wrap">
        <p class="text-xl font-bold text-gray-800 dark:text-white">
            @lang('tabbypayment::app.admin.webhook.title')
        </p>

        <div class="flex items-center gap-x-2.5">
            {!! view_render_event('bagisto.admin.tabbypayment.webhooks.generate.before') !!}

            <!-- Generate Button -->
            <a
                href="{{ route('admin.tabbypayment.webhooks.generate') }}"
                class="primary-button"
            >
                @lang('tabbypayment::app.admin.webhook.generate')
            </a>

            {!! view_render_event('bagisto.admin.tabbypayment.webhooks.generate.after') !!}
        </div>
    </div>

    {!! view_render_event('bagisto.admin.tabbypayment.webhooks.list.before') !!}

    <x-admin::datagrid :src="route('admin.tabbypayment.webhooks.index')" />

    {!! view_render_event('bagisto.admin.tabbypayment.webhooks.list.after') !!}
</x-admin::layouts>
