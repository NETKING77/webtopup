<?php

namespace App\Http\Controllers\Main;

use App\Actions\Main\UpdateTransactionAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Main\UpdateTransactionRequest;
use App\Models\Order\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class LegacyStorefrontRedirectController extends Controller
{
    public function home(Request $request): RedirectResponse
    {
        return $this->redirectWithQuery($request, route('home', absolute: false), 302);
    }

    public function privacyPolicy(Request $request): RedirectResponse
    {
        return $this->redirectWithQuery($request, route('privacy-policy', absolute: false), 301);
    }

    public function terms(Request $request): RedirectResponse
    {
        return $this->redirectWithQuery($request, route('terms', absolute: false), 301);
    }

    public function brand(Request $request, string $brand): RedirectResponse
    {
        return $this->redirectWithQuery($request, route('product.show', ['brand' => $brand], absolute: false), 301);
    }

    public function transactionCheck(Request $request): RedirectResponse
    {
        return $this->redirectWithQuery($request, route('transaction.check', absolute: false), 301);
    }

    public function transactionShow(Request $request, Order $order): RedirectResponse
    {
        $expires = $request->query('expires');

        if (is_numeric($expires) && (int) $expires > now()->getTimestamp()) {
            $url = URL::temporarySignedRoute(
                'transaction.show',
                Carbon::createFromTimestamp((int) $expires),
                ['order' => $order->reference],
            );

            return redirect()->to($url);
        }

        return redirect()->to(transactionUrl($order));
    }

    public function transactionProof(Request $request, Order $order, TransactionController $controller): Response
    {
        return $controller->proof($request, $order);
    }

    public function transactionUpdate(
        UpdateTransactionRequest $request,
        Order $order,
        UpdateTransactionAction $action,
        TransactionController $controller,
    ): RedirectResponse {
        return $controller->update($request, $order, $action);
    }

    public function profile(Request $request): RedirectResponse
    {
        return $this->redirectWithQuery($request, route('main.profile.index', absolute: false), 302);
    }

    private function redirectWithQuery(Request $request, string $destination, int $status = 302): RedirectResponse
    {
        $query = $request->getQueryString();
        $target = ($query !== null && $query !== '') ? "{$destination}?{$query}" : $destination;

        return redirect()->to($target, $status);
    }
}
