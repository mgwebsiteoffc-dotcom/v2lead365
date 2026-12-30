#!/usr/bin/env node
// Compile Blade views the way laravel/framework 12 does (Illuminate\View\Compilers\BladeCompiler), then
// syntax-check the resulting PHP with php-parser. Finds fatals that only exist AFTER compilation, such as
// "syntax error, unexpected token endif" when Blade pairs an @endif with nothing — without needing PHP.
// Usage: node dev-tools/blade-compile-check.mjs [file-or-dir ...]      (default: resources/views)
// php-parser must be installed (dev-tools/phpcheck-setup.sh); override the module dir with PHP_PARSER_PATH.
import fs from 'node:fs';
import path from 'node:path';
import { createRequire } from 'node:module';
import { pathToFileURL } from 'node:url';

const require = createRequire(process.env.PHP_PARSER_PATH || '/tmp/phpcheck/');
const { Engine } = require('php-parser');
const parser = new Engine({ parser: { php7: true, extractDoc: false }, ast: { withPositions: false } });

// ------------------------------------------------------------------ Blade compiler
// Directive table: lower-case name => (expression WITH parentheses or null, state) => PHP.
// Mirrors Illuminate 12's Compiles* traits; the two app-specific directives from AppServiceProvider are included.
const ENDIF = () => '<?php endif; ?>';
const VARS = "array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1])";
const GATE = 'app(\\Illuminate\\Contracts\\Auth\\Access\\Gate::class)';
const uuid = () => '00000000-0000-4000-8000-000000000000';
const loopRegex = /^\( *(.+) +as +(.+)\)$/is;
const split2 = (p) => p.slice(1, -1).split(',', 2);
const S = (p) => (p ? p.slice(1, -1) : '');   // stripParentheses() — Laravel passes null for a bare directive

