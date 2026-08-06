<?php

namespace Webkul\TabbyPayment\Repositories;

use Webkul\Core\Eloquent\Repository;
use Webkul\TabbyPayment\Contracts\TabbyWebhook;

class TabbyWebhookRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return TabbyWebhook::class;
    }
}
