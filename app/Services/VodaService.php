<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class VodaService
{
    public string $baseUrl;

    public string $token;

    public function __construct()
    {
        $this->baseUrl = config('voda.base_url');
        $this->token = config('voda.token');
    }

    public function sendMessage(string $phone, string $message, ?bool $linkPreview = false): bool
    {
        $sendMessage = Http::timeout(15)->post($this->baseUrl.'wuz/message', [
            'token' => $this->token,
            'phone' => $phone,
            'type' => 'text',
            'message' => $message,
            'link_preview' => $linkPreview,
        ]);

        if (! $sendMessage->successful()) {
            $maskedPhone = strlen($phone) > 4
                ? substr($phone, 0, 2).str_repeat('*', max(strlen($phone) - 4, 2)).substr($phone, -2)
                : str_repeat('*', strlen($phone));

            Log::error('Failed to send Voda message', [
                'phone' => $maskedPhone,
                'status' => $sendMessage->status(),
            ]);

            throw new \Exception('Failed to send message (HTTP '.$sendMessage->status().')');
        }

        return $sendMessage->successful();
    }
}
