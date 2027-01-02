@extends('errors.layout')

@section('documentTitle', 'Wartung')

@section('content')
    <x-vdbs.feedback.error-page
        code="503"
        title="Wartung"
        :description="$description"
        support="Bitte versuch es später noch einmal. Bei dringenden Anliegen wenden dich an die Geschäftsstelle."
        variant="info"
        primary-label="Zur Anmeldung"
        :primary-url="route('login')"
    />
@endsection
