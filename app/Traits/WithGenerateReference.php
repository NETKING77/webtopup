<?php

namespace App\Traits;

use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait WithGenerateReference
{
    public function generateReference(Model|Builder $model, string $prefix = '', string $suffix = '', $field = 'ref_number'): array
    {
        $latest = $model->newQuery()->orderBy($field, 'desc')->lockForUpdate()->first();
        $nextNumber = ($latest ? (int) $latest->{$field} : 0) + 1;
        $entropy = strtoupper(bin2hex(random_bytes(4)));

        $reference = $prefix.str_pad((string) $nextNumber, 5, '0', STR_PAD_LEFT).'-'.$entropy.$suffix;

        return [
            'code' => $reference,
            'number' => $nextNumber,
        ];
    }
}
