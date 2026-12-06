export * from './palette.js';
export * from './random.js';
export * from './svg.js';
export * from './backgrounds.js';
export * from './characters.js';
export * from './props.js';

/** Ukuran keluaran standar (lihat tabel di build.js). */
export const SIZES = {
    card: [1200, 750],
    gallery: [1600, 1200],
    avatar: [600, 600],
    profile: [900, 675],
    hero: [1200, 900],
    cover: [1600, 900],
    logo: [600, 200],
};

/**
 * Daftarkan adegan: scene(name, { category, size, render(ctx) }).
 * ctx = { w, h, rand } — rand sudah di-seed dari `category/name` (atau opts.seed).
 */
export function scene(name, { category, size = 'card', seed, render }) {
    const [w, h] = Array.isArray(size) ? size : SIZES[size];

    return { name, category, w, h, seed: seed ?? `${category}/${name}`, render };
}
