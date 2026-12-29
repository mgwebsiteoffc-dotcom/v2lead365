#!/usr/bin/env python3
"""Static preview of a website feature page (Kraya-style inner page) with the new navbar + footer.

Usage: python3 dev-tools/site-preview/render_feature.py [slug]  ->  out/feature-<slug>.html
"""
import json, pathlib, re, shutil, sys

ROOT = pathlib.Path(__file__).resolve().parents[2]
sys.path.insert(0, str(pathlib.Path(__file__).resolve().parent))
import render as R  # noqa: E402  (homepage renderer helpers)

OUT = ROOT / 'dev-tools/site-preview/out'
slug = sys.argv[1] if len(sys.argv) > 1 else 'ai-qualification'
features = json.loads((ROOT / 'resources/data/product-features.json').read_text())
feature = features[slug]
feature.setdefault('process_intro', f"Here is the exact path a lead takes through {feature['name']}, from the moment a customer responds to the moment your team acts on it.")
feature.setdefault('aside_text', 'Connect your Meta Page and website, import existing leads with a CSV, and see the pipeline fill up in minutes.')
feature.setdefault('final_text', f"Bring Meta ads, WhatsApp and website leads into one shared pipeline, with {feature['name']} switched on from day one.")
related = {s: features[s] for s in feature.get('related', []) if s in features}

ctx = R.Ctx(feature=feature, related=related, faqs=feature['faqs'], stats={'businesses': '2,400', 'leads_captured': '1,20,000'},
            trialUrl='/start-trial', trialCta='Start free trial', slug=slug,
            featureIcons=['check-circle', 'bolt', 'clock', 'users', 'shield-check', 'chart', 'bell', 'download'],
            whyItems=[
                {'title': 'Built for WhatsApp first', 'text': 'Your customers already message you on WhatsApp. Lead365 runs the whole sales workflow on the same thread, on the official Business API.'},
                {'title': 'Live in about 30 minutes', 'text': 'Connect your number, import leads with a CSV and switch on the modules you need. No developer, no week-long onboarding.'},
                {'title': 'Modular, not monolithic', 'text': 'Start with leads and pipeline. Add campaigns, HR or payroll later. Every module shares the same contacts and settings.'},
                {'title': 'Humans on WhatsApp', 'text': 'Support answers on WhatsApp in working hours, in your language. Setup help is included in every plan.'},
            ])

from navfoot import NAVBAR, FOOTER, prep as _prep, routes_fix  # noqa: E402


def prep(src):
    src = _prep(src)
    src = src.replace("isset($feature['process_title'])", str('process_title' in feature))
    return re.sub(r"\{\{ (\$feature\['(\w+)'\]) \?\? '[^}]*?' \}\}", r"{{ \1 }}", src)


page = prep((ROOT / 'resources/views/website/feature.blade.php').read_text())
page = re.sub(r"<x-website-layout\b.*?>", "", page, count=1, flags=re.S).replace("</x-website-layout>", "")

parts = []
for name, src in (('page', page),):
    try:
        body = R.render_nodes(src, ctx)
    except Exception as e:
        for m in re.finditer(r"@foreach\s*\((.*?)\)", src):
            expr = m.group(1).split(' as ')[0]
            try:
                print('   ', expr[:50], '->', type(R.php_eval(expr, ctx)).__name__)
            except Exception as e2:
                print('   ', expr[:50], 'ERR', e2)
        raise
    body = R.render_icons(body)
    left = re.findall(r"(@[a-z]+\b|\{\{)", body)
    print(f"{name}: leftovers {left[:8]}")
    parts.append(body)

OUT.mkdir(exist_ok=True)
css = sorted((ROOT / 'public/build/assets').glob('marketing-*.css'), key=lambda p: p.stat().st_mtime)[-1]
shutil.copy(css, OUT / 'marketing.css')
html = f"""<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1"><title>{feature['name']} — Lead365 preview</title>
<link rel="stylesheet" href="marketing.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>[x-cloak]{{display:none}} body{{font-family:Inter,system-ui,sans-serif}}</style></head>
<body class="ld-site ld-marketing-body">{NAVBAR}<main>{parts[0]}</main>{FOOTER}
<script>
// preview stand-in for Alpine mega menus
document.querySelectorAll('.kr-mega-wrap').forEach(function(w){{var b=w.querySelector('button'),p=w.querySelector('.kr-mega');var set=function(o){{p.style.display=o?'':'none';b.setAttribute('aria-expanded',o?'true':'false');}};
set(false);w.addEventListener('mouseenter',function(){{set(true)}});w.addEventListener('mouseleave',function(){{set(false)}});b.addEventListener('click',function(){{set(p.style.display==='none')}});}});
document.querySelectorAll('.faq-q').forEach(function(q){{q.addEventListener('click',function(){{q.parentElement.classList.toggle('open');}});}});
</script></body></html>"""
(OUT / f'feature-{slug}.html').write_text(html)
print('written', OUT / f'feature-{slug}.html')
