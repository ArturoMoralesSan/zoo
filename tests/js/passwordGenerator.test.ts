import { describe, expect, it } from 'vitest';
import {
    generatePassword,
    PASSWORD_GROUPS,
    PASSWORD_LENGTH,
    PASSWORD_MIN_LENGTH,
    secureRandomInt,
} from '../../resources/js/lib/passwordGenerator';

const ALL = Object.values(PASSWORD_GROUPS).join('');

describe('generatePassword', () => {
    it('usa 12 caracteres por defecto', () => {
        expect(generatePassword()).toHaveLength(PASSWORD_LENGTH);
    });

    it('nunca baja del mínimo de producción', () => {
        expect(generatePassword(4)).toHaveLength(PASSWORD_MIN_LENGTH);
        expect(PASSWORD_LENGTH).toBe(12);
        expect(generatePassword(24)).toHaveLength(24);
    });

    it('siempre incluye cada grupo y solo caracteres permitidos', () => {
        for (let i = 0; i < 500; i++) {
            const password = generatePassword();

            for (const group of Object.values(PASSWORD_GROUPS)) {
                expect([...password].some((c) => group.includes(c))).toBe(true);
            }

            expect([...password].every((c) => ALL.includes(c))).toBe(true);
        }
    });

    it('excluye caracteres que se confunden', () => {
        expect(ALL).not.toMatch(/[lI1O0]/);
    });

    it('no repite contraseñas', () => {
        const passwords = new Set(
            Array.from({ length: 200 }, () => generatePassword()),
        );

        expect(passwords.size).toBe(200);
    });
});

describe('secureRandomInt', () => {
    it('queda dentro del rango', () => {
        for (let i = 0; i < 1000; i++) {
            const value = secureRandomInt(7);

            expect(value).toBeGreaterThanOrEqual(0);
            expect(value).toBeLessThan(7);
        }
    });
});
