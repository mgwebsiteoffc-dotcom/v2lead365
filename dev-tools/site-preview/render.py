#!/usr/bin/env python3
"""
Static preview of the marketing homepage (no PHP runtime needed).

Renders resources/views/website/home.blade.php into out/index.html with the
compiled marketing CSS so the design can be reviewed in a browser. Only the
subset of Blade used by that page is supported; data comes from the page's
own PHP array literals (parsed) plus stubs for controller variables.

Usage: python3 dev-tools/site-preview/render.py && python3 -m http.server 8123 --bind 0.0.0.0 -d dev-tools/site-preview/out
"""
import html
import pathlib
import re
import shutil

ROOT = pathlib.Path(__file__).resolve().parents[2]
OUT = pathlib.Path(__file__).resolve().parent / "out"
BLADE = ROOT / "resources/views/website/home.blade.php"
ICONS = ROOT / "resources/views/components/icon.blade.php"

# ---------------------------------------------------------------- PHP arrays
def parse_value(s, i):
    c = s[i]
    if c == "'":
        i += 1
        out = ""
        while s[i] != "'":
            if s[i] == "\\" and s[i + 1] in ("'", "\\"):
                out += s[i + 1]
                i += 2
            else:
                out += s[i]
                i += 1
        return out, i + 1
    if c == "[":
        items, i = parse_array(s, i)
        if items and items[0][0] is not None:
            return {k: v for k, v in items}, i
        return [v for _, v in items], i
    m = re.match(r"-?\d+(\.\d+)?", s[i:])
    if m:
        return (float if "." in m.group() else int)(m.group()), i + m.end()
    for word, val in (("true", True), ("false", False), ("null", None)):
        if s.startswith(word, i):
            return val, i + len(word)
    raise ValueError("cannot parse: " + s[i:i + 40])


def parse_array(s, i):
    assert s[i] == "["
    i += 1
    items = []
    while True:
        while s[i] in " \t\r\n,":
            i += 1
        if s[i] == "]":
            return items, i + 1
        key, i = parse_value(s, i)
        while s[i] in " \t\r\n":
            i += 1
        if s.startswith("=>", i):
            i += 2
            while s[i] in " \t\r\n":
                i += 1
            val, i = parse_value(s, i)
            items.append((key, val))
        else:
            items.append((None, key))


def php_arrays(source):
    """Every `$name = [ ... ];` literal in a PHP block, as a dict."""
    source = re.sub(r"route\('website\.feature', '([a-z-]+)'\)", r"'/features/\1'", source)
    source = re.sub(r"\\App\\Support\\TrialOffer::text\('((?:[^'\\]|\\.)*)'\)", r"'\1'", source)
    found = {}
    for m in re.finditer(r"\$(\w+)\s*=\s*\[", source):
        try:
            value, _ = parse_value(source, m.end() - 1)
            found[m.group(1)] = value
        except Exception as exc:  # noqa: BLE001
            print("skip", m.group(1), exc)
    return found


# ---------------------------------------------------------------- icons
def load_icons():
    src = ICONS.read_text()
    icons = {}
    for m in re.finditer(r"'([a-z0-9-]+)' => \[\$(stroke|\$fill), '(.*?)'\],", src, re.S):
        name, kind, body = m.groups()
        icons[name] = (kind, body.replace("\\'", "'"))
    return icons


ICONS_MAP = load_icons()
SVG_ATTRS = {
    "stroke": 'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"',
    "fill": 'viewBox="0 0 24 24" fill="currentColor"',
}


def icon(name, size=20, cls=""):
    kind, body = ICONS_MAP.get(name, ICONS_MAP["grid"])
    c = f' class="{cls}"' if cls else ""
    return f'<svg width="{size}" height="{size}" {SVG_ATTRS[kind]}{c} aria-hidden="true">{body}</svg>'


# ---------------------------------------------------------------- template
class Ctx(dict):
    def get(self, key, default=None):
        return dict.get(self, key, default)


