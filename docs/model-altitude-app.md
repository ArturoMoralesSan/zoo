# Altura del modelo 3D sobre el suelo (app)

> **Estado (2026-12-03):** el servidor está listo; falta la app (`../zooApp`).
> Para quien lo implemente allí: manda el `AGENTS.md` de ese repositorio.

El panel permite indicar a qué altura del suelo se muestra el modelo de una tarjeta, para que las
aves parezcan volar. Hasta que la app aplique el valor, los modelos se ven apoyados, como antes.

## Contrato (aditivo)

`model_altitude`: número en metros, de 0 a 5. Es la distancia del suelo a la **base** del modelo.
`0` = apoyado en el suelo. Llega junto a cada `model_url`:

- `GET /api/cards`, en las tarjetas obtenidas (`encountered: true`).
- `card` de `POST /api/duels` (el reto).
- `card` al ganar un duelo y donde se devuelva una tarjeta obtenida (`CardResource`).

Una respuesta guardada en el teléfono antes de este cambio no lo trae: usar `model_altitude ?? 0`.

## Cómo aplicarlo

El archivo GLB no cambia: su origen sigue en el centro inferior y la escala sigue en `[1, 1, 1]`.
Solo se suma a la Y del modelo, en metros y en el sistema de coordenadas del plano detectado:

```tsx
position={[x, y + (card.model_altitude ?? 0), z]}
```

- **AR de la colección y duelo:** aplicarlo. El ancla y el punto tocado siguen en el suelo.
- **Vista 3D (sin AR):** no aplicarlo; no hay suelo y el modelo quedaría descentrado.
- Si el usuario puede cambiar la escala del modelo, la altura no se multiplica por ella.

## Para que parezca que vuela

- Reproducir en bucle la animación de vuelo del GLB, si la trae. Sin animación, el ave solo flota.
- Dejar una sombra suave en el suelo, bajo el modelo: sin ella se percibe pequeño y lejano, no alto.
