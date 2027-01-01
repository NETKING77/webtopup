<?php

namespace App\Http\Controllers\Main;

use App\Actions\Main\CheckVoucherAction;
use App\Actions\Main\StoreTransactionAction;
use App\Actions\Main\UpdateTransactionAction;
use App\Enums\PaymentStatusEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Main\CheckVoucherRequest;
use App\Http\Requests\Main\StoreTransactionRequest;
use App\Http\Requests\Main\UpdateTransactionRequest;
use App\Models\Account\Account;
use App\Models\Order\Order;
use App\Traits\WithReturnResponse;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TransactionController extends Controller
{
    use WithReturnResponse;

    /**
     * Display a listing of the resource.
     */
    public function check(Request $request)
    {
        // Search by reference if provided - redirect to show
        if ($request->has('reference')) {
            $reference = $request->input('reference');
            if (! is_string($reference) || trim($reference) === '') {
                return back()->withErrors(['reference' => 'Nomor referensi tidak valid.'])->withInput();
            }

            $order = Order::where('reference', trim($reference))->first();

            // Check if order exists
            if (! $order) {
                return back()->withErrors(['reference' => 'Pesanan dengan nomor referensi tersebut tidak ditemukan.'])->withInput();
            }

            return redirect(transactionUrl($order));
        }

        $setting = getSetting();
        $settingTitle = $setting['title'] ?? null;
        $settingFavicon = ($setting['favicon'] ?? null) ?: '/favicon.svg';

        $latestOrder = Cache::flexible('transactions:latest:public', [15, 30], function () {
            return Order::query()
                ->select([
                    'id',
                    'p_p_o_b_product_id',
                    'reference',
                    'total_amount',
                    'payment_status',
                    'topup_status',
                    'submited',
                    'created_at',
                ])
                ->with(['product:id,provider'])
                ->latest()
                ->limit(5)
                ->get()
                ->map(function (Order $order) {
                    $accountId = isset($order->submited['account_id'])
                        ? $this->maskString((string) $order->submited['account_id'], 2)
                        : '';

                    return [
                        'id' => $order->id,
                        'created_at' => $order->created_at,
                        'reference' => $this->maskString((string) $order->reference, 4),
                        'total_amount' => $this->maskString((string) $order->total_amount, 3),
                        'payment_status' => $order->payment_status,
                        'topup_status' => $order->topup_status,
                        'product' => $order->product ? ['provider' => $order->product->provider] : null,
                        'submited' => [
                            'account_id' => $accountId,
                            'gift_send' => (bool) ($order->submited['gift_send'] ?? false),
                        ],
                    ];
                })
                ->values()
                ->all();
        });

        return inertia()->render('main/TransactionCheck', [
            'latestOrder' => $latestOrder,
        ])->withViewData([
            'meta' => [
                'title' => 'Cek Transaksi - '.$settingTitle,
                'description' => 'Cek status transaksi top up game Anda di '.$settingTitle.'. Masukkan nomor transaksi untuk melihat detail pesanan Anda.',
                'keywords' => 'cek transaksi, status pesanan, lacak pesanan, '.$settingTitle.', topup game',
                'author' => $settingTitle,
                'application_name' => $settingTitle,
                'url' => route('transaction.check'),
                'image' => config('app.url').$settingFavicon,
            ],
        ]);
    }

    /**
     * Stream a manual payment proof image from private storage (authorized via signed URL or session/owner).
     */
    public function proof(Request $request, Order $order)
    {
        $order->loadMissing('payment.media');
        $payment = $order->payment;

        abort_unless($payment && $payment->driver === 'manual', 404);

        $media = $payment->getFirstMedia('image');
        abort_unless($media !== null, 404);

        $isOwnerOrAdmin = auth()->check() && (
            auth()->id() === $order->user_id
            || auth()->user()->hasAnyRole(['superadmin', 'admin'])
        );
        $hasCreatedSessionAccess = in_array(
            $order->reference,
            (array) $request->session()->get('owned_order_references', []),
            true,
        );

        abort_unless($request->hasValidSignature() || $isOwnerOrAdmin || $hasCreatedSessionAccess, 403);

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

    /**
     * Display the specified transaction.
     */
    public function show(Order $order)
    {
        $order->load('payment.media', 'product.media', 'brand.media', 'product.brand.category', 'media');

        // Map product image
        if ($order->product) {
            $order->product->image = $order->product->getFirstMediaUrl('image') ?: $order->brand?->getFirstMediaUrl('default_product_image');
            $order->product->makeHidden('media');
        }

        // Map brand image
        if ($order->brand) {
            $order->brand->image = $order->brand->getFirstMediaUrl('image');
            $order->brand->makeHidden('media');
        }

        $isOwnerOrAdmin = auth()->check() && (
            auth()->id() === $order->user_id
            || auth()->user()->hasAnyRole(['superadmin', 'admin'])
        );
        $hasCreatedSessionAccess = in_array(
            $order->reference,
            (array) request()->session()->get('owned_order_references', []),
            true,
        );
        $canManageOrder = $isOwnerOrAdmin || $hasCreatedSessionAccess;

        // Payment proof image for manual payment (private authorized URL only for owner/admin/checkout session)
        if ($order->payment) {
            if ($order->payment->driver === 'manual') {
                $order->payment->image = $canManageOrder
                    ? $order->payment->proofUrl($order->reference)
                    : '';
            }
            $order->payment->makeHidden('media');

            if (! $canManageOrder) {
                $order->payment->makeHidden(['order_id', 'transaction_id']);
            }
        }

        // Load media specific for gift/manual topup orders
        if ($order->product) {
            $submittedData = is_array($order->submited) ? $order->submited : [];

            // Only expose proof URLs and admin IGN to the owner/checkout session/admin
            if ($order->product->provider === 'gift') {
                $submittedData['admin_add_friend_proof'] = $canManageOrder ? $order->getFirstMediaUrl('admin_add_friend_proof') : '';
                $submittedData['user_confirm_friend_proof'] = $canManageOrder ? $order->getFirstMediaUrl('user_confirm_friend_proof') : '';
                $submittedData['gift_send_proof'] = $canManageOrder ? $order->getFirstMediaUrl('gift_send_proof') : '';
            } elseif ($order->product->provider === 'manual_topup') {
                $submittedData['gift_send_proof'] = $canManageOrder ? $order->getFirstMediaUrl('gift_send_proof') : '';
            }

            if (! $canManageOrder && isset($submittedData['admin_account_ign']) && $submittedData['admin_account_ign'] !== '') {
                $submittedData['admin_account_ign'] = $this->maskString((string) $submittedData['admin_account_ign'], 2);
            }

            $order->submited = $submittedData;
        }

        $order->makeHidden('media');

        // Try to get Mobile Legends account nickname
        $mlAccount = null;
        if (isset($order->submited['account_id']) && isset($order->submited['server_id'])) {
            $mlAccount = Account::where('game', 'mobilelegend')
                ->where('uid', $order->submited['account_id'])
                ->where('server', $order->submited['server_id'])
                ->first();
        }

        // Only expose unmasked SN, nickname, and manual payment proof upload URL to the checkout session or authenticated owner/admin.
        if (! $canManageOrder && $order->sn) {
            $order->sn = $this->maskString((string) $order->sn, 4);
        }

        $nickname = $mlAccount?->username;
        if (! $canManageOrder && is_string($nickname) && $nickname !== '') {
            $nickname = $this->maskString($nickname, 2);
        }

        $order = $this->maskData($order);

        return inertia('main/TransactionShow', [
            'order' => $order,
            'mlAccountNickname' => $nickname,
            'signedUpdateUrl' => ($canManageOrder && $order->payment?->driver === 'manual' && $order->payment?->paid_at === null)
                ? transactionUpdateUrl($order)
                : '',
        ]);
    }

    /**
     * Store a newly created transaction in storage.
     */
    public function store(StoreTransactionRequest $request, StoreTransactionAction $action)
    {
        try {
            $order = DB::transaction(function () use ($request, $action) {
                return $action->handle($request->only([
                    'type',
                    'account_id',
                    'server_id',
                    'product_id',
                    'email',
                    'name',
                    'phone',
                    'payment_type',
                    'payment_method',
                    'p_p_o_b_brand_id',
                    'p_p_o_b_product_id',
                    'voucher_code',
                    'submited',
                ]));
            });

            $owned = (array) $request->session()->get('owned_order_references', []);
            $owned[] = $order->reference;
            $request->session()->put('owned_order_references', array_slice(array_values(array_unique($owned)), -20));

            return redirect(transactionUrl($order));
        } catch (\DomainException $e) {
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        } catch (QueryException|ConnectionException $e) {
            Log::error('Checkout transaction error', [
                'error' => $e->getMessage(),
            ]);

            return back()->withErrors(['error' => 'Terjadi gangguan saat memproses pesanan. Silakan coba lagi.'])->withInput();
        } catch (\Throwable $e) {
            Log::error('Checkout transaction unexpected error', [
                'error' => $e->getMessage(),
            ]);

            return back()->withErrors(['error' => 'Terjadi gangguan saat memproses pesanan. Silakan coba lagi.'])->withInput();
        }
    }

    /**
     * Update payment proof for manual payment
     */
    public function update(UpdateTransactionRequest $request, Order $order, UpdateTransactionAction $action)
    {
        $order->loadMissing('payment');

        abort_unless(
            $order->payment
                && $order->payment->driver === 'manual'
                && $order->payment->paid_at === null
                && $order->payment_status === PaymentStatusEnum::PENDING
                && (! $order->payment->expired_at || $order->payment->expired_at->isFuture()),
            403,
            'Bukti pembayaran sudah tidak dapat diperbarui.'
        );

        $action->handle($order, $request->validated());

        return back();
    }

    /**
     * Check voucher validity
     */
    public function checkVoucher(CheckVoucherRequest $request, CheckVoucherAction $action)
    {
        $result = $action->handle($request->validated());

        if (! $result['valid']) {
            return $this->responseWithError($result['message'], 422);
        }

        return $this->responseWithSuccess($result);
    }

    /**
     * Remove the specified resource from storage.
     */
    private function maskData(Order $order): Order
    {
        if (filled($order->name)) {
            $order->name = $this->maskString((string) $order->name, 2);
        }

        if (filled($order->email)) {
            $order->email = $this->maskEmail((string) $order->email);
        }

        if (filled($order->phone)) {
            $order->phone = $this->maskString((string) $order->phone, 4);
        }

        $submited = is_array($order->submited) ? $order->submited : [];

        if (isset($submited['account_id']) && filled($submited['account_id'])) {
            $submited['account_id'] = $this->maskString((string) $submited['account_id'], 2);
        }

        if (isset($submited['server_id']) && filled($submited['server_id'])) {
            $submited['server_id'] = $this->maskString((string) $submited['server_id'], 2);
        }

        $order->submited = $submited;

        return $order;
    }

    private function maskString(string $value, int $visibleSuffix): string
    {
        $len = mb_strlen($value);
        if ($len === 0) {
            return '';
        }

        if ($len <= $visibleSuffix) {
            return str_repeat('*', max(3, $len));
        }

        return str_repeat('*', $len - $visibleSuffix).mb_substr($value, -$visibleSuffix);
    }

    private function maskEmail(string $email): string
    {
        if (! str_contains($email, '@')) {
            return $this->maskString($email, 2);
        }

        [$local, $domain] = explode('@', $email, 2);
        $maskedLocal = mb_strlen($local) <= 2
            ? mb_substr($local, 0, 1).'***'
            : mb_substr($local, 0, 1).str_repeat('*', mb_strlen($local) - 2).mb_substr($local, -1);

        $domainParts = explode('.', $domain);
        if (count($domainParts) >= 2) {
            $tld = array_pop($domainParts);
            $domainBody = implode('.', $domainParts);
            $maskedDomain = mb_substr($domainBody, 0, 1).'***.'.$tld;
        } else {
            $maskedDomain = '***';
        }

        return $maskedLocal.'@'.$maskedDomain;
    }
}
