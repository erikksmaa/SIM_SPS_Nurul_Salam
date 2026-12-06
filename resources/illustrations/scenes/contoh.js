import {
    C,
    SKINS,
    BRIGHTS,
    INK,
    tint,
    scene,
    svgDoc,
    rect,
    circle,
    g,
    outdoor,
    indoor,
    pastel,
    NIGHT,
    windowFrame,
    child,
    adult,
    at,
    bust,
    randomChild,
    randomAdult,
    sun,
    cloud,
    moon,
    star,
    bunting,
    tree,
    bush,
    flower,
    grassTuft,
    cone,
    hoop,
    ball,
    bookshelf,
    rug,
    plant,
    beanbag,
    blockStack,
    triBlock,
    frame,
    clock,
    bed,
    nightLamp,
    openBook,
    teddy,
    head,
} from '../kit/index.js';

/**
 * Tahap 1 — enam adegan contoh untuk persetujuan gaya + lembar variasi karakter.
 */
export default [
    /* 1. Luar ruang — senam pagi di halaman */
    scene('senam-pagi', {
        category: 'contoh',
        render: ({ w, h, rand }) => {
            const bg = outdoor(w, h, { horizon: 0.7, rand });
            const ground = bg.horizon;
            const kids = [
                [215, 'up', { gender: 'f', hair: 'hijab', hijab: C.ungu, outfit: C.kuning, skin: SKINS[1] }],
                [405, 'up', { gender: 'm', hair: 'short', outfit: C.merah, skin: SKINS[2] }],
                [800, 'wave', { gender: 'm', hair: 'peci', outfit: C.putih, skin: SKINS[0], legs: C.hijauTua }],
                [985, 'up', { gender: 'f', hair: 'pigtails', outfit: C.merahMuda, dress: true, skin: SKINS[3] }],
            ];

            return svgDoc(w, h, [
                bg.svg,
                sun(1045, 140, 44),
                cloud(110, 210, 1.1),
                cloud(700, 190, 0.8),
                bunting(-10, 30, w + 10, 30, { sag: 60, count: 16, size: 32 }),
                tree(70, ground + 30, 1.3),
                tree(1140, ground + 10, 1.05, { leaf: C.hijauTua }),
                bush(1040, ground + 12, 0.9),
                at(600, ground + 100, 1.62, adult({ hair: 'hijab', hijab: C.biru, outfit: C.hijau, legs: C.hijau, skin: SKINS[0], pose: 'up' })),
                ...kids.map(([x, pose, o], i) => at(x, h - 34 - (i % 2) * 8, 1.78, child({ ...randomChild(rand, o), pose }))),
                cone(90, h - 26, 1.3),
                cone(1120, h - 22, 1.3),
                hoop(560, h - 22, 50, C.biru),
                hoop(668, h - 28, 42, C.oranye),
                ...[60, 330, 690, 880, 1150].map((x, i) => flower(x, h - 8, 0.9, BRIGHTS[i])),
                ...[200, 560, 1000].map((x) => grassTuft(x, ground + 40, 1.2)),
            ], 'Senam pagi di halaman');
        },
    }),

    /* 2. Dalam ruang — sentra balok bersama guru */
    scene('sentra-balok', {
        category: 'contoh',
        render: ({ w, h, rand }) => {
            const bg = indoor(w, h, { horizon: 0.64 });
            const floor = bg.horizon;

            return svgDoc(w, h, [
                bg.svg,
                windowFrame(860, 70, 210, 170),
                frame(120, 80, 110, 90, 'house', C.biru),
                frame(260, 100, 90, 76, 'sun'),
                clock(560, 110, 34),
                bunting(420, 40, 760, 40, { sag: 26, count: 7, size: 22 }),
                rug(610, floor + 175, 520, 82, tint(C.ungu, 0.72)),
                at(190, h - 26, 1.62, adult({ hair: 'hijab', hijab: C.oranye, outfit: C.hijau, legs: C.hijau, skin: SKINS[1], pose: 'wave', glasses: true })),
                blockStack(520, floor + 180, 56, [C.merah, C.biru, C.kuning], ['A', 'B', 'C']),
                blockStack(586, floor + 180, 56, [C.hijau, C.ungu], ['1', '2']),
                triBlock(586, floor + 68, 56, C.oranye),
                blockStack(652, floor + 180, 56, [C.biru, C.merah, C.kuning, C.hijau]),
                at(400, h - 30, 1.65, child({ ...randomChild(rand, { gender: 'm', hair: 'short', outfit: C.biru, skin: SKINS[3] }), pose: 'sit' })),
                at(820, h - 34, 1.65, child({ ...randomChild(rand, { gender: 'f', hair: 'hijab', hijab: C.merahMuda, outfit: C.ungu, skin: SKINS[0] }), pose: 'sit' })),
                at(1010, h - 22, 1.7, child({ ...randomChild(rand, { gender: 'f', hair: 'bun', outfit: C.kuning, skin: SKINS[2] }), pose: 'hold', holding: blockStack(-18, 2, 36, [C.merah], ['3']) })),
                plant(1135, floor + 40, 1.3, C.biru),
            ], 'Sentra balok di kelas');
        },
    }),

    /* 3. Malam — anak tidur dengan jendela bulan & bintang */
    scene('tidur-malam', {
        category: 'contoh',
        render: ({ w, h, rand }) => {
            const floorY = h * 0.78;
            const b = bed(380, h * 0.86, 560, { blanket: C.ungu });
            const stars = [];
            for (let i = 0; i < 9; i++) {
                stars.push(star(rand.range(620, 1100), rand.range(70, 300), rand.range(5, 11), i % 3 === 0 ? C.putih : C.kuning));
            }
            for (let i = 0; i < 6; i++) {
                stars.push(star(rand.range(40, 520), rand.range(40, 220), rand.range(4, 8), C.kuning));
            }

            return svgDoc(w, h, [
                rect(0, 0, w, h, NIGHT.wall),
                rect(0, floorY, w, h - floorY, NIGHT.floor),
                rect(600, 50, 520, 300, C.putih, { rx: 10 }),
                rect(612, 62, 496, 276, NIGHT.sky),
                moon(990, 140, 52, NIGHT.sky),
                ...stars,
                rect(855, 50, 10, 300, C.putih),
                rect(600, 196, 520, 10, C.putih),
                nightLamp(220, h * 0.86, 1.3),
                b.back,
                g(head({ skin: SKINS[2], hair: 'short', hairColor: C.rambutCokelat, eyes: 'closed', mouth: 'smile' }), `translate(${b.pillow[0] + 10} ${b.pillow[1] - 6}) scale(1.9) rotate(-8)`),
                g(teddy(C.oranye), `translate(${b.pillow[0] + 120} ${b.pillow[1] + 10}) scale(1.3)`),
                b.front,
                rug(660, h * 0.94, 300, 30, tint(C.merahMuda, 0.2)),
            ], 'Anak tidur di malam hari');
        },
    }),

    /* 4. Avatar anak */
    scene('avatar-anak', {
        category: 'contoh',
        size: 'avatar',
        render: ({ w, h, rand }) =>
            svgDoc(w, h, [
                pastel(w, h, { color: tint(C.kuning, 0.72), rand }).svg,
                at(w / 2, h, 1.6, bust({ kind: 'child', skin: SKINS[1], hair: 'hijab', hijab: C.merah, outfit: C.biru })),
            ], 'Avatar anak'),
    }),

    /* 5. Avatar guru (kartu besar) */
    scene('avatar-guru', {
        category: 'contoh',
        size: 'profile',
        render: ({ w, h, rand }) =>
            svgDoc(w, h, [
                pastel(w, h, { color: tint(C.ungu, 0.82), rand }).svg,
                at(w / 2, h, 1.9, bust({ kind: 'adult', skin: SKINS[0], hair: 'hijab', hijab: C.hijau, outfit: C.oranye, accent: C.ungu, glasses: true })),
            ], 'Avatar guru'),
    }),

    /* 6. Fasilitas — perpustakaan mini */
    scene('perpustakaan-mini', {
        category: 'contoh',
        render: ({ w, h, rand }) => {
            const bg = indoor(w, h, { horizon: 0.72, wall: tint(C.merahMuda, 0.8) });
            const floor = bg.horizon;

            return svgDoc(w, h, [
                bg.svg,
                bunting(40, 30, 560, 30, { sag: 30, count: 9, size: 24, colors: [C.biru, C.kuning, C.hijau, C.merah] }),
                bookshelf(80, floor + 8, 260, 330, rand, { rows: 4 }),
                bookshelf(360, floor + 8, 200, 240, rand, { rows: 3 }),
                windowFrame(760, 80, 240, 190),
                rug(700, floor + 120, 400, 70, C.hijauMuda),
                beanbag(600, floor + 160, 1.9, C.merah),
                at(600, floor + 150, 1.7, child({ ...randomChild(rand, { gender: 'f', hair: 'hijab', hijab: C.kuning, outfit: C.hijau, skin: SKINS[1] }), pose: 'sitHold', holding: openBook(C.biru) })),
                beanbag(830, floor + 150, 1.3, C.biru),
                g(openBook(C.oranye), `translate(${880} ${floor + 160}) scale(1.4) rotate(8)`),
                plant(1120, floor + 60, 1.5, C.kuning),
                rect(1030, floor - 190, 160, 14, C.kayu, { rx: 6 }),
                ...[0, 1, 2, 3].map((i) => rect(1040 + i * 30, floor - 224, 22, 34, BRIGHTS[i + 1], { rx: 2 })),
            ], 'Perpustakaan mini');
        },
    }),

    /* Lembar variasi karakter (untuk persetujuan) */
    scene('variasi-karakter', {
        category: 'contoh',
        size: [1600, 560],
        render: ({ w, h, rand }) => {
            const poses = ['stand', 'wave', 'up', 'hold', 'stand', 'wave', 'up', 'stand'];
            const kids = poses.map((pose, i) =>
                at(110 + i * 150, 250, 1.15, child({ ...randomChild(rand, { gender: i % 2 ? 'm' : 'f' }), pose, holding: pose === 'hold' ? ball(0, 10, 12, C.oranye) : '' })),
            );
            const adults = [0, 1, 2, 3, 4, 5].map((i) =>
                at(170 + i * 230, 530, 1.05, adult({ ...randomAdult(rand, { gender: i === 2 || i === 5 ? 'm' : 'f', glasses: i === 1 || i === 5 }), pose: i % 3 === 0 ? 'wave' : 'stand' })),
            );

            return svgDoc(w, h, [rect(0, 0, w, h, C.putih), rect(0, 250, w, 20, C.hijauMuda), rect(0, 530, w, 30, C.hijauMuda), ...kids, ...adults, at(1460, 250, 1.15, child({ ...randomChild(rand, { gender: 'm' }), pose: 'sit' }))], 'Variasi karakter');
        },
    }),
];


