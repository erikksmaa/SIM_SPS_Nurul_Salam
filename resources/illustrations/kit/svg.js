/**
 * Helper kecil untuk menyusun potongan SVG sebagai string.
 */
const r2 = (n) => Math.round(n * 100) / 100;

function attrs(map = {}) {
    return Object.entries(map)
        .filter(([, v]) => v !== undefined && v !== null && v !== false)
        .map(([k, v]) => ` ${k}="${typeof v === 'number' ? r2(v) : v}"`)
        .join('');
}

export const el = (tag, a = {}, children = '') =>
    children === '' ? `<${tag}${attrs(a)}/>` : `<${tag}${attrs(a)}>${children}</${tag}>`;

export const rect = (x, y, w, h, fill, extra = {}) => el('rect', { x, y, width: w, height: h, fill, ...extra });
export const circle = (cx, cy, r, fill, extra = {}) => el('circle', { cx, cy, r, fill, ...extra });
export const ellipse = (cx, cy, rx, ry, fill, extra = {}) => el('ellipse', { cx, cy, rx, ry, fill, ...extra });
export const path = (d, fill, extra = {}) => el('path', { d, fill, ...extra });
export const line = (x1, y1, x2, y2, stroke, width, extra = {}) =>
    el('line', { x1, y1, x2, y2, stroke, 'stroke-width': width, 'stroke-linecap': 'round', ...extra });
export const poly = (points, fill, extra = {}) =>
    el('polygon', { points: points.map(([x, y]) => `${r2(x)},${r2(y)}`).join(' '), fill, ...extra });

/** Teks dekoratif (huruf balok, angka). Selalu tebal & membulat. */
export const text = (x, y, value, size, fill, extra = {}) =>
    el(
        'text',
        {
            x,
            y,
            fill,
            'font-size': size,
            'font-family': 'Arial Rounded MT Bold, Arial, Helvetica, sans-serif',
            'font-weight': 700,
            'text-anchor': 'middle',
            'dominant-baseline': 'central',
            ...extra,
        },
        value,
    );

export const g = (children, transform) => el('g', { transform }, Array.isArray(children) ? children.join('') : children);

/** Grup yang dipindah & diskalakan: titik (0,0) lokal jatuh di (x,y). */
export const place = (x, y, s, children, flip = false) =>
    g(children, `translate(${r2(x)} ${r2(y)}) scale(${flip ? -r2(s) : r2(s)} ${r2(s)})`);

export function svgDoc(w, h, children, title = '') {
    return (
        `<svg xmlns="http://www.w3.org/2000/svg" width="${w}" height="${h}" viewBox="0 0 ${w} ${h}">` +
        (title ? `<title>${title}</title>` : '') +
        (Array.isArray(children) ? children.join('') : children) +
        '</svg>'
    );
}

/** Garis gelombang halus dari titik-titik sinus (dipakai untuk bukit). */
export function wavePath(w, h, baseY, amp, waves, phase, bottom = h) {
    const steps = 96;
    let d = `M0 ${r2(bottom)} L0 ${r2(baseY + Math.sin(phase) * amp)}`;
    for (let i = 1; i <= steps; i++) {
        const x = (w * i) / steps;
        const y = baseY + Math.sin(phase + (i / steps) * Math.PI * 2 * waves) * amp;
        d += ` L${r2(x)} ${r2(y)}`;
    }

    return `${d} L${r2(w)} ${r2(bottom)} Z`;
}
