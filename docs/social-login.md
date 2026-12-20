# Inicio de sesión con Google y Apple

El servidor verifica siempre el `id_token` del proveedor (firma con su JWKS, `iss`, `aud`, `exp`
y, si hay, `nonce`) en `Services/Auth/SocialTokenVerifier`. No se usa Socialite. Las cuentas
vinculadas viven en `social_accounts` (`provider` + `provider_user_id` = claim `sub`).

Cómo se relaciona una identidad con un usuario (`Services/Auth/SocialLoginService`):

1. Cuenta ya vinculada por `sub` (aunque el correo haya cambiado o Apple no lo mande).
2. Si no, un usuario con el **mismo correo verificado** por el proveedor: se vincula.
3. Si no, solo la app crea un visitante (sin contraseña). El panel nunca crea cuentas.

La app usa el **flujo por el navegador** (abajo), con el mismo cliente web que el panel: no
necesita cliente Android ni iOS en Google Cloud ni SDK nativo. `POST /api/auth/{provider}` con
`id_token` sigue disponible para un SDK nativo, pero la app ya no lo usa.

Las cuentas creadas así tienen `password` null: no entran con contraseña hasta que usan
"¿Olvidaste tu contraseña?", y `DELETE /api/account` no les pide contraseña.

## Configuración (`.env`, `config/services.php`)

Cada lado se activa solo si su configuración está completa (`SocialProvider::enabledForApp/Panel`).

| Variable | Uso |
| --- | --- |
| `GOOGLE_APP_CLIENT_IDS` | Client IDs de la app separados por comas: iOS, Android y el client web que Android usa como `serverClientId` |
| `APPLE_APP_CLIENT_IDS` | Bundle ID de la app iOS |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | Panel: client OAuth "Aplicación web" |
| `APPLE_CLIENT_ID` | Panel: Services ID |
| `APPLE_TEAM_ID`, `APPLE_KEY_ID`, `APPLE_PRIVATE_KEY_PATH` | Panel: llave `.p8` de Sign in with Apple (ruta absoluta o relativa al proyecto; nunca en `public/` ni en git) |

`APP_MOBILE_SOCIAL_LOGIN_URL` (por defecto `zooapp://social-auth`) es a donde vuelve el flujo de
la app.

URIs de redirección a registrar en Google Cloud y Apple Developer (las mismas para panel y app):
`APP_URL/auth/google/callback` y `APP_URL/auth/apple/callback` (Apple exige HTTPS y un dominio
verificado, no sirve `localhost`).

## App por el navegador (la que usa la app)

1. `GET /api/auth/providers` (pública): `{ google: bool, apple: bool }`, si el servidor tiene las
   credenciales web de cada uno. La app solo muestra el botón con `true`.
2. La app genera un `code_verifier` aleatorio (43–128 caracteres) y abre en el navegador del
   sistema `APP_URL/auth/{provider}/app?code_challenge=<SHA-256 del verifier en base64url>` (PKCE
   S256). Esa ruta y el callback van fuera de `guest`: en el navegador del teléfono puede haber
   una sesión del panel abierta.
3. Proveedor → `/auth/{provider}/callback` (el mismo del panel). En modo app no se abre sesión web
   ni se exige `canUsePanel()`: se vincula la cuenta si existe y se redirige a
   `zooapp://social-auth?code=<código>` (o `?error=<reason>`: `cancelled`, `email_required`,
   `already_linked`, `invalid_token`, `provider_unavailable`).
4. La app manda `POST /api/auth/exchange` con `code` y `code_verifier` (más `age_confirmed`, los
   consentimientos, `address` y `postal_code` al crear). Responde igual que el endpoint de abajo.

El código (`Services/Auth/SocialAppCodes`, caché) vale 10 minutos y sirve una vez; sin el verifier
correcto no sirve y se anula, así que otra app que registre `zooapp://` y lea el enlace no gana
nada. Si pide `age_confirmation_required`, **el código sigue valiendo** para el reintento. Vencido,
ya usado o con otro verifier: 401 `code_expired`.

## App con SDK nativo: `POST /api/auth/{google|apple}`

Pública, `throttle:10,1`. Cuerpo:

| Campo | |
| --- | --- |
| `id_token` | Obligatorio. El que devuelve el SDK nativo |
| `nonce` | Opcional. Nonce en claro que se pasó al SDK; se acepta igual o su SHA-256 (convención de Apple en iOS) |
| `name` | Opcional. Apple da el nombre solo la primera vez y fuera del token: mándalo ese primer intento |
| `age_confirmed`, `marketing_consent`, `statistics_consent` | Solo cuentan al crear la cuenta, igual que `/api/register` |

Respuesta igual que `/api/login` (`token`, `user`) más `created` (`true` con 201 si se creó).

Flujo recomendado: llamar primero sin `age_confirmed`. Si responde 422 con
`data.reason = age_confirmation_required`, mostrar la pantalla de edad y consentimientos y
reenviar **el mismo** `id_token` (vale una hora) con `age_confirmed: true`.

Otros `data.reason`: `invalid_token` 401, `email_required` 422 (sin correo verificado, por ejemplo
si el usuario de Apple ocultó el correo y aún no existe la cuenta), `already_linked` 409,
`provider_disabled` 404, `provider_unavailable` 503.

`GET /api/profile` agrega `user.has_password` y `user.social_providers` (`["google"]`, …).

## Panel

Botones con logo en el login (`auth/Login.vue`, prop `socialProviders` con `enabled`): se
muestran siempre y salen deshabilitados mientras falten las credenciales del panel. `GET /auth/{provider}/redirect` → proveedor → `/auth/{provider}/callback`
(`Auth/SocialLoginController`). El `state` y el `nonce` se guardan en caché 10 minutos, no en
sesión, porque Apple vuelve con un POST entre sitios (`form_post`) y la cookie de sesión no viaja;
por eso `auth/apple/callback` está fuera del CSRF en `bootstrap/app.php`.

Solo entra quien pasa `User::canUsePanel()`. Con 2FA confirmada, el usuario pasa por el reto de
Fortify (`login.id` en sesión) igual que con contraseña. Los errores se muestran con
`social_error` en el login.
