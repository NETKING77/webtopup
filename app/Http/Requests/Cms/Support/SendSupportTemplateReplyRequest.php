<?php

namespace App\Http\Requests\Cms\Support;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendSupportTemplateReplyRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['first', 'last'])],
            'close_after' => ['sometimes', 'boolean'],
        ];
    }
}
