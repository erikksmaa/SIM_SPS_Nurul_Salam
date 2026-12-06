import { C, BRIGHTS, INK, tint, shade } from './palette.js';
import { rect, circle, ellipse, path, line, poly, text, g } from './svg.js';

/**
 * Properti datar. Kecuali disebut lain, (x, y) = titik tengah-bawah benda (menempel di tanah/lantai)
 * dan s = skala.
 */

const T = (x, y, s, parts) => g(parts, `translate(${x} ${y}) scale(${s})`);

/* ------------------------------------------------------------- langit */

/** Matahari berjari. (x, y) = pusat. */
export function sun(x, y, r) {
    const rays = [];
    for (let i = 0; i < 8; i++) {
        const a = (Math.PI / 4) * i + Math.PI / 8;
        rays.push(line(x + Math.cos(a) * r * 1.38, y + Math.sin(a) * r * 1.38, x + Math.cos(a) * r * 1.72, y + Math.sin(a) * r * 1.72, C.kuning, r * 0.16));
    }

    return g([...rays, circle(x, y, r, C.kuning)]);
}

/** Awan putih. (x, y) = kiri-bawah. */
export const cloud = (x, y, s = 1) =>
    T(x, y, s, [circle(26, -20, 20, C.putih), circle(52, -30, 26, C.putih), circle(80, -18, 18, C.putih), rect(8, -20, 88, 20, C.putih, { rx: 10 })]);

/** Bulan sabit. (x, y) = pusat; bg = warna langit untuk "memotong". */
export const moon = (x, y, r, bg) => g([circle(x, y, r, C.kuning), circle(x + r * 0.42, y - r * 0.22, r * 0.86, bg)]);

/** Bintang 4 sudut. (x, y) = pusat. */
export function star(x, y, r, fill = C.kuning) {
    const k = r * 0.28;

    return path(`M${x} ${y - r} Q${x + k} ${y - k} ${x + r} ${y} Q${x + k} ${y + k} ${x} ${y + r} Q${x - k} ${y + k} ${x - r} ${y} Q${x - k} ${y - k} ${x} ${y - r} Z`, fill);
}

/** Bendera segitiga pada tali melengkung dari (x1,y1) ke (x2,y2). */
export function bunting(x1, y1, x2, y2, { sag = 40, count = 12, size = 30, colors = [C.merah, C.kuning, C.biru, C.hijau, C.ungu, C.oranye] } = {}) {
    const cx = (x1 + x2) / 2;
    const cy = Math.max(y1, y2) + sag;
    const at = (t) => [
        (1 - t) ** 2 * x1 + 2 * (1 - t) * t * cx + t ** 2 * x2,
        (1 - t) ** 2 * y1 + 2 * (1 - t) * t * cy + t ** 2 * y2,
    ];
    const parts = [path(`M${x1} ${y1} Q${cx} ${cy} ${x2} ${y2}`, 'none', { stroke: shade(C.kayu, 0.2), 'stroke-width': 2.5 })];
    for (let i = 0; i < count; i++) {
        const t = (i + 0.5) / count;
        const [px, py] = at(t);
        parts.push(poly([[px - size / 2, py], [px + size / 2, py], [px, py + size * 1.15]], colors[i % colors.length]));
    }

    return g(parts);
}

/* ------------------------------------------------------------- alam */

export const tree = (x, y, s = 1, { leaf = C.hijau, light = C.sage } = {}) =>
    T(x, y, s, [rect(-6, -48, 12, 48, C.kayu, { rx: 3 }), circle(0, -78, 40, leaf), circle(-12, -92, 15, light)]);

export const bush = (x, y, s = 1, color = C.hijau) => T(x, y, s, [circle(-22, -14, 18, color), circle(0, -22, 24, color), circle(24, -14, 18, color), rect(-40, -14, 82, 14, color)]);

export const flower = (x, y, s = 1, color = C.merah) =>
    T(x, y, s, [line(0, 0, 0, -22, C.hijau, 3), circle(-6, -26, 5, color), circle(6, -26, 5, color), circle(0, -32, 5, color), circle(0, -20, 5, color), circle(0, -26, 4, C.kuning)]);

