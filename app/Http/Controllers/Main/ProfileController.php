<?php

namespace App\Http\Controllers\Main;

use App\Http\Controllers\Controller;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\Order\Order;
use App\Traits\WithGetFilterData;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    use WithGetFilterData;

    public function index(Request $request)
    {
        $user = $request->user();

        $order = $request?->order ?? 'desc';
        $orderBy = $request?->orderBy ?? 'created_at';
        $paginate = $request?->paginate ?? 10;
        $searchBySpecific = $request?->searchBySpecific ?? '';
        $search = $request?->search ?? '';

        return inertia('main/Profile', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => session('status'),
            'transactions' => $this->getDataWithFilter(
                model: Order::with(['product:id,name', 'brand:id,name'])
                    ->select([
                        'id',
                        'user_id',
                        'p_p_o_b_brand_id',
                        'p_p_o_b_product_id',
                        'reference',
                        'total_amount',
                        'payment_status',
                        'created_at',
                    ])
                    ->where('user_id', $user->id),
                searchBy: [
                    'reference',
                ],
                order: $order,
                orderBy: $orderBy,
                paginate: $paginate,
                searchBySpecific: $searchBySpecific,
                s: $search,
            )->through(fn (Order $tx) => [
                'id' => $tx->id,
                'reference' => $tx->reference,
                'created_at' => $tx->created_at,
                'total_amount' => $tx->total_amount,
                'payment_status' => $tx->payment_status,
                'detail_url' => transactionUrl($tx),
                'product' => $tx->product ? ['name' => $tx->product->name] : null,
                'brand' => $tx->brand ? ['name' => $tx->brand->name] : null,
            ]),
            'balance' => $user->balance ?? 0,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request)
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        HandleInertiaRequests::forgetUserAuthCache($request->user()->id);

        return to_route('main.profile.index');
    }
}
