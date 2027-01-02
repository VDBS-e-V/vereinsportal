<?php

namespace App\Modules\WebControl\Http\Requests;

use App\Modules\WebControl\Models\WebLock;
use App\Modules\WebControl\Support\LockCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AreaLockRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $kind = (string) $this->input('kind');

        $keys = match ($kind) {
            WebLock::KIND_AREA => array_keys(LockCatalog::areas()),
            WebLock::KIND_PAGE => array_keys(LockCatalog::pages()),
            default => [],
        };

        return [
            'kind' => ['required', Rule::in([WebLock::KIND_AREA, WebLock::KIND_PAGE])],
            'key' => ['required', 'string', Rule::in($keys)],
            'locked' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'key.in' => 'Dieser Eintrag kann nicht gesperrt werden.',
            'kind.in' => 'Unbekannte Art der Sperre.',
        ];
    }
}
