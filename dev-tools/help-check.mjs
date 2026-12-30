// Checks resources/help/articles.json against the real app:
// module keys and nav routes (config/leadflow.php), route names (routes/*.php),
// icon names (components/icon.blade.php), plain text only, and that every live
// module has a help article. Exit code 1 when anything is wrong.
import { readFileSync, readdirSync } from 'node:fs';
import { join } from 'node:path';

const root = process.cwd();
const read = (p) => readFileSync(join(root, p), 'utf8');
const errors = [];
const warnings = [];
const err = (m) => errors.push(m);

// ---- modules and menu groups from config/leadflow.php ----
const cfg = read('config/leadflow.php');
// The top-level key is indented 4 spaces; menu groups also contain a 'modules' key (8 spaces).
const topModules = cfg.indexOf("\n    'modules' => [");
const modulesStart = topModules;
const modules = {};
const modRe = /'([a-z0-9-]+)' => \['label' => '[^']*', 'group' => '\w+', 'icon' => '([^']*)', 'description' => '(?:[^'\\]|\\.)*', 'roles' => (\[[^\]]*\]), 'nav' => (null|\[[^\]]*\]), 'status' => '(\w+)'/g;
for (const m of cfg.slice(modulesStart).matchAll(modRe)) {
  const nav = m[4] === 'null' ? null : m[4].match(/'([^']+)'/g).map((s) => s.slice(1, -1));
  modules[m[1]] = { icon: m[2], roles: m[3].match(/'([^']+)'/g).map((s) => s.slice(1, -1)), nav, status: m[5] };
}
if (Object.keys(modules).length < 20) err(`Only ${Object.keys(modules).length} modules parsed from config/leadflow.php; the parser needs updating.`);
const menuGroupLabel = {};
const groupsBlock = cfg.slice(cfg.indexOf("'menu_groups' => ["), topModules);
if (topModules < 0 || cfg.indexOf("'menu_groups' => [") < 0) err('Could not find menu_groups or modules in config/leadflow.php.');
for (const m of groupsBlock.matchAll(/'(\w+)' => \['label' => '([^']*)'/g)) menuGroupLabel[m[1]] = m[2];

// ---- route names from routes/*.php ----
const routeFiles = readdirSync(join(root, 'routes')).filter((f) => f.endsWith('.php')).map((f) => read(join('routes', f)));
const allRoutes = routeFiles.join('\n');
const literalNames = new Set([...allRoutes.matchAll(/name\('([^']+)'\)/g)].map((m) => m[1]));
const actionNames = new Set([...literalNames].filter((n) => !n.includes('.') && !n.endsWith('.')));
const resources = new Set([...allRoutes.matchAll(/Route::resource\('([^']+)'/g)].map((m) => m[1]));
const standard = new Set(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy']);
function routeExists(name) {
  if (literalNames.has(name)) return true;
  const i = name.lastIndexOf('.');
  if (i < 0) return false;
  const prefix = name.slice(0, i);
  const action = name.slice(i + 1);
  if (literalNames.has(prefix + '.') && actionNames.has(action)) return true;
  if (resources.has(prefix) && standard.has(action)) return true;
  return false;
}

// ---- icon names from components/icon.blade.php ----
const iconNames = new Set([...read('resources/views/components/icon.blade.php').matchAll(/^\s+'([a-z0-9-]+)' => \[/gm)].map((m) => m[1]));

// ---- the help content ----
let doc;
try {
  doc = JSON.parse(read('resources/help/articles.json'));
} catch (e) {
  console.error('articles.json is not valid JSON:', e.message);
  process.exit(1);
}
const groups = doc.groups || [];
const groupKeys = new Set(groups.map((g) => g.key));
if (groupKeys.size !== groups.length) err('Duplicate group keys.');
const articles = doc.articles || [];
const slugs = new Set();
const roleNames = new Set(['admin', 'manager', 'agent']);
const plain = (s) => typeof s === 'string' && !/[<>]/.test(s);

for (const a of articles) {
  const where = `article "${a.slug}"`;
  if (!/^[a-z0-9-]+$/.test(a.slug || '')) err(`${where}: slug must be lowercase letters, digits and dashes.`);
  if (slugs.has(a.slug)) err(`${where}: duplicate slug.`);
  slugs.add(a.slug);
  if (!groupKeys.has(a.group)) err(`${where}: unknown group "${a.group}".`);
  for (const f of ['title', 'summary']) {
    if (typeof a[f] !== 'string' || !a[f].trim()) err(`${where}: missing ${f}.`);
    else if (!plain(a[f])) err(`${where}: ${f} must be plain text (no < or >).`);
  }
  if (a.icon && !iconNames.has(a.icon)) err(`${where}: icon "${a.icon}" is not in components/icon.blade.php.`);
  if (a.roles) for (const r of a.roles) if (!roleNames.has(r)) err(`${where}: unknown role "${r}".`);
  if (a.module) {
    const m = modules[a.module];
    if (!m) err(`${where}: module "${a.module}" is not in config/leadflow.php.`);
    else {
      if (m.status !== 'live') err(`${where}: module "${a.module}" is not live.`);
      if (!m.nav) err(`${where}: module "${a.module}" has no sidebar route, so the help page cannot link to it.`);
      if (a.slug !== a.module) err(`${where}: module articles must use the module key as slug.`);
    }
  }
  if (a.open && !routeExists(a.open)) err(`${where}: route "${a.open}" not found in routes/.`);
  for (const r of a.related || []) if (!slugs.has(r) && !articles.some((x) => x.slug === r)) err(`${where}: related guide "${r}" does not exist.`);
  if (!Array.isArray(a.sections) || a.sections.length === 0) err(`${where}: needs at least one section.`);
  for (const s of a.sections || []) {
    if (typeof s.heading !== 'string' || !s.heading.trim()) err(`${where}: a section has no heading.`);
    const steps = s.steps || [];
    const tips = s.tips || [];
    if (!Array.isArray(steps) || !Array.isArray(tips)) err(`${where}: steps and tips must be lists.`);
    const chat = s.chat || [];
    if (!Array.isArray(chat)) err(`${where}: chat must be a list.`);
    if (steps.length + tips.length + chat.length === 0) err(`${where}: section "${s.heading}" is empty.`);
    for (const line of chat) {
      if (!['Lead', 'AI', 'Team'].includes(line.who)) err(`${where}: chat speaker "${line.who}" must be Lead, AI or Team.`);
      if (!plain(line.text) || !line.text.trim()) err(`${where}: chat line needs plain text.`);
    }
    for (const t of [...steps, ...tips]) {
      if (!plain(t)) err(`${where}: "${t}" must be plain text (no < or >).`);
      if (typeof t !== 'string' || !t.trim()) err(`${where}: empty step or tip.`);
    }
  }
}

// Every live module's sidebar route must exist, because the help page links to it.
for (const [key, m] of Object.entries(modules)) {
  if (m.status === 'live' && m.nav && !routeExists(m.nav[0])) err(`Module "${key}": sidebar route "${m.nav[0]}" not found in routes/.`);
}
// Every live module with a sidebar route should have a help article.
for (const [key, m] of Object.entries(modules)) {
  if (m.status === 'live' && m.nav && !slugs.has(key)) err(`Live module "${key}" has no help article (slug "${key}").`);
}
// Module articles must sit in the same group as the module's menu group.
const menuKeyOf = {};
for (const m of groupsBlock.matchAll(/'(\w+)' => \['label' => '[^']*'[^\]]*'modules' => \[([^\]]*)\]/g)) {
  for (const k of m[2].match(/'([a-z0-9-]+)'/g) || []) menuKeyOf[k.slice(1, -1)] = m[1];
}
for (const a of articles) {
  if (!a.module) continue;
  const expected = menuKeyOf[a.module];
  if (expected && a.group !== expected) warnings.push(`article "${a.slug}": group "${a.group}" differs from the sidebar group "${expected}".`);
}

const moduleArticles = articles.filter((a) => a.module).length;
console.log(`articles: ${articles.length} (${moduleArticles} module articles, ${articles.length - moduleArticles} general)`);
console.log(`live modules with a sidebar page: ${Object.values(modules).filter((m) => m.status === 'live' && m.nav).length}`);
for (const w of warnings) console.log('warning:', w);
if (errors.length) {
  for (const e of errors) console.error('error:', e);
  console.error(`${errors.length} error(s).`);
  process.exit(1);
}
console.log('help content OK');
