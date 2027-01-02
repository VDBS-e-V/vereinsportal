{{-- Unterseite „Auswertung“: Formular-Summen und Feedbacklinks, je nach Berechtigung. --}}
@can('forms.view')
    @include('forms._seminar_sums')
@endcan

@can('feedback.manage')
    @include('seminars._feedback')
@endcan
