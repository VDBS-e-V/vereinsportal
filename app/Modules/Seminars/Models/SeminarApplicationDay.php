<?php

namespace App\Modules\Seminars\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Verfügbarkeit einer Bewerbung an einem einzelnen Termin des Seminars. */
class SeminarApplicationDay extends Model
{
    protected $fillable = ['seminar_application_id', 'seminar_session_id', 'available'];

    protected function casts(): array
    {
        return ['available' => 'boolean'];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(SeminarApplication::class, 'seminar_application_id');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(SeminarSession::class, 'seminar_session_id');
    }
}