export const grassTuft = (x, y, s = 1, color = C.hijau) => T(x, y, s, [path('M-10 0 Q-8 -14 -4 -18 Q-3 -8 0 0 Q2 -16 6 -20 Q5 -8 10 0 Z', color)]);

/* ------------------------------------------------------------- bermain */

export function ball(x, y, r, color = C.merah) {
    return g([
        circle(x, y - r, r, color),
        path(`M${x - r} ${y - r} Q${x} ${y - r * 0.4} ${x + r} ${y - r}`, 'none', { stroke: C.putih, 'stroke-width': r * 0.18 }),
        path(`M${x} ${y - r * 2} Q${x - r * 0.5} ${y - r} ${x} ${y}`, 'none', { stroke: C.putih, 'stroke-width': r * 0.18 }),
    ]);
}

export const cone = (x, y, s = 1) => T(x, y, s, [poly([[-10, -4], [10, -4], [2, -30], [-2, -30]], C.oranye), rect(-14, -6, 28, 6, C.oranye, { rx: 2 }), rect(-6, -18, 12, 4, C.putih)]);

export function hoop(x, y, rx, color) {
    return ellipse(x, y, rx, rx * 0.28, 'none', { stroke: color, 'stroke-width': rx * 0.14 });
}

export function slide(x, y, s = 1) {
    return T(x, y, s, [
        rect(-60, -150, 8, 150, C.biru),
        rect(-20, -150, 8, 150, C.biru),
        ...[0, 1, 2, 3].map((i) => rect(-56, -120 + i * 32, 40, 7, C.biru)),
        rect(-64, -156, 56, 10, C.merah, { rx: 4 }),
        path('M-14 -150 L-2 -150 L90 -6 L76 -6 Z', C.kuning),
        rect(70, -10, 30, 10, C.kuning, { rx: 4 }),
    ]);
}

export function swing(x, y, s = 1, seat = C.merah) {
    return T(x, y, s, [
        path('M-60 0 L-46 -150 L-38 -150 L-50 0 Z', C.ungu),
        path('M60 0 L46 -150 L38 -150 L50 0 Z', C.ungu),
        rect(-52, -156, 104, 10, C.ungu, { rx: 5 }),
        line(-16, -148, -16, -46, INK, 2.5),
        line(16, -148, 16, -46, INK, 2.5),
        rect(-24, -48, 48, 9, seat, { rx: 4 }),
    ]);
}

export function seesaw(x, y, s = 1) {
    return T(x, y, s, [
        poly([[-14, 0], [14, 0], [0, -28]], C.hijau),
        g([rect(-90, -6, 180, 10, C.oranye, { rx: 5 }), rect(-84, -26, 6, 22, C.merah, { rx: 3 }), rect(78, -26, 6, 22, C.merah, { rx: 3 })], 'translate(0 -30) rotate(-9)'),
    ]);
}

export function sandbox(x, y, w) {
    return g([ellipse(x, y, w / 2, w * 0.1, tint(C.kuning, 0.45)), path(`M${x - 18} ${y - 4} L${x + 2} ${y - 4} L${x - 4} ${y - 22} L${x - 12} ${y - 22} Z`, C.biru), rect(x + 30, y - 10, 22, 10, C.merah, { rx: 3 })]);
}

/* ------------------------------------------------------------- dalam ruang */

/** Rak buku warna-warni. (x,y) = kiri-bawah. */
export function bookshelf(x, y, w, h, rand, { rows = 3 } = {}) {
    const frame = C.kayu;
    const inner = shade(C.kayu, 0.25);
    const f = 10;
    const parts = [rect(x, y - h, w, h, frame, { rx: 6 }), rect(x + f, y - h + f, w - f * 2, h - f * 2, inner, { rx: 2 })];
    const rowH = (h - f * 2) / rows;
    for (let r = 0; r < rows; r++) {
        const base = y - h + f + rowH * (r + 1);
        let bx = x + f + 4;
        while (bx < x + w - f - 14) {
            const bw = rand.range(10, 16);
            const bh = rowH * rand.range(0.58, 0.82);
            if (bx + bw > x + w - f - 4) {
                break;
            }
            parts.push(rect(bx, base - bh - 6, bw, bh, rand.pick(BRIGHTS), { rx: 1.5 }));
            bx += bw + rand.range(1.5, 4);
            if (rand.chance(0.08)) {
                bx += 12;
            }
        }
        if (r < rows - 1) {
            parts.push(rect(x + f, base - 6, w - f * 2, 6, frame));
        }
    }

    return g(parts);
}

