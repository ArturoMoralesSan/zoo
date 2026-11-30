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

            label {
                display: block;
                font-weight: 600;
                font-size: 0.925rem;
                margin: 0.9rem 0 0.3rem;
            }

            input,
            textarea {
                box-sizing: border-box;
                width: 100%;
                border: 1px solid #c8dccf;
                border-radius: 0.6rem;
                padding: 0.6rem 0.75rem;
                font: inherit;
                color: inherit;
                background: #fff;
            }

            input:focus,
            textarea:focus {
                outline: 2px solid #187744;
                outline-offset: 1px;
            }

            button {
                margin-top: 1.1rem;
                border: 0;
                border-radius: 0.6rem;
                padding: 0.7rem 1.1rem;
                background: #187744;
                color: #fff;
                font: inherit;
                font-weight: 600;
                cursor: pointer;
            }

            button:hover {
                background: #126236;
            }

            .error {
                color: #b91c1c;
                font-size: 0.875rem;
                margin: 0.3rem 0 0;
            }

            .notice {
                background: #e4f2e8;
                border: 1px solid #c8dccf;
                border-radius: 0.6rem;
                padding: 0.75rem 1rem;
                margin: 0;
            }

            .hp {
                position: absolute;
                left: -10000px;
                width: 1px;
                height: 1px;
                overflow: hidden;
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

            <section class="card" id="solicitud">
                <h2>Sin la app, con este formulario</h2>

                @if (session('status'))
                    <p class="notice" role="status">{{ session('status') }}</p>
                @else
                    <p>Déjanos tus datos y te escribiremos para confirmar que eres el titular antes de eliminar la cuenta.</p>

                    <form method="POST" action="{{ route('account-deletion.store') }}#solicitud" novalidate>
                        @csrf

                        <label for="name">Nombre</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" maxlength="255" autocomplete="name" required>
                        @error('name')<p class="error">{{ $message }}</p>@enderror

                        <label for="email">Correo con el que te registraste en ZooApp</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required>
                        @error('email')<p class="error">{{ $message }}</p>@enderror

                        <label for="message">Mensaje (opcional)</label>
                        <textarea id="message" name="message" rows="3" maxlength="2000">{{ old('message') }}</textarea>
                        @error('message')<p class="error">{{ $message }}</p>@enderror

                        {{-- Trampa para bots: oculto para las personas. --}}
                        <div class="hp" aria-hidden="true">
                            <label for="website">No llenes este campo</label>
                            <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
                        </div>

                        <button type="submit">Solicitar la eliminación</button>
                    </form>
                @endif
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
