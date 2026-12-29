#!/usr/bin/env python3
"""Static preview of the logged-in sidebar (resources/views/layouts/partials/sidebar.blade.php).

Renders the Blade partial with sample data + inline SVG icons, using the compiled
Tailwind build, so the module tree can be inspected in a browser without PHP.
Usage: python3 dev-tools/site-preview/render_sidebar.py  ->  out/sidebar.html
"""
import pathlib, re, shutil, html

ROOT = pathlib.Path(__file__).resolve().parents[2]
OUT = ROOT / 'dev-tools/site-preview/out'
OUT.mkdir(parents=True, exist_ok=True)

# ---- icons -----------------------------------------------------------------
icon_src = (ROOT / 'resources/views/components/icon.blade.php').read_text()
ICONS = {}
for m in re.finditer(r"'([a-z0-9-]+)' => \[\$(stroke|fill), '(.*?)'\],\n", icon_src, re.S):
    kind, body = m.group(2), m.group(3)
    attrs = ('viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"'
             if kind == 'stroke' else 'viewBox="0 0 24 24" fill="currentColor"')
    ICONS[m.group(1)] = (attrs, body)

def svg(name, cls):
    attrs, body = ICONS.get(name, ICONS['grid'])
    return f'<svg class="{cls}" {attrs} aria-hidden="true">{body}</svg>'

# ---- sample data -----------------------------------------------------------
GROUPS = [
    dict(label='Lead Management', icon='users', tone='text-blue-600', open=True, active='Leads',
         features=[('flame', 'Hot leads'), ('users', 'Leads'), ('pipeline', 'Pipeline'), ('bell', 'Follow-ups'), ('phone', 'Call Tracking'), ('target', 'Targets'), ('file-spreadsheet', 'Invoices'), ('bolt', 'Automations')]),
    dict(label='WhatsApp & Campaigns', icon='message-circle', tone='text-emerald-600', open=False, active=None,
         features=[('whatsapp', 'WhatsApp Inbox'), ('megaphone', 'WhatsApp Campaigns'), ('send', 'Bulk Campaigns'), ('link', 'Click-to-WhatsApp Ads'), ('heart', 'Greetings')]),
    dict(label='Work & Tasks', icon='check-circle', tone='text-violet-600', open=False, active=None,
         features=[('check-circle', 'Tasks'), ('calendar', 'Calendar'), ('clock', 'Reminders & Meetings'), ('file', 'Notes'), ('message-square', 'Team Chat'), ('layers', 'Projects'), ('wrench', 'Service')]),
    dict(label='Capture & Tools', icon='plug', tone='text-amber-600', open=False, active=None,
         features=[('form', 'Lead Forms'), ('puzzle', 'Widgets'), ('chart', 'UTM Tracker'), ('plug', 'Integrations')]),
    dict(label='HR & Staff', icon='briefcase', tone='text-rose-600', open=False, active=None,
         features=[('briefcase', 'HRMS'), ('indian-rupee', 'Payroll'), ('user-plus', 'Hiring')]),
]

src = (ROOT / 'resources/views/layouts/partials/sidebar.blade.php').read_text()
src = re.sub(r'@php.*?@endphp', '', src, flags=re.S)

# brand card
src = src.replace("{{ $currentOrganization->name ?? 'Lead365' }}", 'Acme Realty')
src = src.replace("{{ $currentOrganization->plan ?? 'free' }}", 'growth')

# home node
src = re.sub(r"@php \$homeActive = request\(\)->routeIs\('dashboard'\); @endphp", '', src)
home = re.search(r'<a href="\{\{ route\(\'dashboard\'\) \}\}" title="Home".*?</a>', src, re.S).group(0)
home = home.replace('{{ $homeActive ? \'bg-blue-600 ring-blue-600\' : \'group-hover:ring-gray-200\' }}', 'group-hover:ring-gray-200')
home = home.replace('{{ $homeActive ? \'text-white\' : \'text-gray-500\' }}', 'text-gray-500')
home = home.replace('{{ $homeActive ? \'font-semibold text-blue-700\' : \'text-gray-800\' }}', 'text-gray-800')
home = home.replace('<x-icon name="grid" class="h-5 w-5 text-gray-500" />', svg('grid', 'h-5 w-5 text-gray-500'))
src = src.replace(re.search(r'<a href="\{\{ route\(\'dashboard\'\) \}\}" title="Home".*?</a>', src, re.S).group(0), home)

# tree
tree_start = src.index('@foreach ($tree as $group)')
tree_end = src.rindex('@endforeach', 0, src.index('</nav>')) + len('@endforeach')
block = src[tree_start + len('@foreach ($tree as $group)'):tree_end - len('@endforeach')]


class _M:
    def __init__(self, a, b): self.a, self.b = a, b

    def group(self, i): return self.a if i == 0 else self.b


