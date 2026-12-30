#!/usr/bin/env node
/**
 * dev-tools/blade-escape-check.mjs
 *
 * Catches Blade/Alpine attributes written with backslash-escaped quotes, e.g.
 *   <x-icon :name=\"$form->is_active ? 'toggle-on' : 'toggle-off'\" />
 * Blade does not unescape `\"` inside an attribute, so the whole value becomes a
 * literal string and is printed on the page as visible markup (seen on the
 * Forms / Widgets / Integrations / Automations pages). Only markup is checked —
 * the same spelling is legitimate inside a JS <script> string.
 *
 * Usage: node dev-tools/blade-escape-check.mjs <file-or-dir> [...]
 */
import fs from 'node:fs';
import path from 'node:path';

const BS = String.fromCharCode(92);
const Q = String.fromCharCode(34);
// The two-character sequence  backslash + double-quote  right after "=".
const NEEDLE = '=' + BS + Q;

const files = [];
for (const arg of process.argv.slice(2)) {
    if (!arg) continue;
    const st = fs.statSync(arg);
    if (st.isDirectory()) {
        const walk = (d) => {
            for (const e of fs.readdirSync(d, { withFileTypes: true })) {
                if (e.isDirectory()) walk(path.join(d, e.name));
                else if (e.name.endsWith('.blade.php')) files.push(path.join(d, e.name));
            }
        };
        walk(arg);
    } else files.push(arg);
}

let bad = 0;
for (const f of files) {
    const raw = fs.readFileSync(f, 'utf8');
    // Blank out <script> blocks (keeping line structure) so JS strings are not flagged.
    const markup = raw.replace(/<script[^>]*>[\s\S]*?<\/script>/g, (m) => m.replace(/[^\n]/g, ' '));
    let from = 0, at;
    while ((at = markup.indexOf(NEEDLE, from)) !== -1) {
        const line = markup.slice(0, at).split('\n').length;
        console.log(`${f}:${line}: backslash-escaped quotes in attribute  ${markup.slice(at, at + 60).split('\n')[0]}`);
        bad++;
        from = at + NEEDLE.length;
    }
}
console.log(bad ? `ESCAPED-ATTRIBUTE PROBLEMS: ${bad}` : `ESCAPED-ATTRIBUTE OK (${files.length} files)`);
process.exit(bad ? 1 : 0);
