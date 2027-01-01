<?php

namespace App\Http\Controllers\Cms\Order;

use App\Http\Controllers\Controller;
use App\Models\Order\Order;
use App\Models\Payment\Payment;
use Illuminate\Support\Facades\Gate;

class PaymentProofController extends Controller
{
    public function __invoke(Payment $payment)
    {
        Gate::authorize('view'.Order::class);

        abort_unless($payment->driver === 'manual', 404);

        $media = $payment->getFirstMedia('image');
        abort_unless($media !== null, 404);

        $path = $media->getPath();
        abort_unless(is_file($path), 404);

        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];
        $detectedMime = (string) ($media->mime_type ?: (@mime_content_type($path) ?: ''));
        $isSafeImage = in_array($detectedMime, $allowedMimeTypes, true);

        $headers = [
            'Content-Type' => $isSafeImage ? $detectedMime : 'application/octet-stream',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ];

        if (! $isSafeImage) {
            $headers['Content-Disposition'] = 'attachment; filename="payment-proof"';
        }

        return response()->file($path, $headers);
    }
}
