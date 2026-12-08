// Contraseñas seguras generadas en el navegador. Nunca se envían al servidor
// hasta que el formulario se guarda.
//
// Sin caracteres que se confunden al dictarlas o copiarlas a mano (l, I, 1,
// O, 0) y con al menos una minúscula, una mayúscula, un número y un símbolo,
// así que cumplen Password::defaults() de producción (AppServiceProvider:
// mínimo 12, mayúsculas y minúsculas, números y símbolos).

export const PASSWORD_GROUPS = {
    lower: 'abcdefghijkmnopqrstuvwxyz',
    upper: 'ABCDEFGHJKLMNPQRSTUVWXYZ',
    digits: '23456789',
    symbols: '!@#$%&*?-_=+',
} as const;

export const PASSWORD_LENGTH = 12;
export const PASSWORD_MIN_LENGTH = 12;

const ALL = Object.values(PASSWORD_GROUPS).join('');

/**
 * Entero uniforme en [0, max) con crypto.getRandomValues. Descarta los valores
 * del último tramo incompleto para que el módulo no favorezca a ningún carácter.
 */
export function secureRandomInt(max: number): number {
    const limit = Math.floor(0x1_0000_0000 / max) * max;
    const buffer = new Uint32Array(1);

    do {
        crypto.getRandomValues(buffer);
    } while (buffer[0] >= limit);

    return buffer[0] % max;
}

const pick = (chars: string) => chars[secureRandomInt(chars.length)];

export function generatePassword(length: number = PASSWORD_LENGTH): string {
    const size = Math.max(Math.floor(length), PASSWORD_MIN_LENGTH);

    // Uno de cada grupo y el resto de todos; luego se barajan para que los
    // obligatorios no queden siempre al principio.
    const chars = Object.values(PASSWORD_GROUPS).map(pick);

    while (chars.length < size) {
        chars.push(pick(ALL));
    }

    for (let i = chars.length - 1; i > 0; i--) {
        const j = secureRandomInt(i + 1);
        [chars[i], chars[j]] = [chars[j], chars[i]];
    }

    return chars.join('');
}
