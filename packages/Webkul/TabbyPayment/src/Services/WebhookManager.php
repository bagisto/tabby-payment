<?php

namespace Webkul\TabbyPayment\Services;

use Illuminate\Support\Str;
use Webkul\TabbyPayment\Contracts\TabbyWebhook;
use Webkul\TabbyPayment\Helpers\Tabby;
use Webkul\TabbyPayment\Repositories\TabbyWebhookRepository;

class WebhookManager
{
    /**
     * Header Tabby echoes on every webhook delivery.
     */
    public const SIGNATURE_HEADER = 'X-Tabby-Webhook-Token';

    public function __construct(
        protected Tabby $tabbyHelper,
        protected TabbyWebhookRepository $tabbyWebhookRepository,
    ) {}

    /**
     * Register the webhook for the environment linked to the current secret
     * key.
     *
     * Tabby chooses the environment from the key. A production key creates
     * production webhooks, and a test key creates test webhooks. The request
     * only accepts `url` and `header`.
     *
     * @return TabbyWebhook|null
     */
    public function sync()
    {
        $this->removeExisting();

        $isTest = ! (bool) $this->tabbyHelper->getConfigData('live_mode');

        [$code, $url] = $isTest
            ? ['sandbox_notification', route('shop.tabbypayment.notification_sandbox')]
            : ['production_notification', route('shop.tabbypayment.notification_production')];

        $header = [
            'title' => self::SIGNATURE_HEADER,
            'value' => Str::random(48),
        ];

        $response = $this->tabbyHelper->registerWebhook([
            'url' => $url,
            'header' => $header,
        ]);

        if (empty($response['id'])) {
            return null;
        }

        return $this->tabbyWebhookRepository->create([
            'code' => $code,
            'url' => $url,
            'webhook_id' => $response['id'],
            'is_test' => (int) $isTest,
            'header_title' => $header['title'],
            'header_value' => $header['value'],
        ]);
    }

    /**
     * Drop the webhooks this store previously registered.
     *
     *
     * @return void
     */
    protected function removeExisting()
    {
        foreach ($this->tabbyWebhookRepository->get() as $webhook) {
            try {
                $this->tabbyHelper->removeWebhook($webhook->webhook_id);
            } catch (\Exception $e) {
                report($e);
            }

            $this->tabbyWebhookRepository->delete($webhook->id);
        }
    }
}
