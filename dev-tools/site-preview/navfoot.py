#!/usr/bin/env python3
"""Render the website navbar + footer partials to static HTML (shared by the preview renderers)."""
import pathlib, re, sys

ROOT = pathlib.Path(__file__).resolve().parents[2]
sys.path.insert(0, str(pathlib.Path(__file__).resolve().parent))
import render as R  # noqa: E402

ROUTES = {
    "route('website.home')": "/", "route('website.features')": "/features", "route('website.pricing')": "/pricing",
    "route('website.contact')": "/contact", "route('website.reviews')": "/reviews", "route('website.use-cases')": "/use-cases",
    "route('website.cities')": "/cities", "route('website.industries')": "/industries", "route('website.help')": "/help",
    "route('blog.index')": "/blog", "route('website.about')": "/about", "route('website.careers')": "/careers",
    "route('login')": "/login", "route('website.free-tools.index')": "/free-tools",
    "route('website.whatsapp-automations.index')": "/whatsapp-automations",
    "route('website.industry', 'real_estate')": "/industries/real-estate", "route('website.industry', 'coaching')": "/industries/coaching",
    "route('website.industry', 'healthcare')": "/industries/healthcare", "route('website.industry', 'ecommerce')": "/industries/ecommerce",
    "route('website.industry', 'b2b_services')": "/industries/b2b-services",
}


def routes_fix(src: str) -> str:
    for k, v in ROUTES.items():
        src = src.replace(k, f"'{v}'")
    src = re.sub(r"route\('website\.feature', '([a-z-]+)'\)", r"'/features/\1'", src)
    src = re.sub(r"route\('([a-z.\-]+)'(?:, \$\w+)?\)", r"'/\1'", src)
    return src


def prep(src: str) -> str:
    src = re.sub(r"\{\{--.*?--\}\}", "", src, flags=re.S)
    src = re.sub(r"@php.*?@endphp", "", src, flags=re.S)          # page-level @php blocks hold static lists we stub in ctx
    src = routes_fix(src).replace('===', '==')
    src = src.replace("route('website.feature', $rSlug)", "'#related'")
    src = re.sub(r"route\('website\.feature', \$(\w+)\)", r"'#'", src)
    src = re.sub(r"request\(\)->routeIs\([^)]*\)", "False", src)
    src = src.replace("@auth", "@if (False)").replace("@endauth", "@endif")
    src = re.sub(r"urlencode\([^)]*\)", "", src)
    src = re.sub(r"\{\{\s*\}\}", "", src)
    src = re.sub(r"\bcount\(", "len(", src)
    src = re.sub(r"__\('([^']*)'\)", r"'\1'", src)
    src = re.sub(r"@foreach\(\['startup-india'.*?as \$badgeKey => \$badge\)", "@foreach ([] as $badgeKey => $badge)", src, flags=re.S)
    src = re.sub(r"str_replace\(':year', date\('Y'\), '[^']*'\)", "'© 2026 Lead365'", src)
    # @elseif / @else chains -> separate @if blocks the mini-evaluator understands
    src = src.replace("@elseif", "@endif\n@if").replace("@else\n", "@endif\n@if (True)\n")
    src = re.sub(r"asset\('([^']+)'\)", r"'/\1'", src)
    src = re.sub(r"config\('languages\.cities'[^)]*\)", "[]", src)
    # dynamic icons -> placeholders the node renderer evaluates
    src = re.sub(r"<x-icon :name=\"\$(\w+)\['icon'\]( \?\? '[a-z-]+')?\"", lambda m: f"<x-icon name=\"{{{{${m.group(1)}['icon']}}}}\"", src)
    src = re.sub(r"<x-icon :name=\"\$(\w+)\"\b", lambda m: f"<x-icon name=\"{{{{${m.group(1)}}}}}\"", src)
    src = src.replace(":size=\"14\"", 'size="14"').replace(":size=\"16\"", 'size="16"').replace(":size=\"18\"", 'size="18"').replace(":size=\"13\"", 'size="13"')
    return src


ctx = R.Ctx(trialUrl='/start-trial', trialCta='Start free trial')
nav_src = routes_fix((ROOT / 'resources/views/website/partials/navbar.blade.php').read_text())
for var in ('featureLinks', 'industryLinks', 'resourceLinks', 'companyLinks'):
    m = re.search(r"\$" + var + r"\s*=\s*\[", nav_src)
    val, _ = R.parse_array(nav_src, nav_src.index('[', m.start()))
    ctx[var] = [v if not (isinstance(v, tuple) and len(v) == 2 and v[0] is None) else v[1] for v in val]
navbar = prep(nav_src)
footer = prep((ROOT / 'resources/views/website/partials/footer.blade.php').read_text())

nav_src = routes_fix((ROOT / 'resources/views/website/partials/navbar.blade.php').read_text())
for var in ('featureLinks', 'industryLinks', 'resourceLinks', 'companyLinks'):
    m = re.search(r"\$" + var + r"\s*=\s*\[", nav_src)
    val, _ = R.parse_array(nav_src, nav_src.index('[', m.start()))
    ctx[var] = [v[1] if (isinstance(v, tuple) and len(v) == 2 and v[0] is None) else v for v in val]
NAVBAR = R.render_icons(R.render_nodes(prep(nav_src), ctx))
FOOTER = R.render_icons(R.render_nodes(prep((ROOT / 'resources/views/website/partials/footer.blade.php').read_text()), ctx))
