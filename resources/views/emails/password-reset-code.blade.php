@extends('emails.layout')

@section('title', 'Código para restablecer tu contraseña')

@section('preheader', "Tu código es {$code}. Caduca en {$minutes} minutos.")

@section('content')
    <h1 class="email-title" style="margin: 0 0 14px; font-size: 24px; line-height: 1.3; font-weight: 700; color: #187744;">
        Restablece tu contraseña
    </h1>

    <p style="margin: 0 0 22px;">
        Hola{{ $name ? ' '.$name : '' }}, recibimos una solicitud para cambiar la contraseña de tu cuenta.
        Escribe este código en la página para restablecerla:
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td align="center" style="padding: 0 0 22px;">
                <div class="email-code" style="display: inline-block; padding: 18px 26px; background-color: #F2F7F4; border: 1px dashed #187744; border-radius: 12px; font-family: 'Courier New', Courier, monospace; font-size: 36px; line-height: 1; font-weight: 700; letter-spacing: 10px; color: #187744;">{{ $code }}</div>
            </td>
        </tr>
    </table>

    <p style="margin: 0 0 22px; text-align: center; font-size: 13px; color: #718477;">
        Caduca en {{ $minutes }} minutos y solo se puede usar una vez.
    </p>

    @if ($url)
        <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center" style="margin: 0 auto 24px;">
            <tr>
                <td align="center" bgcolor="#187744" style="border-radius: 10px; background-color: #187744;">
                    <a href="{{ $url }}" target="_blank" style="display: inline-block; padding: 13px 26px; font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size: 15px; font-weight: 600; color: #ffffff; text-decoration: none; border-radius: 10px;">
                        Escribir el código
                    </a>
                </td>
            </tr>
        </table>
    @endif

    <p style="margin: 0; font-size: 13px; color: #718477;">
        Si no pediste este cambio, ignora este correo: tu contraseña sigue igual.
        Nunca compartas este código; el personal del zoológico jamás te lo pedirá.
    </p>
@endsection
