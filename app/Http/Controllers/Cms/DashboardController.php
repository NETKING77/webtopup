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
            'analytics' => fn (): array => $this->buildAnalytics(),
        ]);
    }

    /**
     * Build lightweight SQL-aggregated monthly revenue and 28-day order activity data.
     *
     * @return array{
     *     currentYear: int,
     *     previousYear: int,
     *     currentMonthIndex: int,
     *     monthly: array{
     *         cur: array<int, int>,
     *         prev: array<int, int>,
     *         ordersCur: array<int, int>,
     *         ordersPrev: array<int, int>,
     *     },
     *     heatmap: array<int, array<int, int>>,
     *     weeklyManual: array<int, int>,
     *     dailyActivity: array<int, int>,
     * }
     */
    private function buildAnalytics(): array
    {
        $now = now();
        $currentYear = $now->year;
        $previousYear = $currentYear - 1;
        $productIds = $this->giftProductIds();

        $curRevenue = array_fill(0, 12, 0);
        $prevRevenue = array_fill(0, 12, 0);
        $curOrders = array_fill(0, 12, 0);
        $prevOrders = array_fill(0, 12, 0);
        $heatmap = array_fill(0, 4, array_fill(0, 7, 0));
        $weeklyManual = array_fill(0, 4, 0);
        $dailyActivity = array_fill(0, 10, 0);

        $windowStart = $now->copy()->subDays(27)->startOfDay();
        $dailyStart = $now->copy()->subDays(9)->startOfDay();
        $timezone = config('app.timezone');

        // 4-week manual payment activity for the Payment Review mini-bars
        $manualTimestamps = Order::query()
            ->whereHas('payment', fn ($q) => $q->where('driver', 'manual'))
            ->where('created_at', '>=', $windowStart)
            ->toBase()
            ->pluck('created_at');

        foreach ($manualTimestamps as $timestamp) {
            if (! $timestamp) {
                continue;
            }

            $date = Carbon::parse($timestamp)->timezone($timezone);
            $daysFromStart = (int) $windowStart->diffInDays($date, false);

            if ($daysFromStart >= 0 && $daysFromStart < 28) {
                $weekIndex = intdiv($daysFromStart, 7);
                $weeklyManual[$weekIndex]++;
            }
        }

        if ($productIds !== []) {
            $giftOrderQuery = $this->giftOrderQuery($productIds);
            $yearStart = Carbon::create($previousYear, 1, 1, 0, 0, 0, $timezone);
            $yearEnd = Carbon::create($currentYear, 12, 31, 23, 59, 59, $timezone);

            $paymentQuery = Payment::query()
                ->whereNotNull('paid_at')
                ->where('payable_type', (new Order)->getMorphClass())
                ->whereIn('payable_id', (clone $giftOrderQuery)->select('orders.id'))
                ->whereBetween('paid_at', [$yearStart, $yearEnd]);

            if (DB::getDriverName() === 'sqlite') {
                $monthlyRows = $paymentQuery
                    ->selectRaw("CAST(strftime('%Y', paid_at) AS INTEGER) as yr, CAST(strftime('%m', paid_at) AS INTEGER) as mo, SUM(amount) as total_amount, COUNT(*) as total_orders")
                    ->groupByRaw("strftime('%Y', paid_at), strftime('%m', paid_at)")
                    ->get();
            } else {
                $monthlyRows = $paymentQuery
                    ->selectRaw('YEAR(paid_at) as yr, MONTH(paid_at) as mo, SUM(amount) as total_amount, COUNT(*) as total_orders')
                    ->groupByRaw('YEAR(paid_at), MONTH(paid_at)')
                    ->get();
            }

            foreach ($monthlyRows as $row) {
                $year = (int) $row->yr;
                $monthIndex = (int) $row->mo - 1;

                if ($monthIndex < 0 || $monthIndex > 11) {
                    continue;
                }

                if ($year === $currentYear) {
                    $curRevenue[$monthIndex] = (int) $row->total_amount;
                    $curOrders[$monthIndex] = (int) $row->total_orders;
                } elseif ($year === $previousYear) {
                    $prevRevenue[$monthIndex] = (int) $row->total_amount;
                    $prevOrders[$monthIndex] = (int) $row->total_orders;
                }
            }

            // Last 28 days timestamps for the 7x4 heatmap & 10-day equaliser bars
            $recentOrderTimestamps = (clone $giftOrderQuery)
                ->where('created_at', '>=', $windowStart)
                ->toBase()
                ->pluck('created_at');

            foreach ($recentOrderTimestamps as $timestamp) {
                if (! $timestamp) {
                    continue;
                }

                $date = Carbon::parse($timestamp)->timezone($timezone);
                $dayCol = $date->dayOfWeekIso - 1; // 0 = Mon .. 6 = Sun
                $hour = $date->hour;

                $slotRow = match (true) {
                    $hour < 8 => 0,
                    $hour < 12 => 1,
                    $hour < 16 => 2,
                    default => 3,
                };

                $heatmap[$slotRow][$dayCol]++;

                $dayOffset = (int) $dailyStart->diffInDays($date->copy()->startOfDay(), false);

                if ($dayOffset >= 0 && $dayOffset < 10) {
                    $dailyActivity[$dayOffset]++;
                }
            }
        }

        return [
            'currentYear' => $currentYear,
            'previousYear' => $previousYear,
            'currentMonthIndex' => $now->month - 1,
            'monthly' => [
                'cur' => $curRevenue,
                'prev' => $prevRevenue,
                'ordersCur' => $curOrders,
                'ordersPrev' => $prevOrders,
            ],
            'heatmap' => $heatmap,
            'weeklyManual' => $weeklyManual,
            'dailyActivity' => $dailyActivity,
        ];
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
