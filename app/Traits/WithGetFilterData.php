<?php

namespace App\Traits;

use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait WithGetFilterData
{
    public function getDataWithFilter(
        Model|Builder $model,
        array $searchBy = [],
        mixed $searchBySpecific = '',
        mixed $orderBy = 'id',
        mixed $order = 'asc',
        mixed $paginate = 10,
        mixed $s = '',
        string $paginateFunction = 'fastPaginate',
        array $allowedOrderBy = [],
    ) {
        $searchBySpecific = is_scalar($searchBySpecific) ? trim((string) $searchBySpecific) : '';
        $orderBy = is_scalar($orderBy) ? trim((string) $orderBy) : '';
        $order = is_scalar($order) ? trim((string) $order) : 'asc';
        $s = is_scalar($s) ? (string) $s : '';
        $paginateInt = is_numeric($paginate) ? (int) $paginate : 10;

        $safeSearchBy = array_values(array_filter(
            $searchBy,
            static fn ($column): bool => is_string($column) && preg_match('/^[a-zA-Z0-9_]+(\.[a-zA-Z0-9_]+)?$/', $column) === 1,
        ));

        if ($s !== '' && $safeSearchBy !== []) {
            $specificColumn = in_array($searchBySpecific, $safeSearchBy, true) ? $searchBySpecific : '';

            $model = $model->where(function ($query) use ($s, $safeSearchBy, $specificColumn) {
                if ($specificColumn !== '') {
                    $query->where($specificColumn, 'like', "%$s%");
                } else {
                    foreach ($safeSearchBy as $value) {
                        $query->orWhere($value, 'like', "%$s%");
                    }
                }
            });
        }

        $defaultOrderByColumns = [
            'id',
            'created_at',
            'updated_at',
            'order',
            'status',
            'amount',
            'total_amount',
            'payment_status',
            'topup_status',
            'sell_price',
            'buy_price',
            'used_count',
            'usage_limit',
            'start_date',
            'end_date',
            'users.id',
            'users.created_at',
            'users.updated_at',
            'menus.id',
            'menus.order',
            'menus.created_at',
            'menu_subs.id',
            'menu_subs.order',
            'menu_subs.created_at',
            ...$safeSearchBy,
        ];

        $validOrderByColumns = $allowedOrderBy !== [] ? $allowedOrderBy : $defaultOrderByColumns;
        $baseModel = $model instanceof Model
            ? $model
            : (method_exists($model, 'getModel') ? $model->getModel() : null);

        $fallbackOrderBy = $baseModel instanceof Model ? $baseModel->qualifyColumn('id') : 'id';

        $safeOrderBy = in_array($orderBy, $validOrderByColumns, true)
            ? $orderBy
            : $fallbackOrderBy;

        // Qualify unqualified columns on joined queries so sorting never triggers "ambiguous column name".
        $hasJoins = ! ($model instanceof Model)
            && method_exists($model, 'getQuery')
            && ! empty($model->getQuery()->joins);
        if ($hasJoins && $baseModel instanceof Model && ! str_contains($safeOrderBy, '.')) {
            $safeOrderBy = $baseModel->qualifyColumn($safeOrderBy);
        }

        $safeOrder = strtolower($order) === 'asc' ? 'asc' : 'desc';
        $safePaginate = max(1, min($paginateInt, 100));
        $safePaginateFunction = in_array($paginateFunction, ['fastPaginate', 'paginate', 'simplePaginate'], true)
            ? $paginateFunction
            : 'fastPaginate';

        $model = $model->orderBy($safeOrderBy, $safeOrder);

        return $model->{$safePaginateFunction}($safePaginate);
    }
}
