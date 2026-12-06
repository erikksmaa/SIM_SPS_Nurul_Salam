/**
 * Palet resmi ilustrasi dummy. Hanya warna ini (+ putih) yang dipakai;
 * permukaan pucat dibuat dengan tint() / shade() dari warna palet yang sama.
 */
export const C = {
    hijauTua: '#294931',
    hijau: '#3D6646',
    sage: '#8FAF8B',
    hijauMuda: '#DCE8D8',
    kuning: '#FFC233',
    krem: '#FFF4D6',
    oranye: '#F5A524',
    merah: '#E5534B',
    merahMuda: '#F7A8B8',
    ungu: '#7C5CFF',
    biru: '#4BA3F0',
    langit: '#DCEBFA',
    kayu: '#B9774A',
    putih: '#FFFFFF',
    rambutHitam: '#2B2420',
    rambutCokelat: '#5A3A22',
};

export const SKINS = ['#F6D2B8', '#E8B48F', '#C68A5E', '#8D5A3B'];
export const HAIRS = [C.rambutHitam, C.rambutCokelat];

/** Warna baju / hijab / benda yang cerah. */
export const BRIGHTS = [C.merah, C.biru, C.kuning, C.ungu, C.oranye, C.merahMuda, C.hijau, C.sage];

/** Dipakai untuk huruf/garis gelap (mata, senyum, sepatu). */
export const INK = C.rambutHitam;

function toRgb(hex) {
    const n = parseInt(hex.slice(1), 16);
    return [(n >> 16) & 255, (n >> 8) & 255, n & 255];
}

function toHex([r, g, b]) {
    return '#' + [r, g, b].map((v) => Math.round(v).toString(16).padStart(2, '0')).join('').toUpperCase();
}

/** Campur dua warna; amount 0 = a, 1 = b. */
export function mix(a, b, amount) {
    const x = toRgb(a);
    const y = toRgb(b);
    return toHex(x.map((v, i) => v + (y[i] - v) * amount));
}

/** Versi pucat (dicampur putih). */
export const tint = (hex, amount) => mix(hex, C.putih, amount);

/** Versi gelap (dicampur hitam rambut agar tetap hangat). */
export const shade = (hex, amount) => mix(hex, C.rambutHitam, amount);
