<?php

namespace App\Actions\Cms\Order\ManualTopup;

use App\Mail\GiftSend;
use App\Models\Order\Order;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendNotificationAction
{
    /**
     * Handle the action.
     */
    public function handle(Order $order, array $data): void
    {
        switch ($data['action']) {
            case 'gift_send':
                $message = getSetting('template_gift_order_completion');
                $title = 'Pesanan Selesai';
                break;
            default:
                throw new \InvalidArgumentException('Invalid notification action: '.$data['action']);
                break;
        }

        $message = (string) ($message ?? '');
        $message = str_replace('{app_name}', (string) config('app.name', ''), $message);
        $message = str_replace('{customer_name}', (string) ($order->name ?? ''), $message);
        $message = str_replace('{order_id}', (string) ($order->reference ?? ''), $message);
        $message = str_replace('{cs_link}', (string) (getSetting('cs') ?? ''), $message);

        // Send message via email
        $isError = false;
        if (filled($order->email)) {
            try {
                Mail::to($order->email)->send(new GiftSend($order));
            } catch (\Throwable $e) {
                $isError = true;
                Log::error('Failed to send manual topup notification email', [
                    'order_id' => $order->id,
                    'action' => $data['action'] ?? null,
                    'error' => $e->getMessage(),
                ]);
            }
        } else {
            $isError = true;
        }

        $order->notifications()->create([
            'provider' => 'email',
            'title' => $title,
            'content' => $message,
            'error' => $isError,
        ]);
    }
}
