<?php

namespace Webkul\TabbyPayment\Repositories;

use Illuminate\Container\Container;
use Webkul\Core\Eloquent\Repository;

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
        return \Webkul\TabbyPayment\Contracts\TabbyWebhook::class;
    }
}
