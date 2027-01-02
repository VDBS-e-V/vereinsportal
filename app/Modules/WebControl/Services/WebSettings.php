<?php

namespace App\Modules\WebControl\Services;

use App\Modules\WebControl\Models\WebSetting;

/** Einstellungen aus der Tabelle web_settings. Schalter sind "1" (an) oder "0" (aus); fehlt der Eintrag, gilt der Standard. */
final class WebSettings
{
    public const MAINTENANCE_ACTIVE = 'maintenance.active';

    public const MAINTENANCE_MESSAGE = 'maintenance.message';

    public const DEFAULT_MAINTENANCE_MESSAGE = 'Das Portal wird gerade gewartet und ist in Kürze wieder erreichbar.';

    public function get(string $key, ?string $default = null): ?string
    {
        $value = WebSetting::query()->whereKey($key)->value('value');

        return $value ?? $default;
    }

    public function put(string $key, ?string $value): void
    {
        WebSetting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public function maintenanceActive(): bool
    {
        return $this->get(self::MAINTENANCE_ACTIVE, '0') === '1';
    }

    public function maintenanceMessage(): string
    {
        $message = trim((string) $this->get(self::MAINTENANCE_MESSAGE, ''));

        return $message !== '' ? $message : self::DEFAULT_MAINTENANCE_MESSAGE;
    }
}
