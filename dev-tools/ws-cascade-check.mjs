// Dev tool: resolve the winning `color`/`background` for the homepage elements
// that were dark-on-dark, against the compiled marketing CSS.
// Usage: node dev-tools/ws-cascade-check.mjs
import fs from 'node:fs';

// Use the file Vite actually serves (from the manifest), not a stale leftover.
const manifest = JSON.parse(fs.readFileSync('public/build/manifest.json', 'utf8'));
const entry = Object.values(manifest).find((m) => m.src === 'resources/css/marketing.css' || m.file?.includes('marketing-'));
const file = 'public/build/' + (entry.file ?? entry.css?.[0] ?? Object.values(manifest).flatMap((m) => m.css ?? []).find((f) => f.includes('marketing-')));
const css = fs.readFileSync(file, 'utf8');

const rules = [];
const flat = css.replace(/@media[^{]*\{/g, '');
for (const m of flat.matchAll(/([^{}]+)\{([^{}]*)\}/g)) {
    // A selector list is several independent selectors sharing one declaration block.
    for (const sel of m[1].split(',')) {
        if (sel.trim()) rules.push({ sel: sel.trim(), decl: m[2] });
    }
}

function spec(sel) {
    sel = sel.replace(/::?[a-z-]+(\([^)]*\))?/g, '');
    return [
        (sel.match(/#[\w-]+/g) || []).length,
        (sel.match(/\.[\w-]+|\[[^\]]+\]/g) || []).length,
        (sel.match(/(^|[\s>+~])([a-z][a-z0-9-]*)/gi) || []).length,
    ];
}
function cmp(a, b) {
    for (let i = 0; i < Math.max(a.length, b.length); i++) {
        const x = a[i] ?? -1, y = b[i] ?? -1;
        if (x !== y) return x - y;
    }
    return 0;
}
function matches(sel, chain) {
    const parts = sel.replace(/\s*>\s*/g, ' ').split(/\s+/).reverse();
    let idx = chain.length - 1;
    for (const p of parts) {
        const tag = (p.match(/^[a-z][a-z0-9-]*/i) || [])[0];
        const classes = [...p.matchAll(/\.([\w-]+)/g)].map((x) => x[1]);
        let found = false;
        while (idx >= 0) {
            const el = chain[idx];
            if ((!tag || el.tag === tag.toLowerCase()) && classes.every((c) => (el.classes || []).includes(c))) {
                found = true; idx--; break;
            }
            idx--;
        }
        if (!found) return false;
    }
    return true;
}
function resolve(prop, chain) {
    let best = null;
    const re = new RegExp('(?:^|;)' + prop + ':([^;]+)');
    rules.forEach((r, i) => {
        if (/::(selection|before|after)/.test(r.sel)) return;
        const d = (r.decl.match(re) || [])[1];
        if (!d || !matches(r.sel, chain)) return;
        const key = [/!important/.test(d) ? 1 : 0, ...spec(r.sel), i];
        if (!best || cmp(key, best.key) > 0) best = { key, val: d.trim(), sel: r.sel };
    });
    return best;
}

const body = { tag: 'body', classes: ['ld-marketing-body'] };
const site = { tag: 'div', classes: ['ld-site', 'ws-home'] };
const E = (tag, ...c) => ({ tag, classes: c });
const sec = (...c) => [{ ...body }, { ...site }, E('section', ...c)];

const cases = {
    'hero dark btn':     ['color', [...sec('ws-hero'), E('a', 'ws-btn', 'ws-btn-dark')], '#fff'],
    'hero light btn':    ['color', [...sec('ws-hero'), E('a', 'ws-btn', 'ws-btn-light')], 'var(--ws-ink)'],
    'final lime btn':    ['color', [...sec('ws-final'), E('a', 'ws-btn', 'ws-btn-lime')], 'var(--ws-ink)'],
    'final light btn':   ['color', [...sec('ws-final'), E('a', 'ws-btn', 'ws-btn-light')], '#fff'],
    'step h3':           ['color', [...sec('ws-section', 'ws-section-ink'), E('li', 'ws-step'), E('h3')], '#fff'],
    'dark h2':           ['color', [...sec('ws-section', 'ws-section-ink'), E('header', 'ws-section-head'), E('h2')], '#fff'],
    'dark h2 em':        ['color', [...sec('ws-section', 'ws-section-ink'), E('header', 'ws-section-head'), E('h2'), E('em')], 'var(--ws-lime)'],
    'white card h3':     ['color', [...sec('ws-section'), E('article', 'ws-card', 'ws-pillar'), E('h3')], 'inherit'],
    'story footer b':    ['color', [...sec('ws-section'), E('article', 'ws-story'), E('footer'), E('b')], 'var(--ws-ink)'],
    'story footer small':['color', [...sec('ws-section'), E('article', 'ws-story'), E('footer'), E('small')], 'var(--ws-muted)'],
    'story footer bg':   ['background', [...sec('ws-section'), E('article', 'ws-story'), E('footer')], 'transparent'],
    'calc note span':    ['color', [...sec('ws-section', 'ws-section-ink'), E('div', 'ws-calc-result'), E('span')], 'rgba(243,241,232,.78)'],
    'section header pos':['position', [...sec('ws-section', 'ws-section-ink'), E('header', 'ws-section-head')], 'static'],
};

let bad = 0;
for (const [name, [prop, chain, expect]] of Object.entries(cases)) {
    const r = resolve(prop, chain);
    // The minifier rewrites rgba() as #rrggbbaa — compare both spellings.
    const norm = (v) => {
        const m = v.match(/^#([0-9a-f]{6})([0-9a-f]{2})$/i);
        if (m) {
            const n = (h) => parseInt(h, 16);
            const alpha = (n(m[2]) / 255).toFixed(2).replace(/^0\./, '.').replace(/0+$/, '').replace(/\.$/, '');
            v = `rgba(${n(m[1].slice(0, 2))},${n(m[1].slice(2, 4))},${n(m[1].slice(4, 6))},${alpha})`;
        }
        return v.replace(/\s+/g, '').replace(/,0\.(\d+)\)/, ',.$1)');
    };
    const ok = r && norm(r.val) === norm(expect);
    if (!ok) bad++;
    console.log((ok ? 'OK ' : 'XX ') + name.padEnd(20), '=>', (r ? r.val : '(inherit)').padEnd(24), 'expected', expect, ok ? '' : '  [' + (r ? r.sel : '') + ']');
}
console.log(bad ? `\nPROBLEMS: ${bad}` : '\nAll homepage cascade checks pass');
process.exit(bad ? 1 : 0);
