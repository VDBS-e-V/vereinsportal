<?php

namespace App\Modules\WebControl\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Ein Menüeintrag im Kopfbereich (Zeile 2) eines Bereichs. Genau eins gilt: Seite (route), externe Adresse (url) oder
 * Sammelpunkt (weder route noch url). parent_id null = oberste Ebene.
 *
 * @property int $id
 * @property string $area
 * @property int|null $parent_id
 * @property int $position
 * @property string $label
 * @property string|null $route
 * @property string|null $fragment
 * @property string|null $url
 * @property string|null $hidden_if
 * @property bool $active
 */
class MenuItem extends Model
{
    protected $table = 'web_menu_items';

    protected $fillable = ['area', 'parent_id', 'position', 'label', 'route', 'fragment', 'url', 'hidden_if', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'position' => 'integer'];
    }

    /** @param  Builder<MenuItem>  $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('id');
    }

    public function isGroup(): bool
    {
        return $this->route === null && $this->url === null;
    }

    /** @return BelongsTo<MenuItem, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<MenuItem, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }
}
