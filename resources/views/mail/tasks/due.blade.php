@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag,</p>
    @if ($overdue->isNotEmpty())
        <p style="margin:0 0 16px;"><strong>Überfällig:</strong></p>
        <ul>@foreach ($overdue as $task)<li><a href="{{ route('tasks.show', $task) }}" style="color:#087749;text-decoration:underline;">{{ $task->title }}</a> (Projekt „{{ $task->project->name }}“, fällig war der {{ $task->due_on->format('d.m.Y') }})</li>@endforeach</ul>
    @endif
    @if ($soon->isNotEmpty())
        <p style="margin:0 0 16px;"><strong>Bald fällig:</strong></p>
        <ul>@foreach ($soon as $task)<li><a href="{{ route('tasks.show', $task) }}" style="color:#087749;text-decoration:underline;">{{ $task->title }}</a> (Projekt „{{ $task->project->name }}“, fällig am {{ $task->due_on->format('d.m.Y') }})</li>@endforeach</ul>
    @endif
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 20px;"><tr><td style="background:#087749;padding:12px 22px;"><a href="{{ $url }}" style="font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;">Meine Aufgaben ansehen</a></td></tr></table>
    <p style="font-size: 13px; color: #475569;">du erhÃ¤ltst diese Erinnerung, weil du sie in deinem Konto unter „Benachrichtigungen“ eingeschaltet haben, und zwar einmal je Aufgabe. Dort können Sie sie jederzeit wieder ausschalten.</p>
@endsection
