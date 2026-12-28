@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag,</p>
    <p style="margin:0 0 16px;">Ihre Einarbeitung als Teamende:r im VDBS-Portal ist noch nicht abgeschlossen: {{ $open }} von {{ $total }} Schritten sind offen. Bevor Sie Seminare übernehmen können, brauchen wir diese Schritte.</p>
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 20px;"><tr><td style="background:#087749;padding:12px 22px;"><a href="{{ $url }}" style="font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;">Zu Ihrer Einarbeitung im Portal</a></td></tr></table>
    <p style="margin:0 0 16px;">Wenn Sie Fragen haben, antworten Sie einfach der Koordination oder nutzen Sie das Kontaktformular im Portal.</p>
@endsection
