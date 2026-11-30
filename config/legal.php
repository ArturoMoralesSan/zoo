<?php

/*
|--------------------------------------------------------------------------
| Versiones de los textos legales
|--------------------------------------------------------------------------
|
| La app no sabe qué versión de los textos leyó el usuario, así que el
| servidor guarda en cada registro la versión vigente. La versión es la
| fecha de publicación (AAAA-MM-DD): al publicar un cambio importante,
| súbela aquí y compárala con users.privacy_version / terms_version para
| saber quién debe volver a aceptar.
|
*/

return [
    'privacy_version' => env('LEGAL_PRIVACY_VERSION', '2026-11-29'),
    'terms_version' => env('LEGAL_TERMS_VERSION', '2026-11-29'),

    'privacy_url' => 'https://landing.zooappdurango.digital/privacidad.html',
    'terms_url' => 'https://landing.zooappdurango.digital/terminos.html',

    // Correo para ejercer derechos ARCO y pedir la baja sin la app (aviso, sección 6).
    'contact_email' => 'facturaszoodgo@gmail.com',
];
