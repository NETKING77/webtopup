<?php

namespace App\Http\Requests\Cms\Support;

use App\Enums\SupportConversationStatusEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSupportConversationStatusRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                Rule::in([
                    SupportConversationStatusEnum::CS_ACTIVE->value,
                    SupportConversationStatusEnum::AI->value,
                    SupportConversationStatusEnum::CLOSED->value,
                ]),
            ],
        ];
    }
}