const DIRECTIVES = {
  // conditionals
  if: (p) => `<?php if${p}: ?>`,
  unless: (p) => `<?php if (! ${p}): ?>`,
  elseif: (p) => `<?php elseif${p}: ?>`,
  else: () => '<?php else: ?>',
  endif: ENDIF, endunless: ENDIF,
  isset: (p) => `<?php if(isset${p}): ?>`, endisset: ENDIF,
  empty: (p) => `<?php if(empty${p}): ?>`, endempty: ENDIF,
  switch: (p, st) => { st.firstCase = true; return `<?php switch${p}:`; },
  case: (p, st) => { if (st.firstCase) { st.firstCase = false; return `case ${p}: ?>`; } return `<?php case ${p}: ?>`; },
  default: () => '<?php default: ?>', endswitch: () => '<?php endswitch; ?>',
  auth: (p) => `<?php if(auth()->guard${p || '()'}->check()): ?>`,
  elseauth: (p) => `<?php elseif(auth()->guard${p || '()'}->check()): ?>`, endauth: ENDIF,
  guest: (p) => `<?php if(auth()->guard${p || '()'}->guest()): ?>`,
  elseguest: (p) => `<?php elseif(auth()->guard${p || '()'}->guest()): ?>`, endguest: ENDIF,
  env: (p) => `<?php if(app()->environment${p}): ?>`, endenv: ENDIF,
  production: () => "<?php if(app()->environment('production')): ?>", endproduction: ENDIF,
  hassection: (p) => `<?php if (! empty(trim($__env->yieldContent${p}))): ?>`,
  sectionmissing: (p) => `<?php if (empty(trim($__env->yieldContent${p}))): ?>`,
  hasstack: (p) => `<?php if (! $__env->isStackEmpty${p}): ?>`,
  can: (p) => `<?php if (${GATE}->check${p}): ?>`, cannot: (p) => `<?php if (${GATE}->denies${p}): ?>`,
  canany: (p) => `<?php if (${GATE}->any${p}): ?>`, elsecan: (p) => `<?php elseif (${GATE}->check${p}): ?>`,
  elsecannot: (p) => `<?php elseif (${GATE}->denies${p}): ?>`, elsecanany: (p) => `<?php elseif (${GATE}->any${p}): ?>`,
  endcan: ENDIF, endcannot: ENDIF, endcanany: ENDIF,
  once: (p) => { const id = p ? p.slice(1, -1) : `'${uuid()}'`; return `<?php if (! $__env->hasRenderedOnce(${id})): $__env->markAsRenderedOnce(${id}); ?>`; },
  endonce: ENDIF,
  checked: (p) => `<?php if${p}: echo 'checked'; endif; ?>`,
  disabled: (p) => `<?php if${p}: echo 'disabled'; endif; ?>`,
  required: (p) => `<?php if${p}: echo 'required'; endif; ?>`,
  readonly: (p) => `<?php if${p}: echo 'readonly'; endif; ?>`,
  selected: (p) => `<?php if${p}: echo 'selected'; endif; ?>`,
  bool: (p) => `<?php echo (${p.slice(1, -1)} ? 'true' : 'false'); ?>`,
  pushif: (p) => { const [a, b] = split2(p); return `<?php if(${a}): $__env->startPush(${b}); ?>`; },
  elsepushif: (p) => { const [a, b] = split2(p); return `<?php $__env->stopPush(); elseif(${a}): $__env->startPush(${b}); ?>`; },
  elsepush: (p) => `<?php $__env->stopPush(); else: $__env->startPush${p}; ?>`,
  endpushif: () => '<?php $__env->stopPush(); endif; ?>',
  // loops
  foreach: (p) => { const m = loopRegex.exec(p); if (!m) throw new Error('Malformed @foreach statement.'); return `<?php $__currentLoopData = ${m[1].trim()}; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as ${m[2].trim()}): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>`; },
  endforeach: () => '<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>',
  forelse: (p, st) => { const m = loopRegex.exec(p); if (!m) throw new Error('Malformed @forelse statement.'); const empty = '$__empty_' + (++st.forElse); return `<?php ${empty} = true; $__currentLoopData = ${m[1].trim()}; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as ${m[2].trim()}): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ${empty} = false; ?>`; },
  empty: (p, st) => { if (p) return `<?php if(empty${p}): ?>`; const empty = '$__empty_' + (st.forElse--); return `<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if (${empty}): ?>`; },
  endforelse: ENDIF,
  for: (p) => `<?php for${p}: ?>`, endfor: () => '<?php endfor; ?>',
  while: (p) => `<?php while${p}: ?>`, endwhile: () => '<?php endwhile; ?>',
  break: (p) => breakContinue(p, 'break'), continue: (p) => breakContinue(p, 'continue'),
  // includes (all strip the outer parentheses, so `make('view', [...], $vars)`)
  each: (p) => `<?php echo $__env->renderEach${p}; ?>`,
  include: (p) => `<?php echo $__env->make(${S(p)}, ${VARS})->render(); ?>`,
  includeif: (p) => `<?php if ($__env->exists(${S(p)})) echo $__env->make(${S(p)}, ${VARS})->render(); ?>`,
  includewhen: (p) => `<?php echo $__env->renderWhen(${S(p)}, ${VARS}); ?>`,
  includeunless: (p) => `<?php echo $__env->renderUnless(${S(p)}, ${VARS}); ?>`,
  includefirst: (p) => `<?php echo $__env->first(${S(p)}, ${VARS})->render(); ?>`,
  includeisolated: (p) => `<?php echo $__env->make(${S(p)})->render(); ?>`,
  // layouts & stacks
  extends: (p, st) => { st.footer.push(`<?php echo $__env->make(${p}, ${VARS})->render(); ?>`); return ''; },
  extendsfirst: (p, st) => { st.footer.push(`<?php echo $__env->first(${p}, ${VARS})->render(); ?>`); return ''; },
  section: (p) => `<?php $__env->startSection${p}; ?>`,
  parent: () => '<?php echo \\Illuminate\\View\\Factory::parentPlaceholder(); ?>',
  yield: (p) => `<?php echo $__env->yieldContent${p}; ?>`,
  show: () => '<?php echo $__env->yieldSection(); ?>',
  append: () => '<?php $__env->appendSection(); ?>',
  overwrite: () => '<?php $__env->stopSection(true); ?>',
  stop: () => '<?php $__env->stopSection(); ?>', endsection: () => '<?php $__env->stopSection(); ?>',
  stack: (p) => `<?php echo $__env->yieldPushContent${p}; ?>`,
  push: (p) => `<?php $__env->startPush${p}; ?>`,
  pushonce: (p) => { const [s, i] = split2(p); const id = (i ?? '').trim() || `'${uuid()}'`; return `<?php if (! $__env->hasRenderedOnce(${id})): $__env->markAsRenderedOnce(${id}); $__env->startPush(${s}); ?>`; },
  endpush: () => '<?php $__env->stopPush(); ?>', endpushonce: () => '<?php $__env->stopPush(); endif; ?>',
  prepend: (p) => `<?php $__env->startPrepend${p}; ?>`,
  prependonce: (p) => { const [s, i] = split2(p); const id = (i ?? '').trim() || `'${uuid()}'`; return `<?php if (! $__env->hasRenderedOnce(${id})): $__env->markAsRenderedOnce(${id}); $__env->startPrepend(${s}); ?>`; },
  endprepend: () => '<?php $__env->stopPrepend(); ?>', endprependonce: () => '<?php $__env->stopPrepend(); endif; ?>',
  fragment: (p) => `<?php $__env->startFragment${p}; ?>`, endfragment: () => '<?php echo $__env->stopFragment(); ?>',
  // helpers, errors, sessions, contexts
  csrf: () => '<?php echo csrf_field(); ?>',
  dd: (p) => `<?php dd${p}; ?>`, dump: (p) => `<?php dump${p}; ?>`,
  method: (p) => `<?php echo method_field${p}; ?>`,
  vite: (p) => `<?php echo app('Illuminate\\Foundation\\Vite')${p}; ?>`,
  vitereactrefresh: () => "<?php echo app('Illuminate\\Foundation\\Vite')->reactRefresh(); ?>",
  error: (p) => `<?php $__errorArgs = [${S(p)}]; $__bag = $errors->getBag($__errorArgs[1] ?? 'default'); if ($__bag->has($__errorArgs[0])) : if (isset($message)) { $__messageOriginal = $message; } $message = $__bag->first($__errorArgs[0]); ?>`,
  enderror: () => '<?php unset($message); if (isset($__messageOriginal)) { $message = $__messageOriginal; } endif; unset($__errorArgs, $__bag); ?>',
  session: (p) => `<?php $__sessionArgs = [${S(p)}]; if (session()->has($__sessionArgs[0])) : if (isset($value)) { $__sessionPrevious[] = $value; } $value = session()->get($__sessionArgs[0]); ?>`,
  endsession: () => '<?php unset($value); if (isset($__sessionPrevious) && !empty($__sessionPrevious)) { $value = array_pop($__sessionPrevious); } if (isset($__sessionPrevious) && empty($__sessionPrevious)) { unset($__sessionPrevious); } endif; unset($__sessionArgs); ?>',
  context: (p) => `<?php $__contextArgs = [${S(p)}]; if (isset($__contextArgs[2])) : if (isset($value)) { $__contextPrevious[] = $value; } $value = context()->get($__contextArgs[0], $__contextArgs[1], $__contextArgs[2]); ?>`,
  endcontext: () => '<?php unset($value); if (isset($__contextPrevious) && !empty($__contextPrevious)) { $value = array_pop($__contextPrevious); } if (isset($__contextPrevious) && empty($__contextPrevious)) { unset($__contextPrevious); } endif; unset($__contextArgs); ?>',
  // raw php, components
  php: (p) => (p ? `<?php ${p.slice(1, -1)}; ?>` : '@php'),
  unset: (p) => `<?php unset${p}; ?>`,
  component: (p) => `<?php $__env->startComponent${p}; ?>`,
  endcomponent: () => '<?php echo $__env->renderComponent(); ?>',
  componentfirst: (p) => `<?php $__env->startComponentFirst${p}; ?>`,
  endcomponentfirst: () => '<?php echo $__env->renderComponent(); ?>',
  slot: (p) => `<?php $__env->slot${p}; ?>`, endslot: () => '<?php $__env->endSlot(); ?>',
  props: (p) => `<?php $attributes ??= new \\Illuminate\\View\\ComponentAttributeBag; foreach (\\Illuminate\\View\\ComponentAttributeBag::extractPropNames(${p}) as $__n) { $$__n = $$__n ?? null; } foreach (array_filter(${p}, 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) { $$__key = $$__key ?? $__value; } ?>`,
  aware: (p) => `<?php foreach (${p} as $__key => $__value) {\n    $__consumeVariable = is_string($__key) ? $__key : $__value;\n    $$__consumeVariable = is_string($__key) ? $__env->getConsumableComponentData($__key, $__value) : $__env->getConsumableComponentData($__value);\n} ?>`,
  // misc
  js: (p) => `<?php echo \\Illuminate\\Support\\Js::from(${p.slice(1, -1)})->toHtml() ?>`,
  json: (p) => { const parts = p.slice(1, -1).split(','); return `<?php echo json_encode(${parts[0]}, ${(parts[1] ?? '').trim() || 15}, ${(parts[2] ?? '').trim() || 512}) ?>`; },
  class: (p) => `class="<?php echo e(\\Illuminate\\Support\\Arr::toCssClasses${p}, false); ?>"`,
  style: (p) => `style="<?php echo e(\\Illuminate\\Support\\Arr::toCssStyles${p}, false); ?>"`,
  lang: (p) => (p ? `<?php $__env->startTranslation${p}; ?>` : '<?php $__env->startTranslation(); ?>'),
  endlang: () => '<?php echo $__env->renderTranslation(); ?>',
  choice: (p) => `<?php echo app('translator')->choice${p}; ?>`,
  inject: (p) => { const segs = p.slice(1, -1).split(','); const v = segs[0].replace(/[\s'"]/g, ''); return `<?php $${v} = app(${segs[1].trim()}); ?>`; },
  use: (p) => `<?php use ${p.replace(/[()]/g, '').trim().replace(/^['"]|['"]$/g, '')}; ?>`,
  // app-specific directives (app/Providers/AppServiceProvider.php)
  rupee: (p) => `<?php echo '₹' . number_format(${p}, 0); ?>`,
  timeago: (p) => `<?php echo ${p} ? (${p})->diffForHumans() : '—'; ?>`,
};
function breakContinue(p, kw) {
  if (p) { const m = /^\(\s*(-?\d+)\s*\)$/.exec(p); return m ? `<?php ${kw} ${Math.max(1, Number(m[1]))}; ?>` : `<?php if${p} ${kw}; ?>`; }
  return `<?php ${kw}; ?>`;
}
// @empty(expr) → if(empty(expr)); bare @empty closes the current @forelse loop.
DIRECTIVES.empty = (p, st) => (p ? `<?php if(empty${p}): ?>` : `<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_${st.forElse--}): ?>`);

const rawPlaceholder = (n) => `@__raw_block_${n}__@`;

function compileComments(v) { return v.replace(/{{--[\s\S]*?--}}/g, ''); }

// Simplified ComponentTagCompiler: <x-name …> / </x-name> / <x-slot…> become the same @component / @slot
// directives Blade emits; attributes are dropped (they only ever become constructor arguments). Replacements keep
// the template's line count so compiled line numbers still point at the Blade source.
const pad = (replaced, replacement) => replacement + '\n'.repeat(Math.max(0, count(replaced) - count(replacement)));
const count = (t) => (t.match(/\n/g) || []).length;

function compileComponentTags(v) {
  let out = '', i = 0;
  for (;;) {
    const open = v.indexOf('<x-', i), close = v.indexOf('</x-', i);
    const next = [open, close].filter((n) => n !== -1).sort((a, b) => a - b)[0];
    if (next === undefined) return out + v.slice(i);
    const isClose = next === close;
    out += v.slice(i, next);
    const end = tagEnd(v, next);
    if (end === -1) return out + v.slice(next);
    const tag = v.slice(next, end + 1);
    i = end + 1;
    if (isClose) { out += pad(tag, tag.startsWith('</x-slot') ? '<?php $__env->endSlot(); ?>' : '<?php echo $__env->renderComponent(); ?>'); continue; }
    const name = /^<x-([\w\-.:]+)/.exec(tag)?.[1] ?? 'unknown';
    const selfClosing = /\/\s*>$/.test(tag);
    let php;
    if (name === 'slot' || name.startsWith('slot:')) {
      const named = /^<x-slot:([\w\-.:]+)/.exec(tag)?.[1] || /\bname\s*=\s*["']([^"']+)["']/.exec(tag)?.[1] || 'slot';
      php = `<?php $__env->slot('${named}'); ?>`;
    } else {
      php = `<?php $__env->startComponent('${name}'); ?>` + (selfClosing ? '<?php echo $__env->renderComponent(); ?>' : '');
    }
    out += pad(tag, php);
  }
}
// Index of the ">" closing a tag, ignoring ">" inside quoted attributes.
function tagEnd(v, from) {
  let q = null;
  for (let i = from + 3; i < v.length; i++) {
    const c = v[i];
    if (q) { if (c === q) q = null; }
    else if (c === '"' || c === "'") q = c;
    else if (c === '>') return i;
  }
  return -1;
}

// Laravel's hasEvenNumberOfParentheses(): count parentheses outside strings and comments.
function evenParens(expr) {
  let open = 0, close = 0;
  for (let i = 0; i < expr.length; i++) {
    const c = expr[i], d = expr[i + 1];
    if (c === "'" || c === '"') { const q = c; for (i++; i < expr.length && expr[i] !== q; i++) if (expr[i] === '\\') i++; }
    else if (c === '/' && d === '/') { while (i < expr.length && expr[i] !== '\n') i++; }
    else if (c === '#') { while (i < expr.length && expr[i] !== '\n') i++; }
    else if (c === '/' && d === '*') { const e = expr.indexOf('*/', i + 2); i = e === -1 ? expr.length : e + 1; }
    else if (c === '(') open++;
    else if (c === ')') close++;
  }
  return open === close;
}

function compileStatements(tpl, st) {
  const re = /\B@(@?\w+(?:::\w+)?)([ \t]*)(\(([\s\S]*?)\))?/g;
  let out = '', pos = 0, m;
  while ((m = re.exec(tpl))) {
    let full = m[0], name = m[1], ws = m[2], paren = m[3] ?? null, expr = m[4] ?? null;
    // Laravel extends a match whose parentheses are unbalanced (a ")" inside a string) up to the next ")".
    while (expr !== null && full.endsWith(')') && !evenParens(full)) {
      const after = tpl.slice(m.index + full.length);
      if (after === '' && tpl !== '') break;
      const k = after.indexOf(')');
      const rest = k === -1 ? after : after.slice(0, k);
      full += rest + ')'; paren += rest + ')'; expr += rest;
      if (k === -1) break;
    }
    let compiled = full;
    if (name.includes('@')) compiled = paren ? name + paren : name;          // @@if → literal @if
    else { const fn = DIRECTIVES[name.toLowerCase()]; if (fn) compiled = fn(paren, st) + (paren ? '' : ws); }
    out += tpl.slice(pos, m.index) + compiled;
    pos = m.index + full.length;
    re.lastIndex = pos;
  }
  return out + tpl.slice(pos);
}

function compileEchos(v) {
  const echo = (wrap) => (m, at, expr, nl) => (at ? m.slice(1) : `<?php echo ${wrap(expr)}; ?>${nl ?? ''}`);
  v = v.replace(/(@)?{!!\s*(.+?)\s*!!}(\r?\n)?/gs, echo((e) => e));
  v = v.replace(/(@)?{{{\s*(.+?)\s*}}}(\r?\n)?/gs, echo((e) => `e(e(${e}))`));
  v = v.replace(/(@)?{{\s*(.+?)\s*}}(\r?\n)?/gs, echo((e) => `e(${e})`));
  return v;
}

export function compileBlade(src) {
  const st = { raw: [], footer: [], forElse: 0, firstCase: false };
  let v = src;
  // storeUncompiledBlocks(): @verbatim and @php blocks are kept out of compilation and restored at the end.
  if (v.includes('@verbatim')) v = v.replace(/(?<!@)@verbatim(\s*)([\s\S]*?)@endverbatim/g, (m, ws, body) => ws + pad(m, rawPlaceholder(st.raw.push(body) - 1)));
  if (v.includes('@php')) v = v.replace(/(?<!@)@php([\s\S]*?)@endphp/g, (m, body) => rawPlaceholder(st.raw.push('<?php' + body + '?>') - 1));
  // token_get_all(): only inline-HTML segments are compiled; literal <?php … ?> blocks pass through untouched.
  const segs = v.split(/(<\?php[\s\S]*?(?:\?>|$)|<\?=[\s\S]*?\?>)/g);
  v = segs.map((seg, idx) => (idx % 2 ? seg : compileEchos(compileStatements(compileComponentTags(compileComments(seg)), st)))).join('');
  for (const [n, body] of st.raw.entries()) v = v.split(rawPlaceholder(n)).join(body);
  if (st.footer.length) v = v.replace(/^\n+/, '') + '\n' + st.footer.reverse().join('\n');
  return v;
}

// ------------------------------------------------------------------ runner
// Parse the compiled PHP; on failure map the line back to the Blade source (line counts are preserved).
export function checkBlade(file, src = fs.readFileSync(file, 'utf8')) {
  const php = compileBlade(src);
  try { parser.parseCode(php, file); return null; }
  catch (e) {
    const line = e.lineNumber || 0;
    return { message: e.message.replace(/^Parse Error\s*:\s*/, ''), line, compiled: (php.split('\n')[line - 1] || '').trim(), source: (src.split('\n')[line - 1] || '').trim() };
  }
}

function walk(p, acc) {
  if (!fs.existsSync(p)) return acc;
  const stat = fs.statSync(p);
  if (stat.isDirectory()) { for (const e of fs.readdirSync(p)) walk(path.join(p, e), acc); return acc; }
  if (/\.blade\.php$/.test(p)) acc.push(p);
  return acc;
}

export function checkFiles(files) {
  let bad = 0;
  for (const f of files) {
    const r = checkBlade(f);
    if (!r) continue;
    bad++;
    console.log(`COMPILE ERROR ${f}${r.line ? ':' + r.line : ''} — ${r.message}`);
    if (r.compiled) console.log(`   compiled: ${r.compiled.slice(0, 160)}`);
    if (r.source && r.source !== r.compiled) console.log(`   blade:    ${r.source.slice(0, 160)}`);
  }
  console.log(bad ? `BLADE COMPILE PROBLEMS: ${bad} (${files.length} files)` : `BLADE COMPILE OK (${files.length} files)`);
  return bad;
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  const args = process.argv.slice(2);
  const print = args.indexOf('--print');
  if (print !== -1) { process.stdout.write(compileBlade(fs.readFileSync(args[print + 1], 'utf8'))); process.exit(0); }
  const targets = args.length ? args : ['resources/views'];
  const files = targets.flatMap((t) => walk(t, []));
  process.exit(checkFiles(files) ? 1 : 0);
}
