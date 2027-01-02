<?php

namespace App\Modules\WebControl\Models;

use Illuminate\Database\Eloquent\Model;

/** Einstellung als Schlüssel-Wert-Paar (z. B. maintenance.active). Werte sind Text; Schalter stehen als "1" oder "0". */
class WebSetting extends Model
{
    protected $table = 'web_settings';

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];
}
