<?php

namespace App\Modules\WebControl\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MaintenanceRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'active' => ['nullable', 'boolean'],
            'message' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['message.max' => 'Der Hinweis darf höchstens 500 Zeichen lang sein.'];
    }
}
