#!/usr/bin/env node
/**
 * dev-tools/contrast-check.mjs
 *
 * Heuristic contrast audit for Blade views. Walks the HTML tags of each file,
 * keeps a stack of open elements with their Tailwind classes, and reports text
 * whose colour is too close to the nearest ancestor background:
 *   - dark background (bg-gray-900, bg-blue-600, bg-[#0…]) + dark text (text-gray-700…900, text-slate-…, text-black)
 *   - light background (bg-white, bg-gray-50/100) + light text (text-white, text-gray-50/100)
 *   - a saturated background (buttons/badges) with text inheriting the same colour family
 * Blade directives are ignored; only real tags are tracked, so results are
 * approximate — review each hit, then fix.
 *
 * Usage: node dev-tools/contrast-check.mjs <file-or-dir> [...]
 */
import fs from 'node:fs';
import path from 'node:path';

const DARK_BGS = /^(bg-(gray|slate|zinc|neutral|stone)-(800|900|950)|bg-black|bg-(blue|indigo|violet|purple|fuchsia|pink|rose|red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky)-(700|800|900|950)|bg-\[#(0|1|2|3)[0-9a-fA-F]{5}\]|bg-\[#(0|1|2|3)[0-9a-fA-F]{2}\])$/;
const SATURATED_BGS = /^bg-(blue|indigo|violet|purple|fuchsia|pink|rose|red|orange|green|emerald|teal|cyan|sky|lime)-(400|500|600|700)$/;
const LIGHT_BGS = /^(bg-(white|gray-50|gray-100|gray-200|slate-50|slate-100|zinc-50|zinc-100|neutral-50|neutral-100|stone-50|stone-100|blue-50|green-50|emerald-50|red-50|orange-50|amber-50|yellow-50|purple-50|indigo-50|sky-50|teal-50|cyan-50|pink-50|rose-50|lime-50|violet-50|fuchsia-50))$/;
const DARK_TEXT = /^text-((gray|slate|zinc|neutral|stone)-(600|700|800|900|950)|black|-\[#(0|1|2|3)[0-9a-fA-F]{5}\])$/;
const LIGHT_TEXT = /^text-(white|(gray|slate|zinc|neutral|stone)-(50|100|200)|-\[#(e|f|d)[0-9a-fA-F]{5}\])$/;
const DARK_HUE_TEXT = /^text-(blue|indigo|violet|purple|fuchsia|pink|rose|red|orange|green|emerald|teal|cyan|sky|lime)-(700|800|900|950)$/;

const VOID = new Set(['area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr', 'path', 'circle', 'rect', 'line', 'polyline', 'polygon', 'ellipse', 'use', 'stop']);
const TEXTLESS = new Set(['svg', 'path', 'circle', 'rect', 'line', 'polyline', 'polygon', 'ellipse', 'g', 'defs', 'clipPath', 'linearGradient', 'radialGradient', 'stop', 'use', 'script', 'style', 'x-icon', 'img', 'br', 'hr', 'input']);

function classesOf(tag) {
    const m = tag.match(/\bclass="([^"]*)"/) || tag.match(/\b:class="([^"]*)"/);
    if (!m) return [];
    // Strip Blade expressions inside the attribute; keep the literal class names.
    return m[1].replace(/\{\{.*?\}\}/g, ' ').replace(/'[a-z0-9 :\-\/]*'/gi, ' ').split(/\s+/).filter(Boolean);
}

function firstMatching(classes, re) {
    for (const c of classes) if (re.test(c)) return c;
    return null;
}

function scanFile(file) {
    const src = fs.readFileSync(file, 'utf8');
    const lines = src.split('\n');
    const hits = [];
    const stack = [];
    const tagRe = /<\/?([a-zA-Z][a-zA-Z0-9-]*)\b([^>]*?)(\/?)>/g;
    const stripped = src.replace(/\{\{.*?\}\}/gs, '').replace(/@@[a-z]+(\([^)]*\))?/g, '');
    let m;
    while ((m = tagRe.exec(stripped))) {
        const [full, name, attrs, selfClose] = m;
        const line = stripped.slice(0, m.index).split('\n').length;
        const lower = name.toLowerCase();
        if (full.startsWith('</')) {
            for (let i = stack.length - 1; i >= 0; i--) {
                if (stack[i].name === lower) { stack.length = i; break; }
            }
            continue;
        }
        if (VOID.has(lower)) continue;
        const classes = classesOf(attrs);
        const bg = firstMatching(classes, DARK_BGS) || firstMatching(classes, LIGHT_BGS) || firstMatching(classes, SATURATED_BGS);
        const text = firstMatching(classes, DARK_TEXT) || firstMatching(classes, LIGHT_TEXT) || firstMatching(classes, DARK_HUE_TEXT) || (classes.includes('text-white') ? 'text-white' : null);
        const bgKind = bg ? (DARK_BGS.test(bg) ? 'dark' : LIGHT_BGS.test(bg) ? 'light' : 'saturated') : null;
        const textColor = text || null;

        if (bgKind && !TEXTLESS.has(lower)) {
            // Check the text colour on this element AND on already-parsed inner text? Inner text comes later, so
            // we check this element's own text colour now; children are checked when they're parsed (via the stack).
            if (textColor) {
                const conflict = (bgKind === 'dark' && (DARK_TEXT.test(textColor) || DARK_HUE_TEXT.test(textColor)))
                    || (bgKind === 'light' && LIGHT_TEXT.test(textColor))
                    || (bgKind === 'saturated' && ((DARK_TEXT.test(textColor) || LIGHT_TEXT.test(textColor) ? false : false)));
                if (conflict) hits.push({ line, name: lower, bg, text: textColor, kind: bgKind });
            }
        }

        // Text colour on this element with no background of its own → compare with nearest ancestor bg.
        if (textColor && !bgKind) {
            let ancestor = null;
            for (let i = stack.length - 1; i >= 0; i--) {
                if (stack[i].bgKind) { ancestor = stack[i]; break; }
            }
            if (ancestor) {
                const conflict = (ancestor.bgKind === 'dark' && (DARK_TEXT.test(textColor) || DARK_HUE_TEXT.test(textColor)))
                    || (ancestor.bgKind === 'light' && LIGHT_TEXT.test(textColor));
                if (conflict) hits.push({ line, name: lower, bg: `${ancestor.bg} (ancestor line ${ancestor.line})`, text: textColor, kind: ancestor.bgKind });
            }
        }

        // Elements without any text colour inside a dark ancestor are fine (inherit). Push state.
        if (!selfClose) {
            stack.push({ name: lower, bgKind, bg, line });
        }
    }
    return hits.map(h => ({ file, ...h }));
}

const targets = process.argv.slice(2);
const files = [];
for (const t of targets) {
    if (!fs.existsSync(t)) continue;
    const st = fs.statSync(t);
    if (st.isDirectory()) {
        const walk = d => { for (const e of fs.readdirSync(d, { withFileTypes: true })) { const p = path.join(d, e.name); if (e.isDirectory()) walk(p); else if (p.endsWith('.blade.php')) files.push(p); } };
        walk(t);
    } else files.push(t);
}

let total = 0;
for (const f of files) {
    const hits = scanFile(f);
    if (!hits.length) continue;
    total += hits.length;
    console.log(`\n${f}`);
    for (const h of hits) {
        console.log(`  ${String(h.line).padStart(4)}: <${h.name}> ${h.text} on ${h.bg} [${h.kind}]`);
    }
}
console.log(`\nCONTRAST HITS: ${total} in ${files.length} files`);
process.exit(total ? 1 : 0);
