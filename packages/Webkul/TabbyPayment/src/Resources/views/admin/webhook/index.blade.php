<x-admin::layouts>
    <!-- Title of the page -->
    <x-slot:title>
        @lang('tabbypayment::app.admin.webhook.title')
    </x-slot>

    <div class="flex gap-[16px] justify-between items-center max-sm:flex-wrap">
        <p class="text-[20px] text-gray-800 dark:text-white font-bold">
            @lang('tabbypayment::app.admin.webhook.title')
        </p>
        <div class="flex gap-x-[10px] items-center">
            <a href="{{ route('tabbypament.admin.webhook.store') }}" class="primary-button">
                @lang('tabbypayment::app.admin.webhook.generate')
            </a>
         
        </div>
    </div>

    <x-admin::datagrid :src="route('tabbypament.admin.webhook')"/>
</x-admin::layouts>