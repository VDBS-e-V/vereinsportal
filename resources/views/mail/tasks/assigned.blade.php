@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag,</p>
    <p style="margin:0 0 16px;">{{ $by }} hat Ihnen im VDBS-Portal {{ $tasks->count() === 1 ? 'eine Aufgabe' : $tasks->count().' Aufgaben' }} zugewiesen:</p>
    <ul>
        @foreach ($tasks as $task)
            <li><a href="{{ route('tasks.show', $task) }}" style="color:#087749;text-decoration:underline;">{{ $task->title }}</a> (Projekt „{{ $task->project->name }}“{{ $task->due_on ? ', fällig am '.$task->due_on->format('d.m.Y') : '' }})</li>
        @endforeach
    </ul>
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 20px;"><tr><td style="background:#087749;padding:12px 22px;"><a href="{{ $url }}" style="font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;">Meine Aufgaben ansehen</a></td></tr></table>
    <p style="font-size: 13px; color: #475569;">Sie erhalten diese Nachricht, weil Sie sie in Ihrem Konto unter „Benachrichtigungen“ eingeschaltet haben. Dort können Sie sie jederzeit wieder ausschalten.</p>
@endsection
