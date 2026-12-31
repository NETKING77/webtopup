<?php

namespace App\Http\Requests\Cms\Support;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PurgeSupportHistoryRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'scope' => ['required', Rule::in(['closed', 'ai', 'older_than', 'all'])],
            'older_than_days' => ['required_if:scope,older_than', 'nullable', 'integer', 'min:1', 'max:3650'],
            'include_active' => ['sometimes', 'boolean'],
        ];
    }
}
