<?php

namespace App\Actions\Api\V1\Callback;

use App\Enums\DigiflazzStatusEnum;
use App\Enums\PaymentStatusEnum;
use App\Mail\TopupFailed;
use App\Mail\TopupSuccess;
use App\Models\Order\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Triyatna\Digiflazz\Helpers\Webhook;

class HandleDigiflazzCallbackAction
{
    public function handle(?string $signature, string $payload, array|string $data)
    {
        if (! is_array($data)) {
            $decoded = json_decode($data, true);
            $data = is_array($decoded) ? $decoded : [];
        }

        $this->assertData($data);

        /**
         * Signature validation (fail closed if secret is missing)
         */
        $secret = config('digiflazz.webhook_secret');

        if (! is_string($secret) || $secret === '' || ! Webhook::validate($signature ?? '', $payload, $secret)) {
            throw new \Exception('Invalid signature', 403);
        }

        Log::info('Digiflazz Callback Received', [
            'ref_id' => $data['ref_id'],
            'status' => $data['status'],
            'rc' => $data['rc'] ?? null,
        ]);

        $result = DB::transaction(function () use ($data) {
            $order = Order::with('product')
                ->where('reference', $data['ref_id'])
                ->lockForUpdate()
                ->firstOrFail();

            // Only accept Digiflazz updates for settled Digiflazz orders.
            if ($order->payment_status !== PaymentStatusEnum::SETTLEMENT || $order->product?->provider !== 'digiflazz') {
                return null;
            }

            // Idempotent: ignore duplicate callbacks for an already-fulfilled or already-failed order.
            if ($order->topup_status === DigiflazzStatusEnum::SUCCESS) {
                return null;
            }

            $status = strtolower((string) ($data['status'] ?? ''));
            $rc = (string) ($data['rc'] ?? '');

            // Pending callbacks mean Digiflazz is still processing — never mark failed yet.
            if ($status === 'pending' || $rc === '03') {
                $order->update([
                    'topup_status' => DigiflazzStatusEnum::ON_PROGRESS,
                ]);

                return null;
            }

            $isSuccess = $status === 'sukses' && $rc === '00';

            if (! $isSuccess && $order->topup_status === DigiflazzStatusEnum::FAILED) {
                return null;
            }

            $order->update(
                $isSuccess
                    ? [
                        'sn' => $data['sn'] ?? null,
                        'topup_status' => DigiflazzStatusEnum::SUCCESS,
                    ]
                    : [
                        'topup_status' => DigiflazzStatusEnum::FAILED,
                    ]
            );

            return [$order, $isSuccess];
        });

        if ($result === null) {
            return;
        }

        [$order, $isSuccess] = $result;

        $isSuccess
            ? $this->sendSuccessNotification($order)
            : $this->sendFailedNotification($order);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function assertData(array $data): void
    {
        foreach (['ref_id', 'status'] as $key) {
            if (! array_key_exists($key, $data)) {
                throw new \Exception('Invalid callback payload', 400);
            }
        }
    }

    protected function sendSuccessNotification(Order $order): void
    {
        $message = (string) (getSetting('template_order_completed') ?? '');
        $message = str_replace('{customer_name}', (string) $order->name, $message);
        $message = str_replace('{order_id}', (string) $order->reference, $message);
        $message = str_replace('{app_name}', (string) config('app.name'), $message);
        $message = str_replace('{link}', transactionUrl($order), $message);
        $message = str_replace('{cs_link}', (string) (getSetting('cs') ?? ''), $message);

        $isError = false;
        if ($order->email) {
            try {
                Mail::to($order->email)->send(new TopupSuccess($order));
            } catch (\Throwable $e) {
                $isError = true;
                Log::error('Failed to send Digiflazz success email', [
                    'reference' => $order->reference,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $order->notifications()->create([
            'provider' => 'email',
            'title' => 'Order Completed',
            'content' => $message,
            'error' => $isError,
        ]);
    }

    protected function sendFailedNotification(Order $order): void
    {
        $message = (string) (getSetting('template_order_failed') ?? '');
        $message = str_replace('{customer_name}', (string) $order->name, $message);
        $message = str_replace('{order_id}', (string) $order->reference, $message);
        $message = str_replace('{app_name}', (string) config('app.name'), $message);
        $message = str_replace('{link}', transactionUrl($order), $message);
        $message = str_replace('{cs_link}', (string) (getSetting('cs') ?? ''), $message);

        $isError = false;
        if ($order->email) {
            try {
                Mail::to($order->email)->send(new TopupFailed($order));
            } catch (\Throwable $e) {
                $isError = true;
                Log::error('Failed to send Digiflazz failed email', [
                    'reference' => $order->reference,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $order->notifications()->create([
            'provider' => 'email',
            'title' => 'Order Failed',
            'content' => $message,
            'error' => $isError,
        ]);
    }
}
