<?php

namespace Webkul\TabbyPayment\Models;

use Illuminate\Database\Eloquent\Model;
use Webkul\TabbyPayment\Contracts\TabbyWebhook as TabbyWebhookContract;

class TabbyWebhook extends Model implements TabbyWebhookContract
{
    /**
     * Define the table name to the model.
     *
     * @var string
     */
    protected $table = 'tabby_webhooks';

    /**
     * Define the guarded property to the model.
     *
     * @var array
     */
    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
    ];
}
