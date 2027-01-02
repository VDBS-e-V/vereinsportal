<?php

namespace App\Modules\WebControl\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

/** Gemeinsame Prüfung für externe Anbindungen und Footer. Adressen: http(s)-Adressen oder Pfade innerhalb des Portals (/kontakt, #anker). */
abstract class LinkRequest extends FormRequest
{
    /** @return array<string, mixed> */
    protected function linkRules(): array
    {
        return [
            'label' => ['required', 'string', 'max:120'],
            'url' => ['required', 'string', 'max:500', $this->safeUrl()],
            'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'active' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    protected function linkMessages(): array
    {
        return [
            'label.required' => 'Bitte gib eine Bezeichnung ein.',
            'label.max' => 'Die Bezeichnung darf höchstens 120 Zeichen lang sein.',
            'url.required' => 'Bitte gib eine Adresse ein.',
            'url.max' => 'Die Adresse darf höchstens 500 Zeichen lang sein.',
            'position.integer' => 'Die Reihenfolge muss eine Zahl sein.',
            'position.min' => 'Die Reihenfolge darf nicht negativ sein.',
            'position.max' => 'Die Reihenfolge darf höchstens 9999 sein.',
        ];
    }

    /** Nur http(s)-Adressen oder Pfade wie /kontakt bzw. #anker; andere Schemata wie javascript: werden abgewiesen. */
    private function safeUrl(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $value = trim((string) $value);

            $isPath = str_starts_with($value, '/') && ! str_starts_with($value, '//');
            $isAnchor = str_starts_with($value, '#');
            $isHttp = preg_match('~^https?://[^\s/?#]+\S*$~iu', $value) === 1;

            if (! $isPath && ! $isAnchor && ! $isHttp) {
                $fail('Bitte eine Adresse mit http:// oder https:// eingeben oder einen Pfad wie /kontakt.');
            }
        };
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return [
            ...$this->safe()->only(array_keys($this->rules())),
            'position' => (int) ($this->validated('position') ?? 0),
            'active' => $this->boolean('active'),
        ];
    }
}
