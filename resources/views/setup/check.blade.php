@extends('setup.layout')
@section('title', 'Voraussetzungen')
@section('step', 'check')
@section('content')
    <x-vdbs.data.table :columns="[['key' => 'label', 'label' => 'Kriterium'], ['key' => 'status', 'label' => 'Status'], ['key' => 'detail', 'label' => 'Hinweis']]" caption="Voraussetzungen des Servers" style="margin-bottom:var(--space-5)">
        @foreach ($rows as $row)
            <tr>
                <th scope="row">{{ $row['label'] }}</th>
                <td><x-vdbs.data.badge :tone="['ok' => 'success', 'warning' => 'warning', 'error' => 'error'][$row['status']]">{{ ['ok' => 'in Ordnung', 'warning' => 'Hinweis', 'error' => 'Problem'][$row['status']] }}</x-vdbs.data.badge></td>
                <td>{{ $row['detail'] }}</td>
            </tr>
        @endforeach
    </x-vdbs.data.table>

    <form method="post" action="{{ route('setup.handle') }}">
        <input type="hidden" name="token" value="{{ $token }}">
        @if ($blocked)
            <x-vdbs.feedback.alert variant="error" style="margin-bottom:var(--space-4)">Bitte beheben Sie die Probleme und laden Sie die Seite mit „Erneut prüfen“.</x-vdbs.feedback.alert>
            <input type="hidden" name="step" value="check">
            <x-vdbs.actions.button type="submit">Erneut prüfen</x-vdbs.actions.button>
        @else
            <input type="hidden" name="step" value="key">
            <x-vdbs.actions.button type="submit">Weiter zum Schlüssel</x-vdbs.actions.button>
        @endif
    </form>
@endsection
