<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Eliminar tu cuenta de ZooApp</title>
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.png" type="image/png">
        <style>
            :root {
                color-scheme: light;
            }

            body {
                margin: 0;
                background: #f2f7f4;
                color: #244334;
                font: 16px/1.6 system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            }

            main {
                max-width: 42rem;
                margin: 0 auto;
                padding: 2.5rem 1.25rem 3rem;
            }

            .card {
                background: #fff;
                border: 1px solid #c8dccf;
                border-radius: 1rem;
                padding: 1.5rem;
                margin-top: 1.25rem;
            }

            h1 {
                font-size: 1.75rem;
                line-height: 1.25;
                margin: 0 0 0.5rem;
            }

            h2 {
                font-size: 1.15rem;
                margin: 0 0 0.5rem;
                color: #187744;
            }

            p,
            ul,
            ol {
                margin: 0 0 0.75rem;
            }

            li + li {
                margin-top: 0.35rem;
            }

            a {
                color: #187744;
            }

            .muted {
                color: #718477;
                font-size: 0.925rem;
            }

            .email {
                font-weight: 600;
                word-break: break-all;
            }
        </style>
    </head>
    <body>
        <main>
            <h1>Eliminar tu cuenta de ZooApp</h1>
            <p class="muted">Puedes eliminar tu cuenta y tus datos personales cuando quieras. Es gratuito.</p>

            <section class="card">
                <h2>Desde la app</h2>
                <ol>
                    <li>Abre ZooApp e inicia sesión.</li>
                    <li>Entra a tu <strong>Perfil</strong>.</li>
                    <li>Toca <strong>Eliminar cuenta</strong>, escribe tu contraseña y confirma.</li>
                </ol>
                <p class="muted">La cuenta se elimina en ese momento y se cierra la sesión en todos tus dispositivos.</p>
            </section>

            <section class="card">
                <h2>Sin la app, por correo</h2>
                <p>
                    Escribe a
                    <span class="email">{{ config('legal.contact_email') }}</span>
                    (<a href="mailto:{{ config('legal.contact_email') }}?subject=Eliminar%20mi%20cuenta%20de%20ZooApp">enviar correo</a>)
                    con el asunto «Eliminar mi cuenta de ZooApp» e incluye:
                </p>
                <ul>
                    <li>tu nombre;</li>
                    <li>el correo con el que te registraste en ZooApp;</li>
                    <li>una identificación que acredite que eres el titular de la cuenta (o su representante, si eres menor de edad).</li>
                </ul>
                <p class="muted">Respondemos en un máximo de 20 días hábiles, que pueden ampliarse una vez por 10 días más, como indica el aviso de privacidad.</p>
            </section>

            <section class="card">
                <h2>Qué se borra y qué se conserva</h2>
                <ul>
                    <li><strong>Se borran:</strong> tu cuenta, tu perfil y foto, tus tarjetas, intentos de duelo, puntos y canjes de recompensas.</li>
                    <li><strong>Se conservan sin tus datos personales:</strong> las compras de boletos y las donaciones, durante 5 años, por obligaciones fiscales. Permanecen bloqueadas, sin usarse para ningún otro fin, y después se suprimen.</li>
                </ul>
                <p class="muted">
                    Consulta el <a href="{{ config('legal.privacy_url') }}">aviso de privacidad</a>
                    y los <a href="{{ config('legal.terms_url') }}">términos y condiciones</a>.
                </p>
            </section>
        </main>
    </body>
</html>
