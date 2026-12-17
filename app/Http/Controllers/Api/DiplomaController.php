<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\DiplomaException;
use App\Http\Controllers\Controller;
use App\Http\Resources\DiplomaStatusResource;
use App\Services\Diplomas\DiplomaEligibility;
use App\Services\Diplomas\DiplomaPdf;
use App\Services\Diplomas\DiplomaShipping;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * @tags Diploma
 */
class DiplomaController extends Controller
{
    /**
     * Estado del diploma
     *
     * El zoológico entrega un diploma de reconocimiento en PDF al visitante que cumple
     * **al menos una** de dos condiciones, que el zoológico configura en el panel:
     *
     * - tener al menos cierto nivel (por ejemplo Oro), o
     * - haber donado en total al menos cierto monto (solo cuentan las donaciones completadas).
     *
     * Usa `enabled` para mostrar u ocultar la opción, `eligible` para habilitar la descarga y
     * `level`/`donations` para explicar cuánto le falta. Una condición con `required: null`
     * no cuenta: no la muestres.
     *
     * @response array{success: true, data: DiplomaStatusResource}
     */
    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => new DiplomaStatusResource(DiplomaEligibility::for($request->user())),
        ]);
    }

    /**
     * Pedir el envío del diploma a domicilio
     *
     * El zoológico imprime el diploma y lo envía a la dirección y el código postal del perfil
     * (`address`, `postal_code` en `PUT /api/profile`); se guarda una copia al pedirlo. Antes
     * de mostrar el botón, revisa `shipping.can_request` en `GET /api/diploma`. Responde 201
     * con el envío (`status: pending`); el panel lo marca como `shipped`.
     *
     * Errores (JSON con `data.reason`): `disabled` (404), `not_eligible` (403),
     * `address_required` (422, faltan dirección o código postal en el perfil) y
     * `already_requested` (409, ya tiene un envío pendiente o hecho).
     *
     * @response 201 array{success: true, message: string, data: DiplomaStatusResource}
     */
    public function requestShipping(Request $request, DiplomaShipping $shipping): JsonResponse
    {
        $user = $request->user();

        $shipping->request($user);

        return response()->json([
            'success' => true,
            'message' => 'Recibimos tu solicitud. Te enviaremos tu diploma a domicilio.',
            'data' => new DiplomaStatusResource(DiplomaEligibility::for($user)),
        ], 201);
    }

    /**
     * Descargar el diploma
     *
     * Devuelve el PDF (`application/pdf`, tamaño carta horizontal) con el nombre del
     * visitante y la fecha del día. Se genera en cada descarga; no se guarda.
     *
     * Errores (JSON con `data.reason`): `disabled` (404) si el zoológico no ofrece el
     * diploma y `not_eligible` (403) si aún no cumple ninguna condición.
     */
    public function download(Request $request, DiplomaPdf $pdf): Response
    {
        $user = $request->user();
        $status = DiplomaEligibility::for($user);

        if (! $status->enabled()) {
            throw DiplomaException::disabled();
        }

        if (! $status->eligible()) {
            throw DiplomaException::notEligible();
        }

        return response($pdf->render($user->name, $status->reasons, $status->currentLevel?->name, $status->setting), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.DiplomaPdf::FILENAME.'"',
        ]);
    }
}
