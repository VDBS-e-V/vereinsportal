<?php

namespace App\Modules\Qualifications;

use Illuminate\Support\ServiceProvider;

/**
 * Modul: Qualifications (VP-01 laut docs/VEREINSPORTAL_REQUIREMENTS.md,
 * MethodenMatrix). Zentrale Qualifikationsliste der Teamenden, Zuweisung
 * und Entzug. Berechtigungen team.view/team.manage (Modul AccessGovernance,
 * wie bei der Einarbeitung der Teamenden) - keine eigenen Capabilities.
 */
class QualificationsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/Http/routes.php');
    }
}
