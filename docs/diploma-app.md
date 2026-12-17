# Diploma de reconocimiento (app)

El zoológico entrega un diploma en PDF al visitante que cumple **al menos una** de dos
condiciones, configuradas en el panel (Gamificación → Diploma, permiso `diplomas.edit`):

| Condición | Predeterminado | Cómo se mide |
| --- | --- | --- |
| Nivel mínimo | Oro | Nivel actual del visitante (`min_points` ≥ el del nivel elegido). Los niveles nunca bajan. |
| Total donado mínimo | 1000 MXN | Suma de sus donaciones con `status = completed`. |

Cualquiera de las dos puede quedar vacía (no cuenta), pero no ambas. El panel también activa o
desactiva el diploma y define quién lo firma (nombre y cargo). "Vista previa" abre el PDF con un
nombre de ejemplo y la configuración guardada.

Las donaciones de la app quedan pendientes hasta que haya pasarela de pago, así que por ahora
solo cuentan las registradas como completadas en el panel.

## Backend (hecho)

- `DiplomaSetting::current()`: configuración de una fila (`diploma_settings`).
- `Services/Diplomas/DiplomaEligibility`: el único lugar que decide la elegibilidad.
- `Services/Diplomas/DiplomaPdf` + `resources/views/pdf/diploma.blade.php`: PDF con dompdf
  (`barryvdh/laravel-dompdf`), carta horizontal. Se genera en cada descarga; no se guarda nada.

## Endpoints

### `GET /api/diploma` (`api.diploma.show`)

```json
{
  "success": true,
  "data": {
    "enabled": true,
    "eligible": false,
    "reasons": [],
    "level": { "required": "Oro", "current": "Plata", "reached": false },
    "donations": { "required": 1000.0, "total": 250.0, "reached": false }
  }
}
```

- `enabled: false` → no mostrar la opción.
- `eligible` → habilitar el botón de descarga. `reasons` lista `level`, `donation` o ambas.
- Una condición con `required: null` no cuenta: no la muestres.
- Para "te faltan…": `donations.required - donations.total` y el nombre de `level.required`.

### `GET /api/diploma/download` (`api.diploma.download`, throttle 10/min)

Devuelve `application/pdf` como adjunto (`diploma-zoologico.pdf`) con el nombre del usuario
(`users.name`) y la fecha del día. Errores en JSON con `data.reason`:

| HTTP | `reason` | Cuándo |
| --- | --- | --- |
| 404 | `disabled` | El zoológico desactivó el diploma. |
| 403 | `not_eligible` | Aún no cumple ninguna condición. |

## App (hecho)

Panel → Mi cuenta muestra "Reclamar mi diploma" solo con `enabled` y `eligible`; descarga el PDF con el token Bearer y abre el menú de compartir (ver, guardar o enviar).

## Envío a domicilio (backend hecho, app pendiente)

El zoológico también puede enviar el diploma impreso. La dirección vive en el perfil y es opcional.

**Dirección en el perfil.** `address` (texto, máx. 255: calle, número, colonia) y `postal_code`
(5 dígitos, error "El código postal debe tener 5 dígitos.") se aceptan, opcionales, en
`POST /api/register`, `POST /api/auth/{google|apple}` (solo al crear la cuenta) y `PUT /api/profile`.
En `PUT /api/profile`, si no se mandan se conserva lo guardado; mandarlos en `null` los borra.
`GET /api/profile` los devuelve en `user.profile.address` y `user.profile.postal_code`.

**Estado.** `GET /api/diploma` agrega `data.shipping`:

```json
{
  "address_complete": true,
  "can_request": false,
  "request": {
    "id": 3, "status": "pending", "address": "Av. Reforma 10", "postal_code": "06000",
    "requested_at": "2026-12-17T10:00:00-06:00", "shipped_at": null, "tracking_number": null
  }
}
```

- `can_request`: elegible, con dirección y código postal, y sin un envío pendiente o hecho.
- `request`: el envío vigente (`pending` o `shipped`), o `null`. Uno cancelado en el panel no
  aparece y permite pedir otro.

**Pedirlo.** `POST /api/diploma/shipping` (`api.diploma.shipping`, throttle 5/min, sin cuerpo).
Copia nombre, dirección, código postal, ciudad y teléfono del perfil; cambiar el perfil después no
cambia el envío. Responde 201 con el mismo `data` que `GET /api/diploma`.

| HTTP | `reason` | Cuándo |
| --- | --- | --- |
| 404 | `disabled` | El zoológico desactivó el diploma. |
| 403 | `not_eligible` | Aún no cumple ninguna condición. |
| 422 | `address_required` | Faltan dirección o código postal en el perfil: llévalo a editar perfil. |
| 409 | `already_requested` | Ya tiene un envío pendiente o hecho. |

Sugerencia para la app: junto a "Reclamar mi diploma", mostrar "Recibirlo en casa" cuando
`eligible`; si `!address_complete`, pedir la dirección (PUT /api/profile) antes de enviar; si hay
`request`, mostrar "Pendiente de envío" o "Enviado" con la guía.

**Panel.** Gamificación → Envíos de diplomas (`diploma-shipments.view|edit`, solo admin): lista con
filtros, abre el PDF de ese visitante para imprimirlo y cambia el estado (pendiente, enviado,
cancelado) con número de guía y notas internas. Borrar la cuenta borra sus envíos.
