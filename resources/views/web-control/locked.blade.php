@extends('errors.layout')

@section('documentTitle', $title)

@section('content')
    <x-vdbs.feedback.error-page
        code="403"
        :title="$title"
        :description="$description"
        support="Wenn du diesen Bereich dringend benötigen, wenden dich an die Geschäftsstelle."
        variant="warning"
        primary-label="Zur Startseite"
        :primary-url="url('/')"
    />
@endsection
