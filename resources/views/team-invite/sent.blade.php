<x-layouts.app title="Bitte bestätigen Sie Ihre Adresse" width="narrow">
    <x-vdbs.layout.page-header title="Bitte bestätigen Sie Ihre Adresse" :breadcrumb="[['label' => 'Start', 'href' => route('home')], ['label' => 'Bewerbung']]" />

    <x-vdbs.feedback.alert variant="info" title="Wir haben Ihnen eine E-Mail gesendet">
        Öffnen Sie die Nachricht und klicken Sie auf „Bewerbung bestätigen“. Erst dann zählt Ihre Bewerbung. Der Link gilt 24 Stunden. Finden Sie keine Mail, schauen Sie im Spam-Ordner nach oder senden Sie das Formular noch einmal ab.
    </x-vdbs.feedback.alert>
</x-layouts.app>
