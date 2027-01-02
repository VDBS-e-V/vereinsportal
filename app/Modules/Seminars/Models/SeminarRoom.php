<?php

namespace App\Modules\Seminars\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Modul: Seminars. Eine Räumlichkeit außerhalb von Schulen, die Seminarterminen zugeordnet werden kann. */
class SeminarRoom extends Model
{
    protected $fillable = [
        'name', 'street', 'postal_code', 'city', 'contact_name', 'contact_email', 'contact_phone',
        'website', 'description', 'features', 'equipment', 'capacity', 'active',
    ];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'capacity' => 'integer'];
    }

    /** @return HasMany<SeminarSession, $this> */
    public function sessions(): HasMany
    {
        return $this->hasMany(SeminarSession::class, 'room_id');
    }

    /** Suche über Name, Straße und Ort (Teiltreffer, ohne Groß- und Kleinschreibung). */
    public function scopeMatching(Builder $query, string $search): Builder
    {
        $like = '%'.addcslashes($search, '%_\\').'%';

        return $query->where(fn (Builder $inner) => $inner
            ->where('seminar_rooms.name', 'like', $like)
            ->orWhere('seminar_rooms.street', 'like', $like)
            ->orWhere('seminar_rooms.city', 'like', $like));
    }

    /** Bezeichnung für Auswahl und Anzeige, z. B. „Aula Süd · Berlin“. */
    public function label(): string
    {
        return $this->city ? $this->name.' · '.$this->city : $this->name;
    }
}
