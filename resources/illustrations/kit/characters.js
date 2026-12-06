import { C, SKINS, HAIRS, BRIGHTS, INK, tint } from './palette.js';
import { rect, circle, ellipse, path, line, g, place } from './svg.js';

/**
 * Karakter anak & dewasa bergaya datar: kepala bulat, badan trapesium,
 * lengan batang + tangan bulat, kaki dua batang + sepatu gelap.
 *
 * Titik (0,0) lokal = di antara kedua kaki, di tanah. Tinggi anak ±150 unit,
 * dewasa ±215 unit; atur ukuran lewat `scale`.
 */

const CHILD = { headY: -126, headR: 23, top: -101, hem: -44, shoulder: 13, hemHalf: 26, legTop: -50, legW: 8, legGap: 4, armW: 7 };
const ADULT = { headY: -190, headR: 23, top: -165, hem: -72, shoulder: 15, hemHalf: 33, legTop: -78, legW: 10, legGap: 5, armW: 8 };

/* ------------------------------------------------------------------ kepala */

/**
 * Kepala dalam koordinat lokal (pusat 0,0, jari-jari 21). Diskalakan pemanggil.
 * hair: short | bun | pigtails | long | hijab | peci | bald
 */
export function head({ skin, hair = 'short', hairColor = INK, hijab = C.merahMuda, glasses = false, eyes = 'open', mouth = 'smile' }) {
    const parts = [];
    const isHijab = hair === 'hijab';
    const faceDy = isHijab ? 2 : 0;

    if (hair === 'pigtails') {
        parts.push(circle(-23, 4, 7.5, hairColor), circle(23, 4, 7.5, hairColor));
    }
    if (hair === 'long') {
        parts.push(path('M-23 0 C-24 -20 -12 -25 0 -25 C12 -25 24 -20 23 0 L25 30 Q0 36 -25 30 Z', hairColor));
    }

    if (isHijab) {
        parts.push(path('M-27 0 C-27 -26 -14 -30 0 -30 C14 -30 27 -26 27 0 L28 22 Q0 31 -28 22 Z', hijab));
        parts.push(ellipse(0, -1, 18.5, 20.5, tint(hijab, 0.45)));
        parts.push(ellipse(0, 3.5, 16, 17, skin));
    } else {
        parts.push(circle(0, 0, 21, skin));
    }

    if (hair === 'short' || hair === 'bun' || hair === 'pigtails' || hair === 'long' || hair === 'peci') {
        parts.push(path('M-21.6 1 C-22.5 -16 -12 -23.5 0 -23.5 C12 -23.5 22.5 -16 21.6 1 C19 -8 11 -11 3 -10 C-7 -9.5 -15 -6 -21.6 1 Z', hairColor));
    }
    if (hair === 'bun') {
        parts.push(circle(0, -26, 8.5, hairColor));
    }
    if (hair === 'peci') {
        parts.push(path('M-16.5 -14 L16.5 -14 L15.5 -26 Q0 -29 -15.5 -26 Z', INK));
    }

    // wajah
    const ey = faceDy;
    if (eyes === 'closed') {
        parts.push(path(`M-10.5 ${ey} Q-7.5 ${ey + 3} -4.5 ${ey}`, 'none', { stroke: INK, 'stroke-width': 1.8, 'stroke-linecap': 'round' }));
        parts.push(path(`M4.5 ${ey} Q7.5 ${ey + 3} 10.5 ${ey}`, 'none', { stroke: INK, 'stroke-width': 1.8, 'stroke-linecap': 'round' }));
    } else {
        parts.push(circle(-7.5, ey, 2.4, INK), circle(7.5, ey, 2.4, INK));
    }
    parts.push(ellipse(-12, ey + 7, 3.8, 2.5, C.merahMuda), ellipse(12, ey + 7, 3.8, 2.5, C.merahMuda));

    const my = ey + 9;
    if (mouth === 'smile') {
        parts.push(path(`M-5 ${my} Q0 ${my + 5} 5 ${my}`, 'none', { stroke: INK, 'stroke-width': 2, 'stroke-linecap': 'round' }));
    } else if (mouth === 'open') {
        parts.push(path(`M-5 ${my} Q0 ${my + 8} 5 ${my} Z`, C.merah));
    } else if (mouth === 'sad') {
        parts.push(path(`M-5 ${my + 4} Q0 ${my} 5 ${my + 4}`, 'none', { stroke: INK, 'stroke-width': 2, 'stroke-linecap': 'round' }));
    } else if (mouth === 'flat') {
        parts.push(line(-4.5, my + 2, 4.5, my + 2, INK, 2));
    }

    if (glasses) {
        const s = { fill: 'none', stroke: INK, 'stroke-width': 1.7 };
        parts.push(circle(-7.5, ey, 5.8, 'none', s), circle(7.5, ey, 5.8, 'none', s), line(-1.7, ey, 1.7, ey, INK, 1.7));
    }

    return parts.join('');
}

