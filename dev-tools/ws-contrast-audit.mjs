// Dev tool: final-colour + contrast audit for the homepage.
// Resolves the compiled marketing CSS cascade WITH inheritance and CSS variables
// for a hand-built DOM skeleton of the homepage, then reports the contrast ratio
// of each text node against its effective background.
//
// Usage: node dev-tools/ws-contrast-audit.mjs
import fs from 'node:fs';

const manifest = JSON.parse(fs.readFileSync('public/build/manifest.json', 'utf8'));
const cssFile = Object.values(manifest).flatMap((m) => [m.file, ...(m.css ?? [])]).find((f) => f && f.includes('marketing-'));
const css = fs.readFileSync('public/build/' + cssFile, 'utf8');

// ---- rules ----------------------------------------------------------------
const rules = [];
for (const m of css.replace(/@media[^{]*\{/g, '').matchAll(/([^{}]+)\{([^{}]*)\}/g)) {
    for (const sel of m[1].split(',')) if (sel.trim()) rules.push({ sel: sel.trim(), decl: m[2] });
}
const spec = (sel) => {
    sel = sel.replace(/::?[a-z-]+(\([^)]*\))?/g, '');
    return [(sel.match(/#[\w-]+/g) || []).length, (sel.match(/\.[\w-]+|\[[^\]]+\]/g) || []).length, (sel.match(/(^|[\s>+~])([a-z][a-z0-9-]*)/gi) || []).length];
};
const cmp = (a, b) => { for (let i = 0; i < Math.max(a.length, b.length); i++) { const x = a[i] ?? -1, y = b[i] ?? -1; if (x !== y) return x - y; } return 0; };
function matches(sel, el) {
    // The last compound selector must match `el` itself; earlier compounds are
    // ancestors (descendant combinator; ">" is honoured).
    const parts = sel.replace(/\s*>\s*/g, '>').split(/\s+/);
    const last = parts.pop();
    const ok = (p, node) => {
        const isDirect = p.startsWith('>');
        const q = p.replace(/^>/, '');
        const tag = (q.match(/^[a-z][a-z0-9-]*/i) || [])[0];
        const classes = [...q.matchAll(/\.([\w-]+)/g)].map((x) => x[1]);
        return (!tag || node.tag === tag.toLowerCase()) && classes.every((c) => node.classes.includes(c));
    };
    if (!ok(last, el)) return false;
    let node = el.parent;
    for (const p of parts.reverse()) {
        const isDirect = p.startsWith('>');
        let found = false;
        while (node) {
            if (ok(p, node)) { found = true; node = node.parent; break; }
            if (isDirect) break;
            node = node.parent;
        }
        if (!found) return false;
    }
    return true;
}

// ---- DOM skeleton of the homepage (the parts that were dark-on-dark) ------
const body = { tag: 'body', classes: ['ld-site', 'ld-marketing-body', 'ld-home-body'], parent: null };
const el = (tag, classes, parent) => ({ tag, classes, parent });
const site = el('div', ['ld-site', 'ws-home'], body);

function resolveVar(value, node) {
    // resolve var(--x) by walking up for a rule that defines --x on an ancestor
    return value.replace(/var\((--[\w-]+)(?:,\s*([^)]+))?\)/g, (_, name, fallback) => {
        for (let n = node; n; n = n.parent) {
            for (let i = rules.length - 1; i >= 0; i--) {
                const r = rules[i];
                const d = r.decl.match(new RegExp('(?:^|;)' + name.replace(/[-]/g, '\\-') + '\\s*:\\s*([^;]+)'));
                if (d && matches(r.sel, n)) return resolveVar(d[1].trim(), n);
            }
        }
        return fallback ?? '';
    });
}
function declFor(prop, node) {
    let best = null;
    rules.forEach((r, i) => {
        if (r.sel.includes('::')) return; // pseudo-elements never colour the element's own box
        const d = r.decl.match(new RegExp('(?:^|;)' + prop + '\\s*:\\s*([^;]+)'));
        if (!d || !matches(r.sel, node)) return;
        const key = [/!important/.test(d[1]) ? 1 : 0, ...spec(r.sel), i];
        if (!best || cmp(key, best.key) > 0) best = { key, val: d[1].replace(/\s*!important/, '').trim() };
    });
    return best ? best.val : null;
}
function color(node) {
    for (let n = node; n; n = n.parent) {
        const c = declFor('color', n);
        if (c && c !== 'inherit') return parseColor(resolveVar(c, n));
    }
    return [0, 0, 0];
}
function bg(node) {
    for (let n = node; n; n = n.parent) {
        const b = declFor('background', n) || declFor('background-color', n);
        if (b && !/^(none|transparent)$/.test(b) && !/gradient/.test(b)) return parseColor(resolveVar(b, n));
    }
    return [255, 255, 255];
}
const NAMED = { white: [255, 255, 255, 1], black: [0, 0, 0, 1], transparent: [0, 0, 0, 0] };
function parseColor(v) {
    v = v.trim();
    if (NAMED[v]) return NAMED[v];
    let m = v.match(/^#([0-9a-f]{3,4})$/i);
    if (m) { const h = m[1].split('').map((c) => parseInt(c + c, 16)); return [h[0], h[1], h[2], h[3] !== undefined ? h[3] / 255 : 1]; }
    m = v.match(/^#([0-9a-f]{6})([0-9a-f]{2})?$/i);
    if (m) return [parseInt(m[1].slice(0, 2), 16), parseInt(m[1].slice(2, 4), 16), parseInt(m[1].slice(4, 6), 16), m[2] ? parseInt(m[2], 16) / 255 : 1];
    m = v.match(/^rgba?\(\s*(\d+)[,\s]+(\d+)[,\s]+(\d+)(?:[,\s/]+([\d.]+))?\s*\)$/);
    if (m) return [+m[1], +m[2], +m[3], m[4] !== undefined ? +m[4] : 1];
    return null;
}
const lum = ([r, g, b]) => { const f = (c) => { c /= 255; return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4; }; return 0.2126 * f(r) + 0.7152 * f(g) + 0.0722 * f(b); };
const ratio = (a, b) => { const l1 = lum(a), l2 = lum(b); return ((Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05)); };

// ---- Build the page ---------------------------------------------------------
const checks = [];
const add = (name, node) => checks.push({ name, node });
const hero = el('section', ['ws-hero'], site);
const heroActions = el('div', ['ws-hero-actions'], hero);
add('hero "Book a free demo" (dark btn)', el('a', ['ws-btn', 'ws-btn-dark'], heroActions));
add('hero "See how it works" (light btn)', el('a', ['ws-btn', 'ws-btn-light'], heroActions));
add('hero h1', el('h1', [], el('div', ['ws-hero-copy'], hero)));
add('hero sub', el('p', ['ws-hero-sub'], el('div', ['ws-hero-copy'], hero)));
const steps = el('section', ['ws-section', 'ws-section-ink'], site);
add('steps section h2', el('h2', [], el('header', ['ws-section-head', 'ws-section-head-light'], steps)));
const step = el('li', ['ws-step'], el('ol', ['ws-steps'], steps));
add('step h3', el('h3', [], step));
add('step p', el('p', [], step));
add('step number', el('span', ['ws-step-num'], step));
const stories = el('section', ['ws-section'], site);
const story = el('article', ['ws-card', 'ws-story'], stories);
add('story quote', el('p', [], story));
add('story name', el('b', [], el('footer', [], story)));
add('story role', el('small', [], el('footer', [], story)));
add('story pill', el('span', ['ws-pill', 'ws-pill-lime'], story));
const calc = el('section', ['ws-section', 'ws-section-ink'], site);
const result = el('div', ['ws-calc-result'], calc);
add('calc label', el('small', [], result));
add('calc amount', el('b', [], result));
add('calc note', el('span', [], result));
add('calc recovered', el('strong', [], el('span', [], result)));
const finalInner = el('div', ['ws-final-inner'], el('section', ['ws-final'], site));
const finalActions = el('div', ['ws-hero-actions'], finalInner);
add('final "Book a free demo" (lime)', el('a', ['ws-btn', 'ws-btn-lime'], finalActions));
add('final "Start trial" (light)', el('a', ['ws-btn', 'ws-btn-light'], finalActions));
add('final h2', el('h2', [], finalInner));
add('final p', el('p', [], finalInner));
const pillars = el('section', ['ws-section'], site);
add('pillar h3 (white card)', el('h3', [], el('article', ['ws-card', 'ws-pillar'], pillars)));
add('pillar p (white card)', el('p', [], el('article', ['ws-card', 'ws-pillar'], pillars)));

let bad = 0;
for (const c of checks) {
    const fg = color(c.node), bgc = bg(c.node);
    if (!fg) { console.log('?? ', c.name, '(unparsed colour)'); bad++; continue; }
    // composite alpha over background
    const eff = fg[3] < 1 ? fg.slice(0, 3).map((v, i) => v * fg[3] + bgc[i] * (1 - fg[3])) : fg;
    const r = ratio(eff, bgc);
    const ok = r >= 4.5;
    if (!ok) bad++;
    console.log((ok ? 'OK ' : 'XX ') + c.name.padEnd(36), 'fg', `rgb(${eff.slice(0, 3).map(Math.round).join(',')})`.padEnd(18), 'bg', `rgb(${bgc.slice(0, 3).join(',')})`.padEnd(18), r.toFixed(2) + ':1', ok ? '' : '  <-- LOW CONTRAST');
}
console.log(bad ? `\nPROBLEMS: ${bad}` : '\nAll homepage text passes WCAG AA (4.5:1)');
process.exit(bad ? 1 : 0);
