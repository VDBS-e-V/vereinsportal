@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag,</p>
    <p style="margin:0 0 16px;">Sie sind jetzt als Teamende:r im VDBS-Portal eingetragen. Vor Ihrem ersten Einsatz bitten wir Sie um ein paar Schritte zur Einarbeitung: Erklärungen lesen und bestätigen, außerdem Termine für die Nachweise mit der Koordination.</p>
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 20px;"><tr><td style="background:#087749;padding:12px 22px;"><a href="{{ $url }}" style="font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;">Zu Ihrer Einarbeitung im Portal</a></td></tr></table>
@endsection
