<?php

namespace Webkul\TabbyPayment\Providers;

use Webkul\Core\Providers\CoreModuleServiceProvider;

class ModuleServiceProvider extends CoreModuleServiceProvider
{
    protected $models = [
        \Webkul\TabbyPayment\Models\TabbyWebhook::class,
    ];
}
