<x-layouts.app title="Bitte bestätigen Sie deine Adresse" width="narrow">
    <x-vdbs.layout.page-header title="Bitte bestätigen Sie deine Adresse" :breadcrumb="[['label' => 'Start', 'href' => route('home')], ['label' => 'Bewerbung']]" />

    <x-vdbs.feedback.alert variant="info" title="Wir haben dir eine E-Mail gesendet">
        Öffnen Sie die Nachricht und klicke auf „Bewerbung bestätigen“. Erst dann zählt deine Bewerbung. Der Link gilt 24 Stunden. Finde keine Mail, schauen Sie im Spam-Ordner nach oder sende das Formular noch einmal ab.
    </x-vdbs.feedback.alert>
</x-layouts.app>
