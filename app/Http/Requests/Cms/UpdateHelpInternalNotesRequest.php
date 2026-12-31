<?php

namespace App\Http\Requests\Cms;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateHelpInternalNotesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('superadmin') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'pic_name' => ['nullable', 'string', 'max:120'],
            'pic_role' => ['nullable', 'string', 'max:120'],
            'pic_phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\-\s()]*$/'],
            'pic_email' => ['nullable', 'email', 'max:150'],
            'operational_hours' => ['nullable', 'string', 'max:150'],
            'team_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * Get custom validation error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pic_phone.regex' => 'Nomor telepon/WhatsApp hanya boleh berisi angka, spasi, +, -, atau tanda kurung.',
            'pic_email.email' => 'Format alamat email PIC tidak valid.',
            'team_notes.max' => 'Catatan SOP tim maksimal 5.000 karakter.',
        ];
    }
}
