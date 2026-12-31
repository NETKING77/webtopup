<?php

namespace App\Http\Controllers\Cms;

use App\Enums\CacheGroupEnum;
use App\Enums\PaymentStatusEnum;
use App\Http\Controllers\Controller;
use App\Models\Order\Order;
use App\Models\Payment\Payment;
use App\Models\PPOB\PPOBProduct;
use App\Traits\WithVersionedCache;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    use WithVersionedCache;

    /**
     * Handle the incoming request.
     */
    public function index(Request $request)
    {
        Gate::authorize('view'.Order::class);

        return inertia('Dashboard', [
            'stats' => function () {
                $productIds = $this->giftProductIds();

                // Stats: Payment Review (Manual & Pending)
                $paymentReviewCount = Order::query()
                    ->whereHas('payment', fn ($q) => $q->where('driver', 'manual'))
                    ->where('payment_status', PaymentStatusEnum::PENDING)
                    ->count();

                if ($productIds === []) {
                    return [
                        'notProcessed' => 0,
                        'waiting' => 0,
                        'ready' => 0,
                        'gifted' => 0,
                        'revenue' => 0,
                        'paymentReview' => $paymentReviewCount,
                    ];
                }

                $giftOrderQuery = $this->giftOrderQuery($productIds);

                // Stats: Not Processed
                $notProcessedCount = (clone $giftOrderQuery)
                    ->where(function ($q) {
                        $q->where('submited->admin_add_friend_timestamp', '=', '')
                            ->orWhereNull('submited->admin_add_friend_timestamp');
                    })
                    ->where(function ($q) {
                        $q->where('submited->user_confirm_friend_timestamp', '=', '')
                            ->orWhereNull('submited->user_confirm_friend_timestamp');
                    })
                    ->where('payment_status', PaymentStatusEnum::SETTLEMENT)
                    ->where(function ($q) {
                        $q->where('submited->gift_send', false)
                            ->orWhere('submited->gift_send', 'false')
                            ->orWhere('submited->gift_send', 0)
                            ->orWhere('submited->gift_send', '0');
                    })
                    ->count();

                // Stats: Gifted
                $giftedCount = (clone $giftOrderQuery)
                    ->where(function ($q) {
                        $q->where('submited->gift_send', true)
                            ->orWhere('submited->gift_send', 'true')
                            ->orWhere('submited->gift_send', 1)
                            ->orWhere('submited->gift_send', '1');
                    })
                    ->count();

                // Stats: Waiting vs Ready
                $pendingGiftOrders = (clone $giftOrderQuery)
                    ->select(['id', 'submited'])
                    ->where('submited->admin_add_friend_timestamp', '!=', '')
                    ->where('submited->user_confirm_friend_timestamp', '!=', '')
                    ->where('payment_status', PaymentStatusEnum::SETTLEMENT)
                    ->where(function ($q) {
                        $q->where('submited->gift_send', false)
                            ->orWhere('submited->gift_send', 'false')
                            ->orWhere('submited->gift_send', 0)
                            ->orWhere('submited->gift_send', '0');
                    })
                    ->get();

                $waitingCount = 0;
                $readyCount = 0;

                foreach ($pendingGiftOrders as $order) {
                    $timestamp = $order->submited['user_confirm_friend_timestamp'] ?? null;
                    if (! is_string($timestamp) || $timestamp === '') {
                        continue;
                    }

                    try {
                        $readyDate = Carbon::parse($timestamp)->addDays(7);
                    } catch (\Throwable) {
                        continue;
                    }

                    if (floor(now()->diffInDays($readyDate)) < 1) {
                        $readyCount++;
                    } else {
                        $waitingCount++;
                    }
                }

                // Stats: Revenue (SQL aggregate avoids hydrating all paid orders into memory)
                $revenue = (int) Payment::query()
                    ->whereNotNull('paid_at')
                    ->where('payable_type', (new Order)->getMorphClass())
                    ->whereIn('payable_id', (clone $giftOrderQuery)->select('orders.id'))
                    ->sum('amount');

                return [
                    'notProcessed' => $notProcessedCount,
                    'waiting' => $waitingCount,
                    'ready' => $readyCount,
                    'gifted' => $giftedCount,
                    'revenue' => $revenue,
                    'paymentReview' => $paymentReviewCount,
                ];
            },
            'ordersWaiting' => function () {
                $productIds = $this->giftProductIds();
                if ($productIds === []) {
                    return [];
                }

                $query = $this->giftOrderQuery($productIds)
                    ->with('brand', 'product', 'payment.media', 'user')
                    ->where('submited->admin_add_friend_timestamp', '!=', '')
                    ->where('submited->user_confirm_friend_timestamp', '!=', '')
                    ->where(function ($q) {
                        $q->where('submited->gift_send', false)
                            ->orWhere('submited->gift_send', 'false')
                            ->orWhere('submited->gift_send', 0)
                            ->orWhere('submited->gift_send', '0');
                    })
                    ->where('payment_status', PaymentStatusEnum::SETTLEMENT);

                if (DB::getDriverName() === 'sqlite') {
                    $query->orderBy('submited->user_confirm_friend_timestamp', 'asc');
                } else {
                    $query->orderByRaw("CAST(JSON_UNQUOTE(JSON_EXTRACT(submited, '$.user_confirm_friend_timestamp')) AS DATETIME) ASC");
                }

                $ordersWaiting = $query->take(10)->get();

                $ordersWaiting->each(function ($order) {
                    if ($order->payment && $order->payment->driver === 'manual') {
                        $order->payment->image = $order->payment->proofUrl(forCms: true);
                    }
                    $order->payment?->makeHidden('media');
                });

                return $ordersWaiting;
            },
            'ordersNotProcessed' => function () {
                $productIds = $this->giftProductIds();
                if ($productIds === []) {
                    return [];
                }

                $ordersNotProcessed = $this->giftOrderQuery($productIds)
                    ->with('brand', 'product', 'payment.media', 'user')
                    ->where(function ($q) {
                        $q->where('submited->admin_add_friend_timestamp', '=', '')
                            ->orWhereNull('submited->admin_add_friend_timestamp');
                    })
                    ->where(function ($q) {
                        $q->where('submited->user_confirm_friend_timestamp', '=', '')
                            ->orWhereNull('submited->user_confirm_friend_timestamp');
                    })
                    ->where(function ($q) {
                        $q->where('submited->gift_send', false)
                            ->orWhere('submited->gift_send', 'false')
                            ->orWhere('submited->gift_send', 0)
                            ->orWhere('submited->gift_send', '0');
                    })
                    ->where('payment_status', PaymentStatusEnum::SETTLEMENT)
                    ->orderBy('created_at', 'asc')
                    ->take(10)
                    ->get();

                $ordersNotProcessed->each(function ($order) {
                    if ($order->payment && $order->payment->driver === 'manual') {
                        $order->payment->image = $order->payment->proofUrl(forCms: true);
                    }
                    $order->payment?->makeHidden('media');
                });

                return $ordersNotProcessed;
            },
            'ordersPaymentReview' => function () {
                $ordersPaymentReview = Order::with('brand', 'product', 'payment.media', 'user')
                    ->whereHas('payment', fn ($q) => $q->where('driver', 'manual'))
                    ->where('payment_status', false)
                    ->orderBy('created_at', 'asc')
                    ->take(10)
                    ->get();

                $ordersPaymentReview->each(function ($order) {
                    if ($order->payment && $order->payment->driver === 'manual') {
                        $order->payment->image = $order->payment->proofUrl(forCms: true);
                    }
                    $order->payment?->makeHidden('media');
                });

                return $ordersPaymentReview;
            },
        ]);
    }

    /**
     * Cached list of gift and manual topup product IDs.
     *
     * @return array<int, int>
     */
    private function giftProductIds(): array
    {
        $hasRequest = app()->bound('request');

        if ($hasRequest && request()->attributes->has('_dashboard_gift_product_ids')) {
            return request()->attributes->get('_dashboard_gift_product_ids');
        }

        /** @var array<int, int> $productIds */
        $productIds = $this->rememberVersioned(
            CacheGroupEnum::BRANDS,
            'provider-ids:gift-manual',
            600,
            fn () => PPOBProduct::query()
                ->whereIn('provider', ['gift', 'manual_topup'])
                ->pluck('id')
                ->all(),
        );

        if ($hasRequest) {
            request()->attributes->set('_dashboard_gift_product_ids', $productIds);
        }

        return $productIds;
    }

    /**
     * Base query for gift and manual topup orders using cached indexed product ID lookup.
     *
     * @param  array<int, int>|null  $productIds
     */
    private function giftOrderQuery(?array $productIds = null): Builder
    {
        $productIds ??= $this->giftProductIds();

        if ($productIds === []) {
            return Order::query()->whereRaw('1 = 0');
        }

        return Order::query()->whereIn('p_p_o_b_product_id', $productIds);
    }
}
