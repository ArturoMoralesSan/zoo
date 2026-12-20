<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CardController;
use App\Http\Controllers\Api\CreditController;
use App\Http\Controllers\Api\DiplomaController;
use App\Http\Controllers\Api\DonationController;
use App\Http\Controllers\Api\DuelController;
use App\Http\Controllers\Api\ExploreController;
use App\Http\Controllers\Api\MapController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\PaymentStatusController;
use App\Http\Controllers\Api\PointSeasonController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\SocialAuthController;
use App\Http\Controllers\Api\SpeciesController;
use App\Http\Controllers\Api\TicketController;
use App\Http\Controllers\Api\TicketScannerController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [
    AuthController::class,
    'register',
])->middleware('throttle:5,1');

Route::post('/login', [
    AuthController::class,
    'login',
])->middleware('throttle:6,1');

// Google o Apple: entra, vincula por correo verificado o crea un visitante.
Route::post('/auth/{provider}', [
    SocialAuthController::class,
    'login',
])->whereIn('provider', ['google', 'apple'])
    ->middleware('throttle:10,1')
    ->name('api.auth.social');

// Login con Google o Apple por el navegador: qué proveedores hay y el cambio del
// código de un solo uso por el token.
Route::get('/auth/providers', [SocialAuthController::class, 'providers'])
    ->name('api.auth.providers');
Route::post('/auth/exchange', [SocialAuthController::class, 'exchange'])
    ->middleware('throttle:10,1')
    ->name('api.auth.exchange');

// Pública: quien olvidó su contraseña no tiene token. El cambio se hace en la web.
Route::post('/password/forgot', [
    PasswordResetController::class,
    'forgot',
])->middleware('throttle:5,1')->name('api.password.forgot');

/*
|--------------------------------------------------------------------------
| Créditos (público)
|--------------------------------------------------------------------------
|
| Pantalla de créditos de la app: funciona antes de iniciar sesión.
| Ver docs/api-credits.md.
|
*/

Route::prefix('v1')->group(function () {
    Route::get('/credits', [
        CreditController::class,
        'index',
    ])->middleware('throttle:credits')
        ->name('api.v1.credits.index');
});

