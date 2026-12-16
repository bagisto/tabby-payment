<?php

namespace Webkul\TabbyPayment\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Webkul\TabbyPayment\Contracts\TabbyWebhook as TabbyWebhookContract;

#[Table('tabby_webhooks')]
#[Guarded(['id', 'created_at', 'updated_at'])]
class TabbyWebhook extends Model implements TabbyWebhookContract {}
