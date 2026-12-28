<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Einrichtung') – VDBS Vereinsportal</title>
    {{--
        Eigenständiges Mini-Layout statt <x-layouts.app>: Die Einrichtung läuft ohne Sitzung, ohne Cookies und ohne
        gesicherten Datenbankzugriff (die Route trägt bewusst nicht die Middleware-Gruppe "web", siehe routes.php), damit
        sie auch funktioniert, bevor APP_KEY gesetzt ist und bevor die Datenbank angelegt wurde. <x-layouts.app> würde hier
        scheitern (Kopfbereich/Fußbereich fragen den angemeldeten Nutzer ab, <x-vdbs.forms.form> erzwingt @@csrf, das ohne
        Sitzung eine Ausnahme wirft). Die kompilierten VDBS-Design-Tokens (Farben, Schrift, Abstände) sind aber nur
        statische CSS-Dateien und lassen sich gefahrlos laden; ebenso die reinen Blade-Komponenten unten, die ohne
        Datenbank und ohne Sitzung auskommen (page-header, container, stepper, alert, data-table, badge, button, forms.input).
    --}}
    @vite(['resources/css/app.css'])
</head>
<body>
<x-vdbs.layout.container width="narrow" style="padding-block:var(--space-8)">
    <x-vdbs.layout.page-header title="Einrichtung des VDBS Vereinsportals" :lead="trim($__env->yieldContent('title', ''))" />

    @hasSection('step')
        @php
            $stepKeys = ['check' => 'Voraussetzungen', 'key' => 'Schlüssel', 'database' => 'Datenbank', 'admin' => 'Erste Administration', 'finish' => 'Abschluss'];
            $currentStep = trim($__env->yieldContent('step'));
            $currentIndex = array_search($currentStep, array_keys($stepKeys), true);
        @endphp
        <x-vdbs.navigation.stepper :steps="array_values($stepKeys)" :current="$currentIndex === false ? 1 : $currentIndex + 1" style="margin-bottom:var(--space-6)" />
    @endif

    @yield('content')
</x-vdbs.layout.container>
</body>
</html>
