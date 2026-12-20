<?php

use App\Http\Controllers\AccountDeletionRequestController as PublicAccountDeletionRequestController;
use App\Http\Controllers\Admin\AccountDeletionRequestController;
use App\Http\Controllers\Admin\AssetController;
use App\Http\Controllers\Admin\CardCaptureController;
use App\Http\Controllers\Admin\CardController;
use App\Http\Controllers\Admin\CardCreditController;
use App\Http\Controllers\Admin\CardImageOptimizationController;
use App\Http\Controllers\Admin\CardQrCodeController;
use App\Http\Controllers\Admin\CardQuizStateController;
use App\Http\Controllers\Admin\CardRaritySettingController;
use App\Http\Controllers\Admin\CardTransferController;
use App\Http\Controllers\Admin\CreditController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DiplomaSettingController;
use App\Http\Controllers\Admin\DiplomaShipmentController;
use App\Http\Controllers\Admin\DonationController;
use App\Http\Controllers\Admin\DuelMessageSettingController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\LevelController;
use App\Http\Controllers\Admin\MapMarkerController;
use App\Http\Controllers\Admin\MapPathController;
use App\Http\Controllers\Admin\PaymentMethodController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\PointModeController;
use App\Http\Controllers\Admin\PointMovementController;
use App\Http\Controllers\Admin\PointRuleController;
use App\Http\Controllers\Admin\QuizQuestionController;
use App\Http\Controllers\Admin\RewardController;
use App\Http\Controllers\Admin\RewardRedemptionController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SpeciesCategoryController;
use App\Http\Controllers\Admin\SpeciesController;
use App\Http\Controllers\Admin\SpeciesCreditController;
use App\Http\Controllers\Admin\SpeciesImageOptimizationController;
use App\Http\Controllers\Admin\SpeciesTagController;
use App\Http\Controllers\Admin\TicketOrderController;
use App\Http\Controllers\Admin\TicketScannerController;
use App\Http\Controllers\Admin\TicketTypeController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\ZooZoneController;
use App\Http\Controllers\Auth\PasswordResetCodeController;
use App\Http\Controllers\Auth\SocialLoginController;
use App\Http\Controllers\MapController;
use App\Services\CardImageOptimizer;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('admin.dashboard');
    }

    return redirect()->route('login');
})->name('home');

Route::get('/map', [MapController::class, 'index'])
    ->name('map.index');

Route::get('/map/zone/{zooZone}', [MapController::class, 'zone'])
    ->name('map.zone');

// Pública: Google Play pide una URL para pedir la baja sin tener la app.
Route::view('/eliminar-cuenta', 'account-deletion')
    ->name('account-deletion');