def to_py(expr):
    """Translate the small PHP expressions used in the page into Python."""
    e = expr.strip()
    e = re.sub(r"\$loop->first", "ctx.get('__first__')", e)
    e = re.sub(r"\$loop->even", "ctx.get('__even__')", e)
    e = re.sub(r"array_slice\(\$(\w+),\s*0,\s*(\d+)(?:,\s*true)?\)", r"list(ctx.get('\1').items())[:\2] if isinstance(ctx.get('\1'), dict) else ctx.get('\1')[:\2]", e)
    e = re.sub(r"strtoupper\(substr\(\$(\w+)\['(\w+)'\], 0, 2\)\)", r"str(ctx.get('\1').get('\2', ''))[:2].upper()", e)
    e = re.sub(r"ctx\.get\('(\w+)'\)\.get\('(\w+)'\)\['(\w+)'\]", r"ctx.get('\1')['\3'].get('\2')", e)
    e = re.sub(r"number_format\(([^()]*(?:\([^()]*\))?[^()]*)\)", r"format_num(\1)", e)
    e = re.sub(r"\$(\w+)->isNotEmpty\(\)", r"len(ctx.get('\1')) > 0", e)
    e = re.sub(r"\$(\w+)->isEmpty\(\)", r"len(ctx.get('\1')) == 0", e)
    e = re.sub(r"\$(\w+)->take\((\d+)\)", r"ctx.get('\1')[:\2]", e)
    e = e.replace("->values()", "")
    e = re.sub(r"!empty\((.*)\)$", r"bool(\1)", e.strip())
    e = re.sub(r"(?<!!)empty\((.*)\)$", r"(not bool(\1))", e.strip())
    e = re.sub(r"isset\(([^)]*)\)", r"all(v is not None for v in [\1])", e)
    e = re.sub(r"\s\.\s", " + ", e)
    e = re.sub(r"\$(\w+)->(\w+)", r"ctx.get('\1')['\2']", e)
    e = re.sub(r"\$(\w+)", r"ctx.get('\1')", e)
    e = e.replace("??", "if_missing")
    return e


def php_eval(expr, ctx):
    """Evaluate one PHP-ish expression from the page."""
    e = expr.strip()
    m = re.match(r"\$(\w+)\['avatar'\] \?\? strtoupper\(substr\(\$(\w+)\['(\w+)'\], 0, 2\)\)$", e)
    if m:
        return ctx.get(m.group(1)).get("avatar") or str(ctx.get(m.group(2)).get(m.group(3), ""))[:2].upper()
    # Ternary at top level: cond ? a : b  (ignore the "??" coalesce operator)
    if "?" in e.replace("??", "") and ":" in e:
        cond, rest = e.replace("??", "\x00").split("?", 1)
        a, b = rest.split(":", 1)
        truthy = php_eval(cond.replace("\x00", "??"), ctx)
        return php_eval(a.replace("\x00", "??"), ctx) if truthy else php_eval(b.replace("\x00", "??"), ctx)

    code = to_py(e)
    # X['k'] ?? default  ->  X.get('k', default)
    code = re.sub(r"ctx\.get\('(\w+)'\)\['(\w+)'\] if_missing ([^\)]+?)(?=\)|$)", r"ctx.get('\1').get('\2', \3)", code)
    if "if_missing" in code:
        left, right = code.split("if_missing", 1)
        try:
            value = eval(left.strip(), {"ctx": ctx, "len": len})
        except Exception:  # noqa: BLE001
            value = None
        return value if value is not None else eval(right.strip(), {"ctx": ctx})

    env = {
        "ctx": ctx,
        "format_num": lambda n, *a: f"{int(n):,}",
        "list": list,
        "str": str,
        "int": int,
        "isinstance": isinstance,
        "dict": dict,
        "range": range,
    }
    try:
        return eval(code, env)  # noqa: S307 — local preview tool only
    except Exception:
        print("EXPR FAILED:", expr.strip()[:120], "=>", code[:160])
        raise


def balanced_parens(src, start):
    """The balanced (...) group that starts at or after `start`."""
    i = src.index("(", start)
    depth = 0
    for j in range(i, len(src)):
        if src[j] == "(":
            depth += 1
        elif src[j] == ")":
            depth -= 1
            if depth == 0:
                return src[i:j + 1]
    raise ValueError("unbalanced parens")


