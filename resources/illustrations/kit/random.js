/**
 * Pembangkit acak ber-seed (mulberry32) agar setiap gambar identik setiap kali dibuat ulang.
 */
export function mulberry32(seed) {
    let a = seed >>> 0;

    return function next() {
        a = (a + 0x6d2b79f5) >>> 0;
        let t = a;
        t = Math.imul(t ^ (t >>> 15), t | 1);
        t ^= t + Math.imul(t ^ (t >>> 7), t | 61);

        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}

/** Ubah teks (mis. nama adegan) menjadi seed angka yang stabil. */
export function seedFrom(text) {
    let h = 2166136261;
    for (const ch of String(text)) {
        h ^= ch.codePointAt(0);
        h = Math.imul(h, 16777619);
    }

    return h >>> 0;
}

/** Bungkus mulberry32 dengan helper yang sering dipakai. */
export function rng(seed) {
    const next = mulberry32(typeof seed === 'number' ? seed : seedFrom(seed));

    const api = {
        next,
        range: (min, max) => min + (max - min) * next(),
        int: (min, max) => Math.floor(min + (max - min + 1) * next()),
        pick: (list) => list[Math.floor(next() * list.length)],
        chance: (p) => next() < p,
        shuffle: (list) => {
            const copy = [...list];
            for (let i = copy.length - 1; i > 0; i--) {
                const j = Math.floor(next() * (i + 1));
                [copy[i], copy[j]] = [copy[j], copy[i]];
            }

            return copy;
        },
        /** Ambil n warna berbeda dari daftar. */
        distinct: (list, n) => api.shuffle(list).slice(0, n),
    };

    return api;
}