/* ------------------------------------------------------------------- badan */

function body(P, outfit, dress) {
    const s = P.shoulder;
    const hh = P.hemHalf + (dress ? 4 : 0);
    const t = P.top;
    const b = P.hem + (dress ? 6 : 0);

    return path(
        `M${-s} ${t} Q0 ${t - 3} ${s} ${t} Q${s + 6} ${t + 2} ${s + 7} ${t + 7} L${hh} ${b - 3} Q${hh} ${b} ${hh - 3} ${b} L${-hh + 3} ${b} Q${-hh} ${b} ${-hh} ${b - 3} L${-s - 7} ${t + 7} Q${-s - 6} ${t + 2} ${-s} ${t} Z`,
        outfit,
    );
}

/** Ujung tangan untuk tiap pose (relatif ke proporsi). */
function handsFor(pose, P) {
    const k = P === ADULT ? 1.35 : 1;
    const sy = P.top + 8;
    const sx = P.shoulder + 3;
    const map = {
        stand: [[-sx - 17 * k, P.hem - 12 * k], [sx + 17 * k, P.hem - 12 * k]],
        wave: [[-sx - 17 * k, P.hem - 12 * k], [sx + 16 * k, sy - 36 * k]],
        up: [[-sx - 14 * k, sy - 38 * k], [sx + 14 * k, sy - 38 * k]],
        hold: [[-9 * k, sy + 30 * k], [9 * k, sy + 30 * k]],
        point: [[-sx - 17 * k, P.hem - 12 * k], [sx + 30 * k, sy - 4 * k]],
        wide: [[-sx - 30 * k, sy - 6 * k], [sx + 30 * k, sy - 6 * k]],
        hips: [[-sx - 9 * k, sy + 22 * k], [sx + 9 * k, sy + 22 * k]],
    };

    return { shoulders: [[-sx, sy], [sx, sy]], hands: map[pose] ?? map.stand };
}

function figure(P, opts) {
    const {
        skin = SKINS[0],
        outfit = C.merah,
        legs = INK,
        shoes = INK,
        pose = 'stand',
        dress = false,
        sleeve = null,
        holding = '',
    } = opts;
    const sitting = pose === 'sit' || pose === 'sitHold';
    const armPose = pose === 'sit' ? 'sit' : pose === 'sitHold' ? 'hold' : pose;
    const dy = sitting ? -P.hem - 14 : 0;
    const parts = [];

    // kaki
    if (sitting) {
        parts.push(rect(-P.hemHalf - 4, -17, (P.hemHalf + 4) * 2, 15, legs, { rx: 7.5 }));
        parts.push(ellipse(-P.hemHalf - 2, -6, 7, 5, shoes), ellipse(P.hemHalf + 2, -6, 7, 5, shoes));
    } else {
        parts.push(rect(-P.legGap - P.legW, P.legTop, P.legW, -P.legTop - 4, legs));
        parts.push(rect(P.legGap, P.legTop, P.legW, -P.legTop - 4, legs));
        parts.push(rect(-P.legGap - P.legW - 5, -8, P.legW + 6, 8, shoes, { rx: 4 }));
        parts.push(rect(P.legGap - 1, -8, P.legW + 6, 8, shoes, { rx: 4 }));
    }

    const upper = [];
    const { shoulders, hands } =
        armPose === 'sit'
            ? { shoulders: handsFor('stand', P).shoulders, hands: [[-P.hemHalf - 9, P.hem + 4], [P.hemHalf + 9, P.hem + 4]] }
            : handsFor(armPose, P);
    const armColor = sleeve ?? outfit;
    const arms = shoulders
        .map(([x, y], i) => line(x, y, hands[i][0], hands[i][1], armColor, P.armW))
        .concat(hands.map(([x, y]) => circle(x, y, P.armW * 0.78, skin)));
    const front = armPose === 'hold' || armPose === 'hips';

    if (!front) {
        upper.push(...arms);
    }
    upper.push(body(P, outfit, dress && !sitting));
    if (front) {
        upper.push(...arms);
    }
    if (holding) {
        upper.push(g(holding, `translate(0 ${P.top + 8 + (P === ADULT ? 40 : 30)})`));
    }
    upper.push(g(head({ ...opts, skin }), `translate(0 ${P.headY}) scale(${P.headR / 21})`));

    parts.push(g(upper, `translate(0 ${dy})`));

    return parts.join('');
}