Route::post('/eliminar-cuenta', [PublicAccountDeletionRequestController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('account-deletion.store');

// La app móvil pide los iconos de marcadores en /storage/markers/, pero viven versionados en
// public/images/markers/. Si el servidor web no encuentra el archivo en storage, llega aquí.
Route::get('/storage/markers/{icon}', function (string $icon) {
    $path = public_path('images/markers/'.$icon);

    abort_unless(is_file($path), 404);

    return response()->file($path, [
        'Content-Type' => 'image/svg+xml',
        'Cache-Control' => 'public, max-age=604800',
    ]);
})->where('icon', '[A-Za-z0-9][A-Za-z0-9_-]*\.svg')->name('markers.icon');

// Recuperar contraseña con código de 6 dígitos (personal y app). Reemplaza el de Fortify.
Route::middleware('guest:web')->group(function () {
    Route::get('/forgot-password', [PasswordResetCodeController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetCodeController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/reset-password', [PasswordResetCodeController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetCodeController::class, 'update'])
        ->middleware('throttle:10,1')
        ->name('password.update');
    Route::get('/reset-password/done', [PasswordResetCodeController::class, 'done'])->name('password.done');

    // Panel con Google o Apple.
    Route::get('/auth/{provider}/redirect', [SocialLoginController::class, 'redirect'])
        ->whereIn('provider', ['google', 'apple'])
        ->middleware('throttle:10,1')
        ->name('auth.social.redirect');
});

// La app abre este en el navegador del teléfono, donde puede haber una sesión del
// panel abierta: por eso este y el callback van fuera de guest.
Route::get('/auth/{provider}/app', [SocialLoginController::class, 'app'])
    ->whereIn('provider', ['google', 'apple'])
    ->middleware('throttle:20,1')
    ->name('auth.social.app');
// Apple vuelve por POST (form_post): sin CSRF, lo cubre el state.
Route::match(['get', 'post'], '/auth/{provider}/callback', [SocialLoginController::class, 'callback'])
    ->whereIn('provider', ['google', 'apple'])
    ->middleware('throttle:20,1')
    ->name('auth.social.callback');
/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified', 'panel'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Dashboard
        |--------------------------------------------------------------------------
        */

        Route::get('dashboard', [DashboardController::class, 'index'])
            ->name('dashboard')
            ->middleware('permission:dashboard.view');

        // Usuarios
        Route::resource('users', UserController::class)
            ->except('show')
            ->middlewareFor('index', 'permission:users.view')
            ->middlewareFor(['create', 'store'], 'permission:users.create')
            ->middlewareFor(['edit', 'update'], 'permission:users.edit')
            ->middlewareFor('destroy', 'permission:users.delete');

        // Solicitudes de baja de la página pública /eliminar-cuenta
        Route::resource('account-deletion-requests', AccountDeletionRequestController::class)
            ->only(['index', 'edit', 'update'])
            ->middlewareFor(['index', 'edit'], 'permission:account_deletions.view')
            ->middlewareFor('update', 'permission:account_deletions.handle');

        // Roles
        Route::resource('roles', RoleController::class)
            ->middleware([
                'index' => 'permission:roles.view',
                'create' => 'permission:roles.create',
                'store' => 'permission:roles.create',
                'edit' => 'permission:roles.edit',
                'update' => 'permission:roles.edit',
                'destroy' => 'permission:roles.delete',
            ]);

        // Permisos
        // Sin editar ni borrar: el código comprueba los permisos por su nombre.
        Route::resource('permissions', PermissionController::class)
            ->only(['index', 'create', 'store'])
            ->middlewareFor('index', 'permission:permissions.view')
            ->middlewareFor(['create', 'store'], 'permission:permissions.create');

        // Levels
        Route::resource('levels', LevelController::class)
            ->middleware([
                'index' => 'permission:levels.view',
                'create' => 'permission:levels.create',
                'store' => 'permission:levels.create',
                'edit' => 'permission:levels.edit',
                'update' => 'permission:levels.edit',
                'destroy' => 'permission:levels.delete',
            ]);

        // Diploma de reconocimiento (configuración única)
        Route::middleware('permission:diplomas.edit')->group(function () {
            Route::get('diploma', [DiplomaSettingController::class, 'edit'])->name('diploma.edit');
            Route::put('diploma', [DiplomaSettingController::class, 'update'])->name('diploma.update');
            Route::get('diploma/preview', [DiplomaSettingController::class, 'preview'])->name('diploma.preview');
        });

        // Envíos del diploma impreso a domicilio, pedidos desde la app
        Route::get('diploma-shipments/{diplomaShipment}/pdf', [DiplomaShipmentController::class, 'pdf'])
            ->middleware('permission:diploma-shipments.view')
            ->name('diploma-shipments.pdf');
        Route::resource('diploma-shipments', DiplomaShipmentController::class)
            ->only(['index', 'edit', 'update'])
            ->middlewareFor(['index', 'edit'], 'permission:diploma-shipments.view')
            ->middlewareFor('update', 'permission:diploma-shipments.edit');

        Route::resource('species-categories', SpeciesCategoryController::class)
            ->except(['show'])
            ->middleware([
                'index' => 'permission:species_categories.view',
                'create' => 'permission:species_categories.create',
                'store' => 'permission:species_categories.create',
                'edit' => 'permission:species_categories.edit',
                'update' => 'permission:species_categories.edit',
                'destroy' => 'permission:species_categories.delete',
            ]);

        /*
         * Recursos: optimización de imágenes y modelos 3D. Los paneles de
         * conversión usan las rutas cards.images.* y species.images.*.
         */
        // Cada pestaña revisa su propio permiso.
        Route::get('assets', [AssetController::class, 'index'])
            ->middleware('permission:assets.view|assets.export|assets.import')
            ->name('assets.index');

        /*
         * Exportar e importar paquetes .zip con tarjetas y especies
         * (Recursos → Descargas).
         */
        Route::prefix('assets/transfers')
            ->name('assets.transfers.')
            ->controller(CardTransferController::class)
            ->group(function () {
                Route::get('/', 'index')
                    ->middleware('permission:assets.export|assets.import')
                    ->name('index');

                Route::post('export', 'storeExport')
                    ->middleware(['permission:assets.export', 'throttle:5,1'])
                    ->name('export');

                Route::get('{transfer}/download', 'download')
                    ->middleware('permission:assets.export')
                    ->name('download');

                Route::post('import', 'storeImport')
                    ->middleware(['permission:assets.import', 'throttle:10,1'])
                    ->name('import');

                Route::post('{transfer}/confirm', 'confirmImport')
                    ->middleware(['permission:assets.import', 'throttle:10,1'])
                    ->name('confirm');

                // destroy() exige además el permiso del tipo de paquete.
                Route::delete('{transfer}', 'destroy')
                    ->middleware('permission:assets.export|assets.import')
                    ->name('destroy');
            });

        /*
         * Convertir a WebP las imágenes de especies ya guardadas. Van antes
         * del resource para que "images" no se tome como {species}.
         */
        Route::get(
            'species/images/pending',
            [SpeciesImageOptimizationController::class, 'pending']
        )->middleware('permission:assets.optimize')
            ->name('species.images.pending');

        Route::post(
            'species/images/{image}/optimize',
            [SpeciesImageOptimizationController::class, 'store']
        )->middleware(['permission:assets.optimize', 'throttle:60,1'])
            ->name('species.images.optimize');

        // Sugerencias de la IA; nunca guarda, así que basta con poder crear o editar.
        Route::post('species/ai-fill', [SpeciesController::class, 'generateInfo'])
            ->middleware(['permission:species.create|species.edit', 'throttle:10,1'])
            ->name('species.ai-fill');

        Route::resource('species', SpeciesController::class)
            ->middleware([
                'index' => 'permission:species.view',
                'create' => 'permission:species.create',
                'store' => 'permission:species.create',
                'show' => 'permission:species.view',
                'edit' => 'permission:species.edit',
                'update' => 'permission:species.edit',
                'destroy' => 'permission:species.delete',
            ]);

        Route::delete(
            '/species/{species}/images/{image}',
            [SpeciesController::class, 'destroyImage']
        )->middleware('permission:species.edit')
            ->name('species.images.destroy');

        /*
         * Créditos de las imágenes de la especie (principal, miniatura y
         * galería). scopeBindings: la imagen debe ser de la especie y el
         * crédito, de la imagen.
         */
        Route::get('species/{species}/credits', [SpeciesCreditController::class, 'index'])
            ->middleware('permission:species.view')
            ->name('species.credits.index');

        Route::prefix('species/{species}/images/{image}')
            ->name('species.images.')
            ->scopeBindings()
            ->group(function () {
                Route::resource('credits', SpeciesCreditController::class)
                    ->except(['index', 'show'])
                    ->middlewareFor(['create', 'store', 'edit', 'update'], 'permission:species.edit')
                    ->middlewareFor('destroy', 'permission:species.delete');
            });

        Route::resource('species-tags', SpeciesTagController::class)
            ->except(['show'])
            ->middleware([
                'index' => 'permission:species_tags.view',
                'create' => 'permission:species_tags.create',
                'store' => 'permission:species_tags.create',
                'edit' => 'permission:species_tags.edit',
                'update' => 'permission:species_tags.edit',
                'destroy' => 'permission:species_tags.delete',
            ]);

        Route::resource('ticket-types', TicketTypeController::class)
            ->except(['show'])
            ->middleware([
                'index' => 'permission:ticket-types.view',
                'create' => 'permission:ticket-types.create',
                'store' => 'permission:ticket-types.create',
                'edit' => 'permission:ticket-types.edit',
                'update' => 'permission:ticket-types.edit',
                'destroy' => 'permission:ticket-types.delete',
            ]);

        Route::resource('payment-methods', PaymentMethodController::class)
            ->except(['show'])
            ->middleware([
                'index' => 'permission:payment-methods.view',
                'create' => 'permission:payment-methods.create',
                'store' => 'permission:payment-methods.create',
                'edit' => 'permission:payment-methods.edit',
                'update' => 'permission:payment-methods.edit',
                'destroy' => 'permission:payment-methods.delete',
            ]);

        // Quemador de boletos
        Route::middleware('permission:tickets.validate')->group(function () {
            Route::get('ticket-scanner', [TicketScannerController::class, 'index'])
                ->name('ticket-scanner.index');
            Route::post('ticket-scanner', [TicketScannerController::class, 'store'])
                ->middleware('throttle:120,1')
                ->name('ticket-scanner.store');
        });

        Route::post('ticket-orders/user-by-qr', [TicketOrderController::class, 'userByQr'])
            ->name('ticket-orders.user-by-qr')
            ->middleware('permission:ticket-orders.create');

        Route::resource('ticket-orders', TicketOrderController::class)
            ->only([
                'index',
                'create',
                'store',
                'show',
                'destroy',
            ])
            ->middlewareFor(['index', 'show'], 'permission:ticket-orders.view')
            ->middlewareFor(['create', 'store'], 'permission:ticket-orders.create')
            ->middlewareFor('destroy', 'permission:ticket-orders.delete');

        Route::resource('zoo-zones', ZooZoneController::class)
            ->middlewareFor(['index', 'show'], 'permission:zoo-zones.view')
            ->middlewareFor(['create', 'store'], 'permission:zoo-zones.create')
            ->middlewareFor(['edit', 'update'], 'permission:zoo-zones.edit')
            ->middlewareFor('destroy', 'permission:zoo-zones.delete');

        Route::resource('map-markers', MapMarkerController::class)
            ->middleware([
                'index' => 'permission:map-markers.view',
                'create' => 'permission:map-markers.create',
                'store' => 'permission:map-markers.create',
                'show' => 'permission:map-markers.view',
                'edit' => 'permission:map-markers.edit',
                'update' => 'permission:map-markers.edit',
                'destroy' => 'permission:map-markers.delete',
            ]);

        Route::resource('events', EventController::class)
            ->except(['show'])
            ->middleware([
                'index' => 'permission:events.view',
                'create' => 'permission:events.create',
                'store' => 'permission:events.create',
                'edit' => 'permission:events.edit',
                'update' => 'permission:events.edit',
                'destroy' => 'permission:events.delete',
            ]);

        Route::resource('point-rules', PointRuleController::class)
            ->except(['show'])
            ->middleware([
                'index' => 'permission:point-rules.view',
                'create' => 'permission:point-rules.create',
                'store' => 'permission:point-rules.create',
                'edit' => 'permission:point-rules.edit',
                'update' => 'permission:point-rules.edit',
                'destroy' => 'permission:point-rules.delete',
            ]);

        // Rutas literales antes del recurso con el mismo prefijo.
        Route::post('point-modes/deactivate', [PointModeController::class, 'deactivate'])
            ->middleware('permission:point-modes.edit')
            ->name('point-modes.deactivate');

        Route::post('point-modes/{point_mode}/activate', [PointModeController::class, 'activate'])
            ->middleware('permission:point-modes.edit')
            ->name('point-modes.activate');

        Route::post('point-modes/{point_mode}/duplicate', [PointModeController::class, 'duplicate'])
            ->middleware('permission:point-modes.create')
            ->name('point-modes.duplicate');

        Route::resource('point-modes', PointModeController::class)
            ->except(['show'])
            ->middlewareFor('index', 'permission:point-modes.view')
            ->middlewareFor(['create', 'store'], 'permission:point-modes.create')
            ->middlewareFor(['edit', 'update'], 'permission:point-modes.edit')
            ->middlewareFor('destroy', 'permission:point-modes.delete');

        Route::resource('point-movements', PointMovementController::class)
            ->only(['index'])
            ->middleware([
                'index' => 'permission:point-movements.view',
            ]);

        Route::resource('rewards', RewardController::class)
            ->except(['show'])
            ->middleware([
                'index' => 'permission:rewards.view',
                'create' => 'permission:rewards.create',
                'store' => 'permission:rewards.create',
                'edit' => 'permission:rewards.edit',
                'update' => 'permission:rewards.edit',
                'destroy' => 'permission:rewards.delete',
            ]);

        Route::post(
            'reward-redemptions/user-by-qr',
            [RewardRedemptionController::class, 'userByQr']
        )
            ->name('reward-redemptions.user-by-qr')
            ->middleware('permission:reward-redemptions.create');

        Route::resource('reward-redemptions', RewardRedemptionController::class)
            ->only([
                'index',
                'create',
                'store',
            ])
            ->middleware([
                'index' => 'permission:reward-redemptions.view',
                'create' => 'permission:reward-redemptions.create',
                'store' => 'permission:reward-redemptions.create',
            ]);

        Route::post(
            'donations/user-by-qr',
            [DonationController::class, 'userByQr']
        )
            ->name('donations.user-by-qr')
            ->middleware('permission:donations.create');

        Route::resource('donations', DonationController::class)
            ->only([
                'index',
                'create',
                'store',
                'show',
            ])
            ->middleware([
                'index' => 'permission:donations.view',
                'create' => 'permission:donations.create',
                'store' => 'permission:donations.create',
                'show' => 'permission:donations.view',
            ]);

        Route::get('map-paths/zone/{zooZone}', [MapPathController::class, 'zone'])
            ->name('map-paths.zone')
            ->middleware('permission:map_paths.create');

        Route::resource('map-paths', MapPathController::class)
            ->only([
                'index',
                'create',
                'store',
                'show',
                'edit',
                'update',
                'destroy',
            ])
            ->middlewareFor(['index', 'show'], 'permission:map_paths.view')
            ->middlewareFor(['create', 'store'], 'permission:map_paths.create')
            ->middlewareFor(['edit', 'update'], 'permission:map_paths.edit')
            ->middlewareFor('destroy', 'permission:map_paths.delete');

        Route::put(
            'cards/rarity-settings',
            [CardRaritySettingController::class, 'update']
        )->middleware('permission:cards.edit')
            ->name('cards.rarity-settings.update');

        Route::put(
            'cards/duel-messages',
            [DuelMessageSettingController::class, 'update']
        )->middleware('permission:cards.edit')
            ->name('cards.duel-messages.update');

        Route::delete(
            'cards/captures/{capture}',
            [CardCaptureController::class, 'destroy']
        )->middleware('permission:cards.delete')
            ->name('cards.captures.destroy');

        Route::delete(
            'cards/quiz-states/{state}',
            [CardQuizStateController::class, 'destroy']
        )->middleware('permission:cards.edit')
            ->name('cards.quiz-states.destroy');

        Route::get(
            'cards/images/pending',
            [CardImageOptimizationController::class, 'pending']
        )->middleware('permission:assets.optimize')
            ->name('cards.images.pending');

        Route::post(
            'cards/{card}/images/{image}/optimize',
            [CardImageOptimizationController::class, 'store']
        )->whereIn('image', array_keys(CardImageOptimizer::FIELDS))
            ->middleware(['permission:assets.optimize', 'throttle:60,1'])
            ->name('cards.images.optimize');

        /*
         * middlewareFor asigna el permiso por acción; ->middleware([...])
         * ignora las llaves y exigiría todos los permisos en cada ruta.
         */
        Route::resource('cards', CardController::class)
            ->middlewareFor(['index', 'show'], 'permission:cards.view')
            ->middlewareFor(['create', 'store'], 'permission:cards.create')
            ->middlewareFor(['edit', 'update'], 'permission:cards.edit')
            ->middlewareFor('destroy', 'permission:cards.delete');

        Route::delete(
            'cards/{card}/image/{image}',
            [CardController::class, 'destroyImage']
        )->whereIn('image', array_keys(CardController::IMAGE_FIELDS))
            ->middleware('permission:cards.edit')
            ->name('cards.image.destroy');

        Route::delete(
            'cards/{card}/model',
            [CardController::class, 'destroyModel']
        )->middleware('permission:cards.edit')
            ->name('cards.model.destroy');

        /*
         * Modelo 3D original (disco privado) para volver a escalarlo.
         */
        Route::get(
            'cards/{card}/model/original',
            [CardController::class, 'originalModel']
        )->middleware('permission:cards.edit')
            ->name('cards.model.original');

        /*
        |--------------------------------------------------------------------------
        | Créditos y licencias de las tarjetas y de las imágenes de especies
        |--------------------------------------------------------------------------
        */

        Route::get('credits', [CreditController::class, 'index'])
            ->middleware('permission:cards.view')
            ->name('credits.index');

        /*
         * Autocompletar desde Wikimedia Commons (no guarda nada).
         */
        Route::post('credits/commons-lookup', [CreditController::class, 'commonsLookup'])
            ->middleware(['permission:cards.edit|species.edit', 'throttle:20,1'])
            ->name('credits.commons-lookup');

        /*
        |--------------------------------------------------------------------------
        | Quiz de Cards
        |--------------------------------------------------------------------------
        |
        | El quiz pertenece directamente a una Card.
        | Se reutilizan los permisos de Cards.
        |
        */

        Route::prefix('cards/{card}')
            ->name('cards.')
            ->group(function () {
                /*
                 * Importar preguntas en lote (JSON). Antes del resource para
                 * que "import" no se tome como {quizQuestion}.
                 */
                Route::get('quiz/import', [QuizQuestionController::class, 'import'])
                    ->middleware('permission:cards.edit')
                    ->name('quiz.import');

                Route::post('quiz/import', [QuizQuestionController::class, 'storeImport'])
                    ->middleware('permission:cards.edit')
                    ->name('quiz.import.store');

                Route::get('quiz/generate', [QuizQuestionController::class, 'generate'])
                    ->middleware('permission:cards.edit')
                    ->name('quiz.generate');

                Route::post('quiz/generate', [QuizQuestionController::class, 'storeGenerate'])
                    ->middleware(['permission:cards.edit', 'throttle:10,1'])
                    ->name('quiz.generate.store');

                // Borrado en lote: seleccionadas o todas las que coinciden con los filtros.
                Route::delete('quiz', [QuizQuestionController::class, 'destroyMany'])
                    ->middleware('permission:cards.delete')
                    ->name('quiz.destroy-many');

                Route::resource('quiz', QuizQuestionController::class)
                    ->parameters([
                        'quiz' => 'quizQuestion',
                    ])
                    ->middlewareFor(['index', 'show'], 'permission:cards.view')
                    ->middlewareFor(['create', 'store', 'edit', 'update'], 'permission:cards.edit')
                    ->middlewareFor('destroy', 'permission:cards.delete');

                /*
                 * Códigos QR para iniciar duelos.
                 * scopeBindings: el QR debe pertenecer a la tarjeta de la URL.
                 */
                Route::scopeBindings()->group(function () {
                    Route::resource('qr-codes', CardQrCodeController::class)
                        ->except('show')
                        ->parameters([
                            'qr-codes' => 'qrCode',
                        ])
                        ->middlewareFor('index', 'permission:cards.view')
                        ->middlewareFor(['create', 'store', 'edit', 'update'], 'permission:cards.edit')
                        ->middlewareFor('destroy', 'permission:cards.delete');

                    /*
                     * Créditos de los recursos (ilustración, miniatura, modelo).
                     */
                    Route::resource('credits', CardCreditController::class)
                        ->except('show')
                        ->middlewareFor('index', 'permission:cards.view')
                        ->middlewareFor(['create', 'store', 'edit', 'update'], 'permission:cards.edit')
                        ->middlewareFor('destroy', 'permission:cards.delete');

                    Route::post(
                        'qr-codes/{qrCode}/regenerate',
                        [CardQrCodeController::class, 'regenerate']
                    )->middleware('permission:cards.edit')
                        ->name('qr-codes.regenerate');
                });
            });
    });

require __DIR__.'/settings.php';
