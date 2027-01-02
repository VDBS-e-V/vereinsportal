{{-- Unterseite „Unterlagen“: Dokumente, Verträge und Schreiben, je nach Berechtigung. --}}
@can('seminars.documents')
    @include('seminars._documents')
@endcan

@can('contracts.manage')
    @include('contracts._section')
@endcan

@can('letters.use')
    @include('letters._section')
@endcan
