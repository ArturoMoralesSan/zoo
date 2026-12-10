Restablece tu contraseña

Hola{{ $name ? ' '.$name : '' }}, recibimos una solicitud para cambiar la contraseña de tu cuenta.

Tu código es: {{ $code }}

Caduca en {{ $minutes }} minutos y solo se puede usar una vez.
@if ($url)
Escríbelo aquí: {{ $url }}
@endif

Si no pediste este cambio, ignora este correo: tu contraseña sigue igual.
Nunca compartas este código; el personal del zoológico jamás te lo pedirá.

{{ config('app.name') }}
