<?php

namespace App\Modules\WebControl\Http\Requests;

use App\Modules\WebControl\Support\LockCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LoginLockRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', Rule::in(array_keys(LockCatalog::roles()))],
        ];
    }

    /** @return list<string> */
    public function lockedRoles(): array
    {
        return array_values(array_unique((array) $this->validated('roles', [])));
    }
}