/** Karpet oval. (x,y) = pusat. */
export const rug = (x, y, rx, ry, color = tint(C.ungu, 0.7)) => ellipse(x, y, rx, ry, color);

export const plant = (x, y, s = 1, pot = C.oranye) =>
    T(x, y, s, [
        ellipse(-14, -50, 12, 22, C.hijau, { transform: 'rotate(-25 -14 -50)' }),
        ellipse(14, -52, 12, 22, C.sage, { transform: 'rotate(25 14 -52)' }),
        ellipse(0, -62, 12, 26, C.hijau),
        path('M-20 -30 L20 -30 L15 0 L-15 0 Z', pot),
        rect(-23, -34, 46, 8, shade(pot, 0.12), { rx: 3 }),
    ]);

/** Pouf / bean bag. */
export const beanbag = (x, y, s = 1, color = C.merahMuda) => T(x, y, s, [path('M-60 0 C-66 -40 -40 -60 -6 -58 C34 -56 64 -40 60 0 Z', color), ellipse(-10, -40, 26, 8, tint(color, 0.35))]);

/** Balok susun; letters = ['A','B','C'] untuk balok huruf. (x,y) = kiri-bawah. */
export function blockStack(x, y, size, colors, letters = []) {
    return g(
        colors.map((c, i) =>
            g([
                rect(x, y - size * (i + 1), size, size, c, { rx: size * 0.12 }),
                letters[i] ? text(x + size / 2, y - size * (i + 0.5) + size * 0.04, letters[i], size * 0.6, C.putih) : '',
            ]),
        ),
    );
}

/** Balok segitiga (atap). (x,y) = kiri-bawah. */
export const triBlock = (x, y, w, color = C.merah) => poly([[x, y], [x + w, y], [x + w / 2, y - w * 0.6]], color);

export function table(x, y, w, s = 1, top = C.kuning, legs = C.kayu) {
    const h = 56 * s;

    return g([rect(x - w / 2, y - h, w, 10 * s, top, { rx: 4 * s }), rect(x - w / 2 + 10 * s, y - h + 8 * s, 8 * s, h - 8 * s, legs), rect(x + w / 2 - 18 * s, y - h + 8 * s, 8 * s, h - 8 * s, legs)]);
}

export function chair(x, y, s = 1, color = C.biru) {
    return T(x, y, s, [rect(-16, -34, 32, 7, color, { rx: 3 }), rect(-14, -28, 6, 28, color), rect(8, -28, 6, 28, color), rect(8, -64, 6, 34, color), rect(-2, -66, 18, 8, color, { rx: 3 })]);
}

/** Papan tulis hijau tua berbingkai kayu. (x,y) = kiri-atas. */
export function blackboard(x, y, w, h, writing = []) {
    const parts = [rect(x, y, w, h, C.kayu, { rx: 8 }), rect(x + 10, y + 10, w - 20, h - 20, C.hijauTua, { rx: 4 })];
    writing.forEach(([tx, ty, value, size, color]) => parts.push(text(x + tx, y + ty, value, size, color ?? C.putih)));
    parts.push(rect(x + w * 0.2, y + h - 6, w * 0.6, 8, shade(C.kayu, 0.15), { rx: 3 }));

    return g(parts);
}

/** Bingkai gambar karya anak di dinding. (x,y) = kiri-atas. */
export function frame(x, y, w, h, kind = 'sun', color = C.merah) {
    const parts = [rect(x, y, w, h, C.kayu, { rx: 4 }), rect(x + 6, y + 6, w - 12, h - 12, C.putih)];
    if (kind === 'sun') {
        parts.push(circle(x + w * 0.5, y + h * 0.45, Math.min(w, h) * 0.18, C.kuning));
        parts.push(rect(x + 6, y + h * 0.72, w - 12, h * 0.28 - 6, C.sage));
    } else if (kind === 'house') {
        parts.push(rect(x + w * 0.32, y + h * 0.45, w * 0.36, h * 0.35, color));
        parts.push(poly([[x + w * 0.25, y + h * 0.47], [x + w * 0.75, y + h * 0.47], [x + w * 0.5, y + h * 0.22]], C.kayu));
    } else {
        parts.push(circle(x + w * 0.35, y + h * 0.5, Math.min(w, h) * 0.14, color));
        parts.push(circle(x + w * 0.62, y + h * 0.42, Math.min(w, h) * 0.11, C.biru));
    }

    return g(parts);
}