/** Anak. opts: skin, hair, hairColor, hijab, outfit, legs, pose, dress, eyes, mouth, holding (svg di titik tangan). */
export const child = (opts = {}) => figure(CHILD, opts);

/** Guru / dewasa. Sama seperti anak + glasses. */
export const adult = (opts = {}) => figure(ADULT, { dress: true, ...opts });

/** Tempatkan karakter di (x, y) dengan skala s. */
export const at = (x, y, s, svg, flip = false) => place(x, y, s, svg, flip);

/**
 * Setengah badan untuk avatar (titik 0,0 = tengah bawah gambar, lebar bahu ±110).
 * accent = warna kardigan/selempang di sisi bahu.
 */
export function bust(opts = {}) {
    const { kind = 'adult', skin = SKINS[0], outfit = C.biru, accent = null, hair = 'short' } = opts;
    const isChild = kind === 'child';
    const hs = isChild ? 2.9 : 2.55;
    const shoulderTop = isChild ? -95 : -110;
    const headY = isChild ? -165 : -175;
    const sw = isChild ? 120 : 140;
    const parts = [];

    if (accent) {
        parts.push(path(`M${-sw} 0 C${-sw} ${shoulderTop * 0.6} ${-sw * 0.62} ${shoulderTop} 0 ${shoulderTop} C${sw * 0.62} ${shoulderTop} ${sw} ${shoulderTop * 0.6} ${sw} 0 Z`, accent));
        parts.push(path(`M${-sw * 0.6} 0 C${-sw * 0.6} ${shoulderTop * 0.5} ${-sw * 0.4} ${shoulderTop + 2} 0 ${shoulderTop + 2} C${sw * 0.4} ${shoulderTop + 2} ${sw * 0.6} ${shoulderTop * 0.5} ${sw * 0.6} 0 Z`, outfit));
    } else {
        parts.push(path(`M${-sw} 0 C${-sw} ${shoulderTop * 0.6} ${-sw * 0.62} ${shoulderTop} 0 ${shoulderTop} C${sw * 0.62} ${shoulderTop} ${sw} ${shoulderTop * 0.6} ${sw} 0 Z`, outfit));
    }
    if (hair !== 'hijab') {
        parts.push(rect(-14, shoulderTop - 26, 28, 30, skin, { rx: 8 }));
        parts.push(path(`M-20 ${shoulderTop + 1} Q0 ${shoulderTop + 22} 20 ${shoulderTop + 1} Z`, skin));
    }
    parts.push(g(head({ ...opts, skin, hair }), `translate(0 ${headY}) scale(${hs})`));

    return parts.join('');
}

/** Konfigurasi karakter acak dari seed. gender: 'f' | 'm' | null (acak). */
export function randomChild(rand, overrides = {}) {
    const gender = overrides.gender ?? (rand.chance(0.5) ? 'f' : 'm');
    const hair = gender === 'f' ? rand.pick(['hijab', 'hijab', 'pigtails', 'bun', 'short']) : rand.pick(['short', 'short', 'peci']);
    const outfit = rand.pick(BRIGHTS);

    return {
        gender,
        skin: rand.pick(SKINS),
        hair,
        hairColor: rand.pick(HAIRS),
        hijab: rand.pick(BRIGHTS.filter((c) => c !== outfit)),
        outfit: hair === 'peci' && rand.chance(0.5) ? C.putih : outfit,
        dress: gender === 'f' && rand.chance(0.5),
        legs: rand.chance(0.8) ? INK : C.hijauTua,
        ...overrides,
    };
}

export function randomAdult(rand, overrides = {}) {
    const gender = overrides.gender ?? (rand.chance(0.75) ? 'f' : 'm');
    const outfit = rand.pick(BRIGHTS);

    return {
        gender,
        skin: rand.pick(SKINS),
        hair: gender === 'f' ? (rand.chance(0.85) ? 'hijab' : 'long') : rand.chance(0.3) ? 'peci' : 'short',
        hairColor: rand.pick(HAIRS),
        hijab: rand.pick(BRIGHTS.filter((c) => c !== outfit)),
        outfit,
        dress: gender === 'f',
        glasses: rand.chance(0.3),
        legs: gender === 'f' ? outfit : INK,
        ...overrides,
    };
}
