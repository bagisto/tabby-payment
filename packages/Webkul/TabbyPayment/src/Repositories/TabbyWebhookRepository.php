<?php

namespace Webkul\TabbyPayment\Repositories;

use Illuminate\Container\Container;
use Webkul\Core\Eloquent\Repository;
use Webkul\TabbyPayment\Contracts\TabbyWebhook;

class TabbyWebhookRepository extends Repository
{
    /**
     * Create a new repository instance.
     *
     * @return void
     */
    public function __construct(
        Container $container
    ) {
        parent::__construct($container);
    }

    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return TabbyWebhook::class;
    }
}
