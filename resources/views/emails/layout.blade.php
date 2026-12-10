{{--
    Plantilla base de los correos. Pensada para clientes de correo: tablas, estilos en línea,
    600 px de ancho que se encogen en el móvil (@media abajo) y sin depender de CSS moderno.

    Las imágenes van incrustadas (cid) cuando hay $message, así se ven aunque el servidor no
    sea público; al renderizar fuera de un envío (vista previa, tests) se usa la URL normal.
    La franja usa public/images/email-header.jpg, un recorte ligero de login-background.png
    (el original pesa 1.5 MB). Si el cliente no muestra fondos (Outlook de escritorio), queda
    el verde #013e2f con el logo, que es el mismo tono del fondo.

    Secciones: preheader (texto de vista previa en la bandeja) y content.
--}}
@php
    $embed = fn (string $file) => isset($message)
        ? $message->embed(public_path('images/'.$file))
        : asset('images/'.$file);
    $headerImage = $embed('email-header.jpg');
    $logo = $embed('zooapp-logo.png');
    $appName = config('app.name');
@endphp
<!DOCTYPE html>
<html lang="es" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>@yield('title', $appName)</title>
    <style>
        body { margin: 0; padding: 0; width: 100% !important; -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table { border-collapse: collapse; mso-table-lspace: 0; mso-table-rspace: 0; }
        img { border: 0; line-height: 100%; outline: none; text-decoration: none; -ms-interpolation-mode: bicubic; }
        a { color: #187744; }

        @media only screen and (max-width: 620px) {
            .email-container { width: 100% !important; }
            .email-outer { padding: 0 !important; }
            .email-card { border-radius: 0 !important; }
            .email-header { height: 150px !important; }
            .email-logo { width: 120px !important; height: auto !important; }
            .email-body { padding: 28px 22px !important; }
            .email-title { font-size: 21px !important; }
            .email-code { font-size: 30px !important; letter-spacing: 6px !important; padding: 16px 10px !important; }
            .email-footer { padding: 20px 22px !important; }
        }
    </style>
    <!--[if mso]>
    <style>
        body, table, td, p, a { font-family: Arial, Helvetica, sans-serif !important; }
    </style>
    <![endif]-->
</head>
<body style="margin: 0; padding: 0; background-color: #F2F7F4;">
    {{-- Texto de vista previa en la bandeja; el relleno evita que se cuele el cuerpo. --}}
    <div style="display: none; max-height: 0; overflow: hidden; mso-hide: all; font-size: 1px; line-height: 1px; color: #F2F7F4; opacity: 0;">
        @yield('preheader')
        &#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #F2F7F4;">
        <tr>
            <td class="email-outer" align="center" style="padding: 32px 12px;">
                <!--[if mso]><table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" align="center"><tr><td><![endif]-->
                <table role="presentation" class="email-container" width="600" cellpadding="0" cellspacing="0" border="0" style="width: 600px; max-width: 600px;">
                    <tr>
                        <td class="email-card" style="background-color: #ffffff; border: 1px solid #c8dccf; border-radius: 14px; overflow: hidden;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                {{-- Franja con el fondo del login y el logo. --}}
                                <tr>
                                    <td class="email-header" align="center" valign="middle" height="190"
                                        background="{{ $headerImage }}" bgcolor="#013e2f"
                                        style="height: 190px; background-color: #013e2f; background-image: url('{{ $headerImage }}'); background-size: cover; background-position: center top; background-repeat: no-repeat; border-radius: 14px 14px 0 0;">
                                        <!--[if gte mso 9]>
                                        <v:rect xmlns:v="urn:schemas-microsoft-com:vml" fill="true" stroke="false" style="width:600px;height:190px;">
                                            <v:fill type="frame" src="{{ $headerImage }}" color="#013e2f" />
                                            <v:textbox inset="0,0,0,0">
                                        <![endif]-->
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td align="center" valign="middle" style="padding: 24px;">
                                                    <img class="email-logo" src="{{ $logo }}" width="150" height="103" alt="{{ $appName }}" style="display: block; width: 150px; height: 103px; margin: 0 auto;">
                                                </td>
                                            </tr>
                                        </table>
                                        <!--[if gte mso 9]>
                                            </v:textbox>
                                        </v:rect>
                                        <![endif]-->
                                    </td>
                                </tr>

                                <tr>
                                    <td class="email-body" style="padding: 36px 40px; font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size: 15px; line-height: 1.6; color: #244334;">
                                        @yield('content')
                                    </td>
                                </tr>

                                <tr>
                                    <td class="email-footer" style="padding: 22px 40px; background-color: #F2F7F4; border-top: 1px solid #c8dccf; font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size: 12px; line-height: 1.5; color: #718477; text-align: center;">
                                        @hasSection('footer')
                                            @yield('footer')
                                        @else
                                            Este es un correo automático de {{ $appName }}; no respondas a este mensaje.
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
                <!--[if mso]></td></tr></table><![endif]-->
            </td>
        </tr>
    </table>
</body>
</html>
