@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag,</p>
    <p style="margin:0 0 16px;">für Ihr Konto im VDBS-Portal wurde beantragt, die E-Mail-Adresse auf {{ $newEmail }} zu ändern. Die Änderung gilt erst, wenn sie über die neue Adresse bestätigt wird.</p>
    <p style="margin:0 0 16px;">Waren Sie das nicht? Ändern Sie dann umgehend Ihr Passwort im Portal unter Konto &rsaquo; Passwort.</p>
@endsection
