<?php

namespace App\Modules\WebControl;

use App\Modules\WebControl\Services\WebLocks;
use Illuminate\Support\ServiceProvider;

class WebControlServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Sperren werden pro Anfrage einmal geladen; EnforceWebLocks setzt den Zwischenspeicher zu Beginn zurück.
        $this->app->scoped(WebLocks::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/Http/routes.php');
    }
}
