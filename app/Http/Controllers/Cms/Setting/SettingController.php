<?php

namespace App\Http\Controllers\Cms\Setting;

use App\Actions\Cms\Setting\Setting\SaveSettingAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\Setting\Setting\SaveSettingRequest;
use App\Models\Setting\Setting;
use App\Services\ExchangeRateService;
use App\Traits\WithGetFilterData;
use Illuminate\Support\Facades\Gate;

class SettingController extends Controller
{
    use WithGetFilterData;

    protected string $resource = Setting::class;

    /**
     * Display a listing of the resource.
     */
    public function index(ExchangeRateService $exchangeRateService)
    {
        Gate::authorize('view'.$this->resource);

        return inertia('cms/setting/setting/Index', [
            'settingRecord' => Setting::first(),
            'exchangeRateInfo' => $exchangeRateService->getUsdToIdrRate(),
        ]);
    }

    /**
     * Save the specified resource in storage.
     */
    public function save(SaveSettingRequest $request, SaveSettingAction $action)
    {
        Gate::authorize('update'.$this->resource);

        $action->handle($request->validated());

        return back();
    }

    /**
     * Force-refresh the automatic USD to IDR exchange rate cache.
     */
    public function refreshExchangeRate(ExchangeRateService $exchangeRateService)
    {
        Gate::authorize('update'.$this->resource);

        $exchangeRateService->refreshAutoRate();

        return back();
    }
}