def render_nodes(src, ctx):
    out = []
    pos = 0
    pattern = re.compile(r"(@foreach|@if|@for|@endforeach|@endif|@endfor|@php|\{\{)")
    stack = []  # (kind, body_start)
    while True:
        m = pattern.search(src, pos)
        if not m:
            out.append(src[pos:])
            break
        out.append(src[pos:m.start()])
        tok = m.group(1)
        if tok == "@php":
            end = src.index("@endphp", m.end()) + len("@endphp")
            pos = end
            continue
        if tok == "{{":
            end = src.index("}}", m.end())
            expr = src[m.end():end]
            val = php_eval(expr, ctx)
            out.append(html.escape(str(val)) if val is not None else "")
            pos = end + 2
            continue
        if tok in ("@foreach", "@if", "@for"):
            # find the matching end directive
            depth = 1
            scan = m.end()
            rx = re.compile(r"@(foreach|if|for)\b|@(endforeach|endif|endfor)\b")
            while depth:
                mm = rx.search(src, scan)
                depth += 1 if mm.group(1) else -1
                scan = mm.end()
            body = src[m.end():scan - len(mm.group(0))]
            head = balanced_parens(src, m.end())
            if tok == "@foreach":
                fm = re.match(r"\s*\((.*?)\)\s*$", head, re.S)
                clause = fm.group(1)
                if " as " in clause:
                    arr_expr, _, target = clause.partition(" as ")
                else:
                    arr_expr, target = clause, None
                items = php_eval(arr_expr, ctx)
                if isinstance(items, dict):
                    items = list(items.items())
                for idx, item in enumerate(items):
                    sub = Ctx(ctx)
                    sub["__first__"] = idx == 0
                    sub["__even__"] = idx % 2 == 1
                    if target and target.strip().startswith("["):
                        names = [n.strip("$ ") for n in target.strip()[1:-1].split(",")]
                        for n, v in zip(names, item):
                            sub[n] = v
                    elif "=>" in target:
                        k, _, v = target.partition("=>")
                        pair = item if isinstance(item, tuple) and len(item) == 2 else (idx, item)
                        sub[k.strip("$ ")] = pair[0]
                        sub[v.strip("$ ")] = pair[1]
                    else:
                        sub[target.strip("$ ")] = item
                    out.append(render_nodes(body, sub))
            elif tok == "@if":
                cond = php_eval(head[1:-1].strip() if head.startswith("(") else head.strip(), ctx)
                if cond:
                    out.append(render_nodes(body, ctx))
            else:  # @for
                fm = re.match(r"\s*\(\s*\$(\w+)\s*=\s*(\d+)\s*;\s*\$\1\s*<=\s*(\d+)\s*;", head)
                var, lo, hi = fm.group(1), int(fm.group(2)), int(fm.group(3))
                for i in range(lo, hi + 1):
                    sub = Ctx(ctx)
                    sub[var] = i
                    out.append(render_nodes(body, sub))
            pos = scan
            continue
        raise RuntimeError("unbalanced " + tok)
    return "".join(out)


def render_icons(markup):
    def repl(m):
        tag = m.group(0)
        name = re.search(r":?name=\"([^\"]+)\"", tag).group(1)
        size = re.search(r":?size=\"(\d+)\"", tag)
        cls = re.search(r"(?<!:)class=\"([^\"]*)\"", tag)
        return icon(name, int(size.group(1)) if size else 20, cls.group(1) if cls else "")

    # :name="$var" needs the context — handled earlier by substituting known values
    return re.sub(r"<x-icon\b[^>]*/>", repl, markup)


