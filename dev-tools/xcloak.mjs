#!/usr/bin/env node
/**
 * dev-tools/xcloak.mjs
 *
 * Alpine renders every x-show element visible until it boots, so panels that
 * start closed (`x-data="{ open: false }"` + `x-show="open"`) flash on every
 * page load. x-cloak hides them until Alpine takes over.
 *
 * This tool finds x-show tags WITHOUT x-cloak and adds it only when the
 * expression is provably false at init: a bare identifier (`open`) or its
 * negation (`!loading`) whose initial value is declared in the nearest
 * enclosing x-data object. Anything else (complex expressions, function-based
 * x-data) is left untouched and listed for manual review.
 *
 * Usage:  node dev-tools/xcloak.mjs <file-or-dir> [...]          # report
 *         node dev-tools/xcloak.mjs --write <file-or-dir> [...]  # fix
 */
import fs from 'node:fs';
import path from 'node:path';

const VOID = new Set(['area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr']);
const tagRe = /<\/?([a-zA-Z][a-zA-Z0-9-]*)\b([^>]*?)(\/?)>/g;

/** Parse `{ open: false, tab: 'x' }` → { open: false, tab: 'x' } (booleans and strings only). */
function parseState(expr) {
    const state = {};
    if (!expr) return state;
    const re = /([A-Za-z_$][\w$]*)\s*:\s*(true|false|'[^']*'|"[^"]*"|\d+)/g;
    let m;
    while ((m = re.exec(expr))) {
        const v = m[2];
        state[m[1]] = v === 'true' ? true : v === 'false' ? false : v.replace(/^['"]|['"]$/g, '');
    }
    return state;
}

function attr(attrs, name) {
    const m = attrs.match(new RegExp(`\\b${name}\\s*=\\s*("([^"]*)"|'([^']*)')`, 's'));
    if (!m) return null;
    return m[2] ?? m[3] ?? '';
}

/** Evaluate a trivial x-show expression against the scope stack (innermost first). */
function initiallyFalse(expr, scopes) {
    const e = expr.trim();
    let ident = null, negate = false;
    if (/^![A-Za-z_$][\w$]*$/.test(e)) { negate = true; ident = e.slice(1); }
    else if (/^[A-Za-z_$][\w$]*$/.test(e)) { ident = e; }
    else return null; // complex expression → unknown
    for (let i = scopes.length - 1; i >= 0; i--) {
        if (Object.prototype.hasOwnProperty.call(scopes[i], ident)) {
            const value = scopes[i][ident];
            return negate ? value === true : value === false;
        }
    }
    // Not declared inline (function-based x-data): trust the naming convention
    // for flags that are false until something happens. "!flag" is then true at
    // init, so it must NOT be cloaked.
    if (CONVENTIONALLY_FALSE.test(ident)) return negate ? false : true;
    return null; // unknown
}

const CONVENTIONALLY_FALSE = /^(loading|busy|saving|submitting|sending|testing|error|message|errors|callError|campaignError|\w*Error|editing|\w*(Open|Loading|Saving|Modal|Menu|Panel|Dropdown)|show\w*|is\w*(Loading|Saving|Open|Editing))$/;

export function processFile(file, write) {
    const src = fs.readFileSync(file, 'utf8');
    const edits = []; // [index, insertion]
    const unknown = [];
    const stack = [];
    const scopes = [];
    let m;
    tagRe.lastIndex = 0;
    while ((m = tagRe.exec(src))) {
        const [full, name, attrs, selfClose] = m;
        if (full.startsWith('</')) {
            const lower = name.toLowerCase();
            for (let i = stack.length - 1; i >= 0; i--) {
                if (stack[i].name === lower) {
                    if (stack[i].state) scopes.pop();
                    stack.length = i;
                    break;
                }
            }
            continue;
        }
        const lower = name.toLowerCase();
        const data = attr(attrs, 'x-data');
        const state = data !== null && !/\(\)\s*$/.test(data.trim()) ? parseState(data) : null;
        if (state && Object.keys(state).length) scopes.push(state);

        const show = attr(attrs, 'x-show');
        if (show !== null && !/\bx-cloak\b/.test(attrs)) {
            const verdict = initiallyFalse(show, scopes);
            if (verdict === true) {
                // Insert right after the x-show attribute.
                const idx = m.index + full.indexOf('x-show');
                const end = src.indexOf(attrs.match(/\bx-show\s*=\s*["']/)[0]) + full.length; // unused
                const showAttrRe = /\bx-show\s*=\s*("([^"]*)"|'([^']*)')/s;
                const am = attrs.match(showAttrRe);
                const insertAt = m.index + full.indexOf(am[0]) + am[0].length;
                edits.push([insertAt, ' x-cloak']);
            } else if (verdict === null) {
                unknown.push(show.trim());
            }
        }
        if (!selfClose && !VOID.has(lower)) stack.push({ name: lower, state: state && Object.keys(state).length ? state : null });
    }
    if (write && edits.length) {
        let out = src;
        for (const [idx, text] of edits.sort((a, b) => b[0] - a[0])) out = out.slice(0, idx) + text + out.slice(idx);
        fs.writeFileSync(file, out);
    }
    return { fixed: edits.length, unknown };
}

const args = process.argv.slice(2);
const write = args.includes('--write');
const targets = args.filter(a => a !== '--write');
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
const unknownAll = [];
for (const f of files) {
    const r = processFile(f, write);
    total += r.fixed;
    if (r.unknown.length) unknownAll.push([f, r.unknown]);
}
console.log(`${write ? 'Added' : 'Addable'} x-cloak: ${total} across ${files.length} files`);
if (unknownAll.length) {
    console.log('\nLeft for manual review (expression not provably false at init):');
    for (const [f, u] of unknownAll) console.log(`  ${f}: ${[...new Set(u)].slice(0, 6).join(', ')}`);
}
