<?php

namespace App\Http\Requests\Cms\Support;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSupportReplyTemplatesRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_reply' => ['required', 'string', 'max:2000'],
            'last_reply' => ['required', 'string', 'max:2000'],
            'auto_send_first_reply' => ['sometimes', 'boolean'],
            'auto_send_last_reply' => ['sometimes', 'boolean'],
        ];
    }
}