Route::middleware('auth:sanctum')->group(function () {

    Route::get('/user', [
        AuthController::class,
        'user',
    ]);

    Route::post('/logout', [
        AuthController::class,
        'logout',
    ]);

    // Baja de la cuenta (requisito de Google Play). Pide la contraseña actual.
    Route::delete('/account', [
        AccountController::class,
        'destroy',
    ])->middleware('throttle:5,1')
        ->name('api.account.destroy');

    /*
    |--------------------------------------------------------------------------
    | Perfil
    |--------------------------------------------------------------------------
    */

    Route::get('/profile', [
        ProfileController::class,
        'show',
    ]);

    Route::put('/profile', [
        ProfileController::class,
        'update',
    ]);

    /*
    |--------------------------------------------------------------------------
    | Avatar independiente
    |--------------------------------------------------------------------------
    */

    Route::post('/profile/avatar', [
        ProfileController::class,
        'updateAvatar',
    ]);

    /*
    |--------------------------------------------------------------------------
    | Explorar
    |--------------------------------------------------------------------------
    */

    Route::get('/explore', [
        ExploreController::class,
        'index',
    ]);

    Route::get('/events', [
        ExploreController::class,
        'events',
    ])->name('api.events.index');

    Route::get('/events/{event}', [
        ExploreController::class,
        'show',
    ])->whereNumber('event')->name('api.events.show');

    /*
    |--------------------------------------------------------------------------
    | Mapa
    |--------------------------------------------------------------------------
    */

    Route::get('/map', [
        MapController::class,
        'index',
    ])->name('api.map.index');

    Route::get('/map/zone/{zooZone}', [
        MapController::class,
        'zone',
    ])->name('api.map.zone');

    Route::get('/map/species', [
        MapController::class,
        'species',
    ])->name('api.map.species');

    Route::get(
        '/map/validate-capture/{user}/{latitude}/{longitude}',
        [MapController::class, 'validateCapture']
    )->name('api.map.validate-capture');

    /*
    |--------------------------------------------------------------------------
    | Especies
    |--------------------------------------------------------------------------
    */
    Route::get('/species', [
        SpeciesController::class,
        'index',
    ]);

    Route::get('/species/{species}', [
        SpeciesController::class,
        'show',
    ]);

    /*
    |--------------------------------------------------------------------------
    | Cards (hub)
    |--------------------------------------------------------------------------
    |
    | Todas las tarjetas con encountered; las que no posee solo traen sus
    | intentos. El ETag permite responder 304 cuando no hay cambios.
    |
    */

    Route::get('/cards', [
        CardController::class,
        'index',
    ])->middleware('cache.headers:private;etag')
        ->name('api.cards.index');

    /*
    | Paquete sin conexión: archivos cifrados de todas las tarjetas activas,
    | sin llaves. Ver docs/offline-packs-backend.md.
    */
    Route::get('/cards/pack', [
        CardController::class,
        'pack',
    ])->middleware('throttle:60,1')
        ->name('api.cards.pack');

    /*
    |--------------------------------------------------------------------------
    | Temporada de puntos
    |--------------------------------------------------------------------------
    |
    | Modo de puntos activo y visible para los visitantes (o null).
    |
    */

    Route::get('/points/season', [
        PointSeasonController::class,
        'show',
    ])->middleware('throttle:60,1')
        ->name('api.points.season');

    /*
    |--------------------------------------------------------------------------
    | Diploma
    |--------------------------------------------------------------------------
    |
    | Diploma en PDF para quien alcanza el nivel o el total donado configurados.
    |
    */

    Route::get('/diploma', [
        DiplomaController::class,
        'show',
    ])->middleware('throttle:60,1')
        ->name('api.diploma.show');

    Route::get('/diploma/download', [
        DiplomaController::class,
        'download',
    ])->middleware('throttle:10,1')
        ->name('api.diploma.download');

    // Envío del diploma impreso a la dirección del perfil.
    Route::post('/diploma/shipping', [
        DiplomaController::class,
        'requestShipping',
    ])->middleware('throttle:5,1')
        ->name('api.diploma.shipping');

    /*
    |--------------------------------------------------------------------------
    | Duelos
    |--------------------------------------------------------------------------
    |
    | El duelo se inicia con el token de un código QR de la tarjeta.
    | El servidor elige las preguntas, califica, cuenta los reintentos
    | y captura la tarjeta solo si todas las respuestas son correctas.
    | Un duelo no tiene tiempo límite; al agotar los intentos hay espera.
    |
    */

    Route::post('/duels', [
        DuelController::class,
        'store',
    ])->middleware('throttle:30,1')
        ->name('api.duels.store');

    Route::post('/duels/{attempt}/submit', [
        DuelController::class,
        'submit',
    ])->middleware(['can:submit,attempt', 'throttle:10,1'])
        ->name('api.duels.submit');

    /*
    |--------------------------------------------------------------------------
    | Boletos
    |--------------------------------------------------------------------------
    */

    // Qué opciones de pago mostrar en la app (se encienden desde el .env).
    Route::get('/payments/status', [
        PaymentStatusController::class,
        'show',
    ])->name('api.payments.status');

    Route::get('/tickets/types', [
        TicketController::class,
        'types',
    ])->name('api.tickets.types');

    Route::post('/tickets/orders', [
        TicketController::class,
        'storeOrder',
    ])->middleware('throttle:10,1')
        ->name('api.tickets.orders.store');

    Route::get('/tickets/orders/{ticketOrder}', [
        TicketController::class,
        'showOrder',
    ])->name('api.tickets.orders.show');

    Route::get('/tickets', [
        TicketController::class,
        'myTickets',
    ])->name('api.tickets.index');

    // Quemador de boletos: el permiso tickets.validate se revisa en ScanTicketRequest.
    Route::get('/tickets/scanner', [
        TicketScannerController::class,
        'show',
    ])->name('api.tickets.scanner');

    Route::post('/tickets/scan', [
        TicketScannerController::class,
        'store',
    ])->middleware('throttle:120,1')
        ->name('api.tickets.scan');

    /*
    |--------------------------------------------------------------------------
    | Donaciones
    |--------------------------------------------------------------------------
    */

    Route::get('/donations', [
        DonationController::class,
        'index',
    ]);

    Route::post('/donations', [
        DonationController::class,
        'store',
    ])->middleware('throttle:10,1');

    Route::get('/donations/{donation}', [
        DonationController::class,
        'show',
    ]);
});