/** Jam dinding. (x,y) = pusat. */
export const clock = (x, y, r) => g([circle(x, y, r, C.putih), circle(x, y, r * 0.84, tint(C.kuning, 0.6)), line(x, y, x, y - r * 0.55, INK, r * 0.1), line(x, y, x + r * 0.4, y, INK, r * 0.1), circle(x, y, r * 0.1, INK)]);

/** Tempat tidur anak. (x,y) = kiri-bawah. Mengembalikan { back, front, pillow:[px,py] } agar kepala bisa diletakkan di antaranya. */
export function bed(x, y, w, { frameColor = C.kayu, blanket = C.merahMuda, sheet = C.putih } = {}) {
    const h = w * 0.36;
    const back = g([
        rect(x, y - h * 1.35, w * 0.06, h * 1.35, frameColor, { rx: 6 }),
        rect(x + w * 0.04, y - h * 0.62, w * 0.94, h * 0.3, sheet, { rx: 8 }),
        ellipse(x + w * 0.2, y - h * 0.68, w * 0.12, h * 0.15, C.putih),
    ]);
    const blanketPath = `M${x + w * 0.3} ${y - h * 0.5} Q${x + w * 0.55} ${y - h * 0.86} ${x + w * 0.95} ${y - h * 0.62} L${x + w * 0.98} ${y - h * 0.3} L${x + w * 0.3} ${y - h * 0.3} Z`;
    const dots = [];
    for (let i = 0; i < 6; i++) {
        dots.push(circle(x + w * (0.42 + i * 0.09), y - h * (0.45 + (i % 2) * 0.08), w * 0.012, tint(blanket, 0.55)));
    }
    const front = g([
        path(blanketPath, blanket),
        ...dots,
        rect(x + w * 0.02, y - h * 0.34, w * 0.98, h * 0.18, frameColor, { rx: 6 }),
        rect(x + w * 0.04, y - h * 0.2, w * 0.04, h * 0.2, frameColor),
        rect(x + w * 0.92, y - h * 0.2, w * 0.04, h * 0.2, frameColor),
        rect(x + w * 0.94, y - h * 0.82, w * 0.06, h * 0.82, frameColor, { rx: 6 }),
    ]);

    return { back, front, pillow: [x + w * 0.2, y - h * 0.8] };
}

/** Meja kecil + lampu tidur. (x,y) = tengah-bawah meja. glow = lingkaran cahaya transparan. */
export function nightLamp(x, y, s = 1) {
    return T(x, y, s, [
        rect(-34, -56, 68, 56, C.kayu, { rx: 6 }),
        rect(-26, -40, 52, 6, shade(C.kayu, 0.2), { rx: 3 }),
        rect(-4, -96, 8, 40, C.putih),
        ellipse(0, -56, 16, 4, C.putih),
        path('M-26 -96 L26 -96 L16 -134 L-16 -134 Z', C.kuning),
    ]);
}

/** Buku terbuka yang dipegang (koordinat di titik tangan). */
export const openBook = (color = C.biru) => g([path('M-20 -4 L0 0 L0 -26 L-20 -30 Z', color), path('M20 -4 L0 0 L0 -26 L20 -30 Z', shade(color, 0.15)), path('M-16 -8 L-2 -5 L-2 -24 L-16 -27 Z', C.putih), path('M16 -8 L2 -5 L2 -24 L16 -27 Z', C.putih)]);

/** Boneka beruang kecil (dipegang / di kasur). */
export const teddy = (color = C.kayu) => g([circle(-9, -30, 6, color), circle(9, -30, 6, color), circle(0, -22, 12, color), circle(0, -2, 14, color), circle(-4, -24, 1.6, INK), circle(4, -24, 1.6, INK), ellipse(0, -18, 4, 3, shade(color, 0.3))]);