def main():
    src = BLADE.read_text()
    data = php_arrays(src)

    stories = data["placeholderStories"]
    ctx = Ctx(
        businesses="2,400",
        leadsCaptured="1,20,000",
        homePlans=[
            {"slug": "starter", "name": "Starter", "description": "For a founder and one teammate starting with ads.", "formatted_monthly_price": "₹0", "monthly_price": 0, "annual_savings": 0, "annual_savings_percent": 0, "leads_limit": 500, "users_limit": 2},
            {"slug": "pro", "name": "Pro", "description": "For small teams that want WhatsApp inbox and automations.", "formatted_monthly_price": "₹1,499", "monthly_price": 1499, "annual_savings": 1, "annual_savings_percent": "20", "leads_limit": -1, "users_limit": 10},
            {"slug": "business", "name": "Business", "description": "For growing teams with AI agents, targets and HR.", "formatted_monthly_price": "₹3,999", "monthly_price": 3999, "annual_savings": 1, "annual_savings_percent": "20", "leads_limit": -1, "users_limit": -1},
        ],
        logoClients=[],
        stats={},
        problems=data["problems"],
        steps=data["steps"],
        pillars=data["pillars"],
        features=data["features"],
        integrations=data["integrations"],
        faqs=data["faqs"],
        stories=stories[:6],
        industryHighlights=[
            ("real_estate", {"label": "Real Estate", "icon": "home", "hero": "Convert more property enquiries from Meta and website leads."}),
            ("coaching", {"label": "Education / Coaching", "icon": "graduation-cap", "hero": "Turn student enquiries into admissions with fast follow-up."}),
            ("healthcare", {"label": "Healthcare / Clinics", "icon": "heart-pulse", "hero": "Answer patient enquiries the same day and fill the appointment book."}),
            ("ecommerce", {"label": "D2C & E-commerce", "icon": "shopping-bag", "hero": "Turn order and catalogue enquiries into repeat customers."}),
            ("b2b_services", {"label": "B2B Services", "icon": "briefcase", "hero": "Qualify and nurture high-intent B2B leads until they book a call."}),
        ],
        trialUrl="/start-trial",
        trialCta="Start free trial",
    )

    # Blade comments, then the layout wrapper -> plain HTML document
    src = re.sub(r"\{\{--.*?--\}\}", "", src, flags=re.S)
    src = re.sub(r"<x-website-layout\b.*?>", "@php_removed@", src, count=1, flags=re.S)
    src = src.replace("</x-website-layout>", "")
    # routes
    routes = {
        "route('website.contact')": "/contact",
        "route('website.pricing')": "/pricing",
        "route('website.features')": "/features",
        "route('website.industries')": "/industries",
        "route('website.reviews')": "/reviews",
        "route('website.feature', 'meta-lead-ads')": "/features/meta-lead-ads",
    }
    for k, v in routes.items():
        src = src.replace(k, f"'{v}'")
    src = re.sub(r"route\('website\.feature', '([a-z-]+)'\)", r"'/features/\1'", src)
    src = src.replace("route('website.industry', $slug)", "ctx.get('slug')")
    # dynamic icons inside loops: :name="$x['icon']" / :name="$card['icon']"
    src = re.sub(r"<x-icon :name=\"\$(\w+)\['icon'\]( \?\? '[a-z-]+')?\"", lambda m: f"<x-icon name=\"{{{{${m.group(1)}['icon']}}}}\"", src)

    body = render_nodes(src, ctx)
    body = render_icons(body)
    body = body.replace("@php_removed@", "")
    try:
        from navfoot import NAVBAR, FOOTER  # noqa: E402  (shared shell renderer)
    except Exception as e:  # pragma: no cover
        NAVBAR = FOOTER = f"<!-- shell skipped: {e} -->"

    OUT.mkdir(exist_ok=True)
    css = sorted((ROOT / "public/build/assets").glob("marketing-*.css"), key=lambda p: p.stat().st_mtime)[-1]
    shutil.copy(css, OUT / "marketing.css")
    page = f"""<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1"><title>Lead365 — homepage preview</title>
<link rel="stylesheet" href="marketing.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Instrument+Serif:ital@0;1&display=swap" rel="stylesheet">
<style>body{{font-family:Inter,system-ui,sans-serif}}</style></head>
<body class="ld-site ld-marketing-body ld-home-body">{NAVBAR}<main>{body}</main>{FOOTER}</body></html>"""
    (OUT / "index.html").write_text(page)
    leftover = re.findall(r"(@[a-z]+\b|\{\{)", body)
    print("written", OUT / "index.html", "| leftovers:", leftover[:10])


if __name__ == "__main__":
    main()
