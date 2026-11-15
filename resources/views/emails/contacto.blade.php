{{-- Mensaje del formulario de contacto (ContactoMail). Va al centro, siempre en español. --}}
@extends('emails.layout')

@section('contenido')
    <h1 style="font-size:22px;color:#123437;margin:0 0 12px">Nuevo mensaje desde la web</h1>
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 16px;font-size:15px">
        <tr><td style="padding:3px 14px 3px 0;color:#586b6c">Nombre</td><td style="padding:3px 0"><strong>{{ $datos['nombre'] }}</strong></td></tr>
        <tr><td style="padding:3px 14px 3px 0;color:#586b6c">Email</td><td style="padding:3px 0"><a href="mailto:{{ $datos['email'] }}" style="color:#2F7A81">{{ $datos['email'] }}</a></td></tr>
        @if(! empty($datos['telefono']))
        <tr><td style="padding:3px 14px 3px 0;color:#586b6c">Teléfono</td><td style="padding:3px 0">{{ $datos['telefono'] }}</td></tr>
        @endif
    </table>
    <div style="background:#f3f7f6;border-radius:10px;padding:14px 16px;white-space:pre-line;line-height:1.6">{{ $datos['mensaje'] }}</div>
    <p style="margin:16px 0 0;color:#586b6c;font-size:13px">Para contestar, responde a este correo: irá directamente a {{ $datos['email'] }}.</p>
@endsection
