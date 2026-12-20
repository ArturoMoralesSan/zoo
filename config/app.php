<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'Laravel'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The timezone
    | is set to "UTC" by default as it is suitable for most use cases.
    |
    */

    'timezone' => 'America/Mexico_City',
    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'es'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'es'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', '')),
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache", "array"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Herramientas de desarrollo de ZooDeck
    |--------------------------------------------------------------------------
    |
    | Activa en el panel las pestañas "Tarjetas obtenidas" e "Intentos y
    | bloqueos", que permiten revocar capturas y reiniciar intentos para
    | probar los duelos. Debe quedar apagado en producción.
    |
    */

    'zoodeck_dev' => (bool) env('APP_ZOODECK_DEV', false),

    /*
    | Enlace que abre la app móvil en su login tras restablecer la contraseña
    | (botón "Volver a la app"). Usa el esquema de la app (app.json, "scheme").
    */

    'mobile_password_reset_url' => env('APP_MOBILE_PASSWORD_RESET_URL', 'zooapp://login?passwordReset=1'),

    /*
    | A donde vuelve el login con Google o Apple que la app abre en el navegador:
    | recibe ?code=… (de un solo uso) o ?error=<reason>. La app lo cambia por su
    | token en POST /api/auth/exchange.
    */

    'mobile_social_login_url' => env('APP_MOBILE_SOCIAL_LOGIN_URL', 'zooapp://social-auth'),

    /*
    |--------------------------------------------------------------------------
    | Validaciones de visita de ZooDeck
    |--------------------------------------------------------------------------
    |
    | Exige que el visitante esté dentro del zoológico para iniciar y responder
    | duelos. Si además la app vende boletos (ticket_sales_enabled, más abajo),
    | también exige un boleto pagado hoy. Necesita zonas activas en el panel: sin
    | ellas todos cuentan como fuera. Se apaga para probar ZooDeck fuera del
    | zoológico.
    |
    */

    'zoodeck_enforce_validations' => (bool) env('APP_ZOODECK_ENFORCE_VALIDATIONS', false),

    /*
    | Metros que se aceptan fuera del borde de una zona cuando el teléfono reporta esa
    | precisión de GPS. Es el tope: una precisión mayor se recorta a este valor.
    */

    'zoodeck_location_tolerance_meters' => (int) env('APP_ZOODECK_LOCATION_TOLERANCE', 30),

    /*
    |--------------------------------------------------------------------------
    | Compras y donaciones desde la app
    |--------------------------------------------------------------------------
    |
    | Apagadas por defecto: mientras el zoo no apruebe una pasarela de pago, la
    | app solo muestra precios. Apagada, cada opción responde 503 y la app la
    | oculta (lo lee en GET /api/payments/status). Las ventas y donaciones
    | pagadas se registran en el panel.
    |
    | Enciéndelas solo al conectar la pasarela: sin ella, lo que se compra o
    | dona desde la app queda pendiente y nunca se aprueba ahí.
    |
    | Ojo: encender la venta de boletos también hace que los duelos exijan un
    | boleto pagado hoy cuando zoodeck_enforce_validations está activo.
    |
    */

    'ticket_sales_enabled' => (bool) env('APP_TICKET_SALES_ENABLED', false),

    'donations_enabled' => (bool) env('APP_DONATIONS_ENABLED', false),

];
