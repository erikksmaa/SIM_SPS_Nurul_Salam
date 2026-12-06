/**
 * Pembuat ilustrasi dummy.
 *
 *   npm run illustrations              → semua adegan
 *   npm run illustrations -- contoh    → hanya kategori/nama yang mengandung "contoh"
 *
 * Keluaran: storage/app/public/dummy/{kategori}/{nama}.svg, {nama}.webp, {nama}-thumb.webp
 * Hasil identik setiap kali dijalankan (seed tetap, tanpa tanggal/acak global).
 */
import { mkdir, readdir, writeFile } from 'node:fs/promises';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import sharp from 'sharp';
import { rng } from './kit/index.js';

const here = dirname(fileURLToPath(import.meta.url));
const root = resolve(here, '../..');
const outDir = join(root, 'storage/app/public/dummy');
const THUMB_WIDTH = 480;

async function loadScenes() {
    const dir = join(here, 'scenes');
    const files = (await readdir(dir)).filter((f) => f.endsWith('.js')).sort();
    const all = [];
    for (const file of files) {
        const mod = await import(pathToFileURL(join(dir, file)).href);
        all.push(...mod.default);
    }

    return all;
}

async function renderScene(def) {
    const svg = def.render({ w: def.w, h: def.h, rand: rng(def.seed) });
    const dir = join(outDir, def.category);
    await mkdir(dir, { recursive: true });

    const base = join(dir, def.name);
    await writeFile(`${base}.svg`, svg);

    const image = sharp(Buffer.from(svg)).resize(def.w, def.h);
    await image.clone().webp({ quality: 88, effort: 5 }).toFile(`${base}.webp`);
    await image
        .clone()
        .resize(THUMB_WIDTH, Math.round((THUMB_WIDTH * def.h) / def.w))
        .webp({ quality: 82, effort: 5 })
        .toFile(`${base}-thumb.webp`);

    return `${def.category}/${def.name}`;
}

const filter = process.argv[2] ?? '';
const scenes = (await loadScenes()).filter((s) => `${s.category}/${s.name}`.includes(filter));
const seen = new Set();
for (const s of scenes) {
    const key = `${s.category}/${s.name}`;
    if (seen.has(key)) {
        throw new Error(`Nama adegan ganda: ${key}`);
    }
    seen.add(key);
}

const counts = {};
for (const s of scenes) {
    await renderScene(s);
    counts[s.category] = (counts[s.category] ?? 0) + 1;
}

console.log(`Selesai: ${scenes.length} gambar → storage/app/public/dummy`);
for (const [category, n] of Object.entries(counts)) {
    console.log(`  ${category.padEnd(14)} ${n}`);
}
