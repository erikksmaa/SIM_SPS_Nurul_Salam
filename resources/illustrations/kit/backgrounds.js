import { C, tint, shade, mix } from './palette.js';
import { rect, circle, path, g, wavePath } from './svg.js';

/**
 * Latar belakang. Semua fungsi menerima (w, h, opts) dan mengembalikan
 * { svg, horizon } — horizon = garis tanah/lantai dalam piksel.
 */

/** Luar ruang: langit biru muda + bukit sage bergelombang 2 lapis. */
export function outdoor(w, h, { horizon = 0.7, rand, far = C.hijauMuda, near = C.sage } = {}) {
    const base = h * horizon;
    const p1 = rand ? rand.range(0, Math.PI * 2) : 0.6;
    const p2 = rand ? rand.range(0, Math.PI * 2) : 2.2;

    return {
        horizon: base,
        svg: [
            rect(0, 0, w, h, C.langit),
            path(wavePath(w, h, base - h * 0.06, h * 0.035, 1.3, p1), far),
            path(wavePath(w, h, base, h * 0.025, 0.9, p2), near),
        ].join(''),
    };
}

/** Dalam ruang: dinding pucat + lantai cokelat muda + plint tipis. */
export function indoor(w, h, { horizon = 0.7, wall = C.krem, floor = tint(C.kayu, 0.68) } = {}) {
    const base = h * horizon;

    return {
        horizon: base,
        svg: [
            rect(0, 0, w, h, wall),
            rect(0, base, w, h - base, floor),
            rect(0, base - h * 0.012, w, h * 0.012, tint(C.kayu, 0.25)),
        ].join(''),
    };
}

/** Warna-warna malam: biru tua dari palet biru yang digelapkan. */
export const NIGHT = {
    sky: shade(mix(C.biru, C.ungu, 0.35), 0.55),
    wall: shade(mix(C.biru, C.ungu, 0.25), 0.4),
    floor: shade(C.kayu, 0.45),
};

/** Malam: langit biru tua + bukit hijau tua. */
export function night(w, h, { horizon = 0.74, rand } = {}) {
    const base = h * horizon;
    const p = rand ? rand.range(0, Math.PI * 2) : 1;

    return {
        horizon: base,
        svg: [
            rect(0, 0, w, h, NIGHT.sky),
            path(wavePath(w, h, base - h * 0.05, h * 0.03, 1.2, p), C.hijau),
            path(wavePath(w, h, base, h * 0.02, 0.8, p + 2), C.hijauTua),
        ].join(''),
    };
}

/** Latar polos pastel + lingkaran dekoratif (untuk avatar & kartu guru). */
export function pastel(w, h, { color = C.krem, rand } = {}) {
    const big = Math.max(w, h);
    const r = rand ?? { range: (a, b) => (a + b) / 2 };

    return {
        horizon: h,
        svg: [
            rect(0, 0, w, h, color),
            circle(w * r.range(0.74, 0.86), h * r.range(0.12, 0.22), big * 0.24, C.putih, { 'fill-opacity': 0.45 }),
            circle(w * r.range(0.04, 0.14), h * r.range(0.86, 0.96), big * 0.2, C.putih, { 'fill-opacity': 0.4 }),
        ].join(''),
    };
}

/** Pemilih latar berdasarkan nama: background('outdoor' | 'indoor' | 'night' | 'pastel', w, h, opts). */
export function background(type, w, h, opts = {}) {
    const map = { outdoor, indoor, night, pastel };

    return (map[type] ?? outdoor)(w, h, opts);
}

/** Jendela kotak dengan bukit kecil & matahari di dalamnya. */
export function windowFrame(x, y, w, h, { nightSky = false } = {}) {
    const f = Math.max(6, w * 0.05);
    const inner = [
        rect(x + f, y + f, w - f * 2, h - f * 2, nightSky ? NIGHT.sky : C.langit),
        path(wavePath(w - f * 2, h - f * 2, (h - f * 2) * 0.68, (h - f * 2) * 0.06, 1, 1.5), nightSky ? C.hijauTua : C.sage, {
            transform: `translate(${x + f} ${y + f})`,
        }),
        circle(x + w * 0.7, y + h * 0.3, w * 0.07, C.kuning),
    ];

    return g([
        rect(x, y, w, h, C.putih, { rx: f * 0.6 }),
        ...inner,
        rect(x + w / 2 - f / 2, y, f, h, C.putih),
        rect(x, y + h / 2 - f / 2, w, f, C.putih),
    ]);
}

/** Lantai bertegel / dinding bertegel kotak (toilet, UKS). */
export function tiles(x, y, w, h, size, a, b) {
    const parts = [rect(x, y, w, h, a)];
    for (let i = 0; i * size < w; i++) {
        for (let j = 0; j * size < h; j++) {
            if ((i + j) % 2 === 0) {
                parts.push(rect(x + i * size, y + j * size, Math.min(size, w - i * size), Math.min(size, h - j * size), b));
            }
        }
    }

    return g(parts);
}
