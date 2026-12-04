/**
 * Utilidades del campo de tamaño del modelo 3D (siempre en metros).
 */

/**
 * Texturas del modelo escalado (config('glb.textures')).
 */
export interface GlbTextureProfile {
    maxSize: number;
    quality: number;
}

export interface GlbSizeConfig {
    minHeight: number;
    maxHeight: number;
    // Altura máxima sobre el suelo (m).
    maxAltitude: number;
    supportedExtensions: string[];
    textures: GlbTextureProfile;
}

/*
 * Medidas rápidas (m): cubren los tamaños más comunes de los animales del
 * zoológico, de reptiles y aves pequeñas hasta bisontes o dromedarios.
 */
export const QUICK_HEIGHTS = [0.25, 0.5, 1, 1.5, 2] as const;

/*
 * Avisos de tamaño sospechoso (no bloquean el guardado).
 */
export const SUSPICIOUS_ORIGINAL_HEIGHT = 20;
export const EXTREME_FACTOR_MAX = 100;
export const EXTREME_FACTOR_MIN = 0.01;

/*
 * Convierte lo que escribe el usuario ("1", "1.5", "1,5", "0.05") en número.
 * Admite punto o coma decimal y como máximo 2 decimales; null si no es válido.
 */
export const parseMeters = (
    value: string | number | null | undefined,
): number | null => {
    if (value === null || value === undefined) {
        return null;
    }

    const text = String(value).trim().replace(',', '.');

    if (!/^\d+(\.\d{1,2})?$|^\.\d{1,2}$/.test(text)) {
        return null;
    }

    const number = Number(text);

    return Number.isFinite(number) ? number : null;
};

export const roundMeters = (value: number): number =>
    Math.round(value * 100) / 100;

export const clampMeters = (value: number, config: GlbSizeConfig): number =>
    Math.min(config.maxHeight, Math.max(config.minHeight, roundMeters(value)));

/*
 * Paso de los botones −/+: 0.1 m, o 0.01 m por debajo de 0.5 m.
 */
export const stepMeters = (
    value: number | null,
    direction: 1 | -1,
    config: GlbSizeConfig,
): number => {
    const current = value ?? 0;
    const step =
        current < 0.5 || (direction === -1 && current <= 0.5) ? 0.01 : 0.1;

    return clampMeters(current + step * direction, config);
};

export const isHeightInRange = (
    value: number | null,
    config: GlbSizeConfig,
): boolean =>
    value !== null && value >= config.minHeight && value <= config.maxHeight;

export const formatMeters = (value: number | null | undefined): string =>
    value === null || value === undefined || !Number.isFinite(value)
        ? '—'
        : `${value.toFixed(2)} m`;

export const formatBytes = (bytes: number | null | undefined): string =>
    bytes === null || bytes === undefined || !Number.isFinite(bytes)
        ? '—'
        : bytes >= 1048576
          ? `${(bytes / 1048576).toFixed(2)} MB`
          : `${Math.max(1, Math.round(bytes / 1024))} KB`;

export const formatFactor = (factor: number | null): string => {
    if (factor === null || !Number.isFinite(factor)) {
        return '—';
    }

    const digits = factor >= 100 ? 0 : factor >= 10 ? 1 : factor >= 0.1 ? 2 : 4;

    return `×${factor.toFixed(digits)}`;
};

export const heightRangeMessage = (config: GlbSizeConfig): string =>
    `Ingresa una medida entre ${config.minHeight} y ${config.maxHeight} m`;
