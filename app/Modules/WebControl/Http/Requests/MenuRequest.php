<?php

namespace App\Modules\WebControl\Http\Requests;

use App\Modules\WebControl\Models\MenuItem;
use App\Modules\WebControl\Services\WebMenu;
use App\Support\PortalAreas;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Speichern eines Menüs (Headers). Der Editor sendet alle Zeilen eines Bereichs in Anzeigereihenfolge als JSON im Feld "items";
 * fehlt das Feld, wird nichts geändert (kein versehentliches Leeren). Ziele müssen aus dem Katalog stammen; Adressen folgen
 * derselben Regel wie bei den Footer (http(s):// oder Pfad wie /kontakt bzw. #anker).
 */
class MenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        abort_unless($this->menuKey() === WebMenu::FOOTER || PortalAreas::tryFrom($this->menuKey()) !== null, 404);

        return true;
    }

    /** Schlüssel des Menüs: ein Menübereich (Kopfbereich) oder der Fußbereich (Route ohne Bereich). */
    public function menuKey(): string
    {
        return (string) $this->route('area', WebMenu::FOOTER);
    }

    protected function prepareForValidation(): void
    {
        $items = $this->input('items');

        if (is_string($items)) {
            $decoded = json_decode($items, true);
            $this->merge(['items' => is_array($decoded) ? $decoded : null]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'max:300'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.depth' => ['required', 'integer', 'in:0,1'],
            'items.*.label' => ['required', 'string', 'max:120'],
            'items.*.target' => ['required', 'string', 'max:200', $this->targetRule()],
            'items.*.url' => ['nullable', 'string', 'max:500', $this->urlRule()],
            'items.*.active' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'items.required' => 'Die Menüdaten fehlen. Bitte speichere mit eingeschaltetem JavaScript.',
            'items.max' => 'Ein Menü darf höchstens 300 Einträge haben.',
            'items.*.label.required' => 'Bitte gib in jedem Eintrag eine Bezeichnung ein.',
            'items.*.label.max' => 'Die Bezeichnung darf höchstens 120 Zeichen lang sein.',
            'items.*.target.required' => 'Bitte wählen Sie für jeden Eintrag ein Ziel.',
        ];
    }

    /** @return array<int, Closure> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $items = $this->input('items');

            if (! is_array($items)) {
                return;
            }

            $known = MenuItem::query()->where('area', $this->menuKey())->pluck('id')->map(fn ($id): int => (int) $id)->all();
            $seen = [];

            $hasTop = false;

            foreach ($items as $index => $item) {
                if (! is_array($item)) {
                    continue;
                }

                // Eine Zeile mit Tiefe 1 ohne Eintrag darüber wird oberste Ebene (siehe WebMenu::replace).
                $isTop = ($item['depth'] ?? null) === 0 || ! $hasTop;
                $hasTop = $hasTop || $isTop;

                // Im Fußbereich sind die obersten Einträge Spalten-Überschriften (Sammelpunkte); Links kommen darunter.
                if ($this->menuKey() === WebMenu::FOOTER && $isTop && ($item['target'] ?? null) !== WebMenu::GROUP) {
                    $validator->errors()->add("items.{$index}.target", 'Im Fußbereich ist jede oberste Zeile eine Spalte (Überschrift). Links kommen darunter.');
                }

                if (! is_array($item) || ($item['id'] ?? null) === null) {
                    continue;
                }

                $id = (int) $item['id'];

                if (! in_array($id, $known, true)) {
                    $validator->errors()->add("items.{$index}.id", 'Dieser Eintrag gehört nicht zu diesem Bereich. Bitte lade die Seite neu.');
                } elseif (in_array($id, $seen, true)) {
                    $validator->errors()->add("items.{$index}.id", 'Ein Eintrag kommt doppelt vor. Bitte lade die Seite neu.');
                }

                $seen[] = $id;
            }
        }];
    }

    /** Ziel: Sammelpunkt, externe Adresse oder eine Seite des Katalogs (siehe WebMenu::targets). */
    private function targetRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $value = (string) $value;

            if (in_array($value, [WebMenu::GROUP, WebMenu::EXTERNAL], true) || array_key_exists($value, WebMenu::targets())) {
                return;
            }

            $fail('Dieses Ziel steht nicht zur Auswahl. Bitte wählen Sie eine Seite aus der Liste.');
        };
    }

    /** Adresse ist nur bei externem Ziel Pflicht und muss dann http(s) oder ein Pfad sein. */
    private function urlRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $target = $this->input(preg_replace('/\.url$/', '.target', $attribute));

            if ($target !== WebMenu::EXTERNAL) {
                return;
            }

            $value = trim((string) $value);

            if ($value === '') {
                $fail('Bitte eine Adresse eingeben.');

                return;
            }

            $isPath = str_starts_with($value, '/') && ! str_starts_with($value, '//');
            $isAnchor = str_starts_with($value, '#');
            $isHttp = preg_match('~^https?://[^\s/?#]+\S*$~iu', $value) === 1;

            if (! $isPath && ! $isAnchor && ! $isHttp) {
                $fail('Bitte eine Adresse mit http:// oder https:// eingeben oder einen Pfad wie /kontakt.');
            }
        };
    }

    /**
     * Zeilen für WebMenu::replace: Bezeichnungen getrimmt, Adressen nur bei externem Ziel.
     *
     * @return list<array{id: ?int, depth: int, label: string, target: string, url: ?string, active: bool}>
     */
    public function rows(): array
    {
        return array_values(array_map(fn (array $item): array => [
            'id' => isset($item['id']) ? (int) $item['id'] : null,
            'depth' => (int) $item['depth'],
            'label' => trim((string) $item['label']),
            'target' => (string) $item['target'],
            'url' => ($item['target'] === WebMenu::EXTERNAL) ? trim((string) ($item['url'] ?? '')) : null,
            'active' => (bool) ($item['active'] ?? false),
        ], $this->validated('items')));
    }
}
