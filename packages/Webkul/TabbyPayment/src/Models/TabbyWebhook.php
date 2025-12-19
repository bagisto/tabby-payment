<?php

namespace Webkul\TabbyPayment\Models;

use Illuminate\Database\Eloquent\Model;
use Webkul\TabbyPayment\Contracts\TabbyWebhook as TabbyWebhookContract;

class TabbyWebhook extends Model implements TabbyWebhookContract
{
    protected $table = 'tabby_webhooks';

    protected $guarded = [];
}
