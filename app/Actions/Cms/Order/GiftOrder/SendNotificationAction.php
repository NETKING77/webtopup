<?php

namespace App\Actions\Cms\Order\GiftOrder;

use App\Mail\AdminAddFreind;
use App\Mail\GiftSend;
use App\Mail\UserConfirmFreind;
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
            case 'admin_add_friend':
                // Message
                $message = getSetting('template_gift_order_admin_friend_request');
                $title = 'Permintaan Konfirmasi Teman';
                $mailable = new AdminAddFreind($order);
                break;
            case 'user_confirm_friend':
                // Message
                $message = getSetting('template_gift_order_user_friend_confirmation');
                $title = 'Konfirmasi Teman Berhasil';
                $mailable = new UserConfirmFreind($order);
                break;
            case 'gift_send':
                $message = getSetting('template_gift_order_completion');
                $title = 'Pesanan Hadiah Selesai';
                $mailable = new GiftSend($order);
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
                Mail::to($order->email)->send($mailable);
            } catch (\Throwable $e) {
                $isError = true;
                Log::error('Failed to send gift order notification email', [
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
