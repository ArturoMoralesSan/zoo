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