tree_m = _M(src[tree_start:tree_end], block)
rendered = ''
for g in GROUPS:
    b = block
    b = re.sub(r"@php \$open = \$groupOpen\(\$group\); @endphp", '', b)
    b = b.replace("{{ $open ? 'true' : 'false' }}", 'true' if g['open'] else 'false')
    b = b.replace("title=\"{{ $group['description'] }}\"", f'title="{g["label"]}"')
    b = b.replace("{{ $open ? 'text-blue-600' : '' }}", 'text-blue-600' if g['open'] else '')
    b = b.replace(":class=\"open ? 'rotate-0' : '-rotate-90'\"", 'style="transform:rotate(-90deg)"' if not g['open'] else '')
    b = b.replace('<x-icon name="play" class="h-3 w-3" />', svg('play', 'h-3 w-3'))
    b = b.replace("<x-icon :name=\"$group['icon']\" class=\"h-5 w-5 {{ $group['tone'] }}\" />", svg(g['icon'], f"h-5 w-5 {g['tone']}"))
    b = b.replace("{{ $group['label'] }}", html.escape(g['label']))
    feat_m = re.search(r'@foreach \(\$group\[\'features\'\] as \$feature\)(.*?)@endforeach', b, re.S)
    feats = ''
    for icon, label in g['features']:
        active = label == g['active']
        f = feat_m.group(1)
        f = re.sub(r"@php \$featureActive = \$isActive\(\$feature\); @endphp", '', f)
        f = f.replace("{{ $featureActive ? 'bg-blue-50 font-semibold text-blue-700' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}",
                      'bg-blue-50 font-semibold text-blue-700' if active else 'text-gray-600 hover:bg-gray-100 hover:text-gray-900')
        f = f.replace("<x-icon :name=\"$feature['icon']\" class=\"h-4 w-4 shrink-0 {{ $featureActive ? 'text-blue-600' : 'text-gray-400' }}\" />",
                      svg(icon, 'h-4 w-4 shrink-0 ' + ('text-blue-600' if active else 'text-gray-400')))
        f = f.replace("{{ $feature['label'] }}", html.escape(label))
        f = f.replace("{{ route($feature['route']) }}", '#')
        feats += f
    b = b.replace(feat_m.group(0), feats)
    if not g['open']:
        b = re.sub(r'<div x-show="open" x-cloak.*?</div>\s*</div>\s*$', '</div>', b, flags=re.S)
    rendered += b
src = src.replace(tree_m.group(0), rendered)

# remaining php-ish tags
src = re.sub(r'<x-icon :name="\$item\[\'icon\'\]" class="h-4 w-4 shrink-0 \{\{ \$bottomActive \? \'text-blue-600\' : \'text-gray-400\' \}\}" />', svg('settings', 'h-4 w-4 shrink-0 text-gray-400'), src)
src = src.replace('{{ $item[\'label\'] }}', 'Settings').replace("{{ strtoupper(substr($currentUser->name ?? 'U', 0, 1)) }}", 'A')
src = src.replace('{{ $currentUser->name }}', 'Aarav Sharma').replace('{{ $currentUser->role }}', 'admin')
src = re.sub(r'@php.*?@endphp', '', src, flags=re.S)
# bottom links: render two sample rows
bm = re.search(r'@foreach \(\$bottomItems as \$item\)(.*?)@endforeach', src, re.S)
rows = ''
for icon, label in [('settings', 'Settings'), ('life-buoy', 'Help & support'), ('sliders', 'Manage modules')]:
    r = bm.group(1).replace("<x-icon :name=\"$item['icon']\" class=\"h-4 w-4 shrink-0 {{ $bottomActive ? 'text-blue-600' : 'text-gray-400' }}\" />", svg(icon, 'h-4 w-4 shrink-0 text-gray-400'))
    r = r.replace("{{ $item['label'] }}", label)
    rows += r
src = src.replace(bm.group(0), rows)
src = src.replace("{{ Route::has($item['route']) ? route($item['route'], $item['params'] ?? []) : '#' }}", '#')
src = src.replace("{{ $bottomActive ? 'bg-blue-50 font-semibold text-blue-700' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}", 'text-gray-600 hover:bg-gray-100 hover:text-gray-900')
for route in ['dashboard', 'settings.index', 'logout']:
    src = src.replace("{{ route('%s') }}" % route, '#')
src = re.sub(r'\{\{.*?\}\}', '', src)
src = src.replace('@csrf', '').replace(' {{--', ' <!--').replace('--}}', '-->')

css = sorted((ROOT / 'public/build/assets').glob('app-*.css'))[-1]
(OUT / 'assets').mkdir(exist_ok=True)
shutil.copy(css, OUT / 'assets' / css.name)
page = f"""<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="assets/{css.name}"><style>x-cloak{{display:none}}</style></head>
<body class="bg-gray-100"><div class="flex min-h-screen">
{src}
<main class="flex-1 p-8"><h1 class="text-xl font-bold text-gray-800">Page content</h1><p class="text-sm text-gray-500 mt-2">Sidebar preview — module tree like Zoho Creator.</p></main>
</div><script>
// minimal Alpine stand-in so triangles toggle in the preview
document.querySelectorAll('[x-data]').forEach(function(el){{var b=el.querySelector('button');if(!b)return;var open=eval(el.getAttribute('x-data').match(/open:\\s*(true|false)/)[1]);
b.addEventListener('click',function(){{open=!open;var panel=el.querySelector('[x-show]');if(panel)panel.style.display=open?'':'none';var tri=el.querySelector('[x-ignore],[class*=rotate]');if(tri)tri.classList.toggle('-rotate-90',!open);}});
var panel=el.querySelector('[x-show]');if(panel)panel.style.display=open?'':'none';}});
</script></body></html>"""
(OUT / 'sidebar.html').write_text(page)
print('written', OUT / 'sidebar.html', '| leftovers:', re.findall(r'\{\{.*?\}\}|@[a-z]+', page)[:5])
