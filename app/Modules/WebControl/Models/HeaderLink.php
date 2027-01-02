<?php

namespace App\Modules\WebControl\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Externe Anbindung (z. B. Nextcloud, Moodle) in Zeile 1 des Kopfbereichs, nach den Bereichen. Verwaltet unter „Bereiche“. Nur aktive erscheinen. */
class HeaderLink extends Model
{
    protected $table = 'web_header_links';

    protected $fillable = ['label', 'url', 'position', 'active'];

    protected function casts(): array
    {
        return ['position' => 'integer', 'active' => 'boolean'];
    }

    /** @param Builder<HeaderLink> $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('id');
    }
}
