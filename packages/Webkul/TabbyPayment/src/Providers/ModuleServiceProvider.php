<?php

namespace Webkul\TabbyPayment\Providers;

use Webkul\Core\Providers\CoreModuleServiceProvider;
use Webkul\TabbyPayment\Models\TabbyWebhook;

class ModuleServiceProvider extends CoreModuleServiceProvider
{
    protected $models = [
        TabbyWebhook::class,
    ];
}
