// Blade directive balance + icon-name check + inline JS syntax check. Usage: node dev-tools/blade-check.mjs view.blade.php ...
import fs from 'node:fs';
import { execSync } from 'node:child_process';
let bad = 0;
const closes = { endif: 'if', endunless: 'unless', endforeach: ['foreach', 'forelse', 'section'], endforelse: 'forelse', endfor: 'for', endwhile: 'while', endpush: 'push', endsection: 'section', stop: 'section', show: 'section', overwrite: 'section', endswitch: 'switch', endauth: 'auth', endguest: 'guest', endenv: 'env', endproduction: 'production', endcan: 'can', endcannot: 'cannot', endisset: 'isset', endphp: 'php', endscript: 'script', endonce: 'once' };
const icons = fs.readFileSync('resources/views/components/icon.blade.php', 'utf8');
// Does a directive argument list starting at `from` (a "(") contain a top-level comma?
function hasSecondArgument(src, from) {
  if (src[from] !== '(') return false;
  let depth = 0, q = null;
  for (let i = from; i < src.length; i++) {
    const c = src[i];
    if (q) { if (c === q && src[i - 1] !== '\\') q = null; continue; }
    if (c === "'" || c === '"') { q = c; continue; }
    if (c === '(') depth++; else if (c === ')') { if (--depth === 0) return false; }
    else if (c === ',' && depth === 1) return true;
  }
  return false;
}
for (const f of process.argv.slice(2)) {
  const raw = fs.readFileSync(f, 'utf8');
  const src = raw.replace(/\{\{--[\s\S]*?--\}\}/g, '');
  const stack = [];
  const re = /@(if|unless|foreach|forelse|for|while|push|section|php(?![\w(])|script|once|empty|switch|auth|guest|env|production|cannot|can|isset|else|elseif|elseauth|elseguest|elseenv|elsecan|elsecannot|continue|break|case|default|endif|endunless|endforeach|endforelse|endfor|endwhile|endpush|endsection|stop|show|overwrite|endswitch|endauth|endguest|endenv|endproduction|endcan|endcannot|endisset|endphp|endscript|endonce)\b/g;
  let m;
  while ((m = re.exec(src))) {
    const d = m[1]; const line = src.slice(0, m.index).split('\n').length;
    // Blade's directive regex is \B@... — a directive glued to a word character ("signal@endif") is silently left as text.
    if (/[A-Za-z0-9_]$/.test(src.slice(Math.max(0, m.index - 1), m.index))) { console.log(`${f}:${line}: @${d} directly after a word character — Blade will NOT compile it (add a space)`); bad++; continue; }
    // `@section('name', 'default')` opens and closes the section in one go — nothing to balance.
    if (d === 'section' && hasSecondArgument(src, m.index + m[0].length)) continue;
    if (d === 'empty') { if (stack.at(-1)?.d !== 'forelse') { console.log(`${f}:${line}: @empty outside @forelse`); bad++; } continue; }
    if (['else', 'elseif', 'elseauth', 'elseguest', 'elseenv', 'elsecan', 'elsecannot', 'continue', 'break', 'case', 'default'].includes(d)) { if (!stack.length) { console.log(`${f}:${line}: @${d} without open block`); bad++; } continue; }
    if (d in closes) { const need = closes[d]; const top = stack.pop(); if (!top || !(Array.isArray(need) ? need.includes(top.d) : need === top.d)) { console.log(`${f}:${line}: @${d} mismatched (open ${top?.d ?? 'none'})`); bad++; } continue; }
    stack.push({ d, line });
  }
  for (const s of stack) { console.log(`${f}:${s.line}: unclosed @${s.d}`); bad++; }
  // JSON-LD / data blocks (type="application/…") are not JavaScript — skip them.
  for (const im of src.matchAll(/<x-icon\s[^>]*?(?<!:)name="([^"{}$]+)"/g)) if (!icons.includes(`'${im[1]}' =>`)) { console.log(`${f}: unknown icon "${im[1]}"`); bad++; }
  [...raw.matchAll(/<script(?![^>]*(?:src=|application\/))[^>]*>([\s\S]*?)<\/script>/g)].forEach((sm, i) => {
    let code = sm[1].replace(/\{\{[\s\S]*?\}\}/g, '0').replace(/^\s*@(if|endif|else|foreach|endforeach|push|endpush)\b.*$/gm, '');
    let out = '', pos = 0;
    while (pos < code.length) {
      const jm = /^@(json|js)\(/.exec(code.slice(pos, pos + 6));
      if (jm) { let depth = 0, end = pos + jm[0].length - 1; for (; end < code.length; end++) { if (code[end] === '(') depth++; else if (code[end] === ')') { depth--; if (!depth) break; } } out += 'null'; pos = end + 1; continue; }
      out += code[pos++];
    }
    const tmp = `/tmp/bladescript_${i}.mjs`; fs.writeFileSync(tmp, out);
    try { execSync(`node --check ${tmp}`, { stdio: 'pipe' }); } catch (e) { bad++; console.log(`${f} script#${i}: ${e.stderr.toString().split('\n').slice(0, 5).join('\n')}`); }
  });
}
console.log(bad ? `BLADE PROBLEMS: ${bad}` : `BLADE OK (${process.argv.length - 2} files)`);
