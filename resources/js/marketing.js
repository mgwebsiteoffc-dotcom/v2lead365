// Interactive behavior for the .ld-site marketing pages (home, pricing, industries, etc.).
// Every selector is guarded so this file is safe to load on any page, even ones
// that only render a subset of the marketing sections (e.g. no feature tabs).

document.documentElement.classList.add('ld-js');

document.addEventListener('DOMContentLoaded', () => {
    const reduceMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;

    // sticky header background on scroll
    const header = document.getElementById('ldHeader');
    if (header) {
        const onScroll = () => header.classList.toggle('scrolled', window.scrollY > 10);
        addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    // Keep native details menus mutually exclusive and easy to dismiss.
    const navMenus = [...document.querySelectorAll('.ld-nav-dropdown, .ld-mobile-nav')];
    if (navMenus.length) {
        document.addEventListener('click', (event) => {
            const activeMenu = event.target.closest('.ld-nav-dropdown, .ld-mobile-nav');
            if (!activeMenu) {
                navMenus.forEach((menu) => { menu.open = false; });
                return;
            }
            if (event.target.closest('a')) {
                navMenus.forEach((menu) => { menu.open = false; });
                return;
            }
            if (event.target.closest('summary')) {
                navMenus.forEach((menu) => {
                    if (menu !== activeMenu) menu.open = false;
                });
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') return;
            const openedMenus = navMenus.filter((menu) => menu.open);
            openedMenus.forEach((menu) => { menu.open = false; });
            openedMenus.at(-1)?.querySelector('summary')?.focus();
        });
    }

    // reveal on scroll
    // Fire as soon as the element's top edge enters the viewport (minus a small
    // bottom margin). A ratio threshold such as 0.14 can never be reached by a
    // block taller than ~7x the viewport, which would leave it hidden forever.
    const revealEls = document.querySelectorAll('.ld-site .reveal');
    if (revealEls.length) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('in');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0, rootMargin: '0px 0px -10% 0px' });
        revealEls.forEach((el) => io.observe(el));
    }

    // hero mockup entrance
    const mock = document.getElementById('ldMockup');
    if (mock) {
        new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    setTimeout(() => mock.classList.add('in'), 150);
                }
            });
        }, { threshold: 0.15 }).observe(mock);
    }

    // hero chips auto-rotate
    const chips = [...document.querySelectorAll('#ldHeroChips .chip')];
    if (chips.length && !reduceMotion) {
        let ci = 0;
        setInterval(() => {
            chips[ci].classList.remove('active');
            ci = (ci + 1) % chips.length;
            chips[ci].classList.add('active');
        }, 1600);
    }

    // "why" section: word-by-word scroll reveal
    const whyEl = document.getElementById('ldWhyText');
    if (whyEl) {
        const accents = new Set((whyEl.dataset.accents || '').split(',').filter(Boolean));
        whyEl.innerHTML = whyEl.textContent.trim().split(/\s+/)
            .map((w) => `<span class="w${accents.has(w) ? ' accent' : ''}">${w}</span>`)
            .join(' ');
        const words = [...whyEl.querySelectorAll('.w')];
        const litWords = () => {
            const r = whyEl.getBoundingClientRect();
            const vh = innerHeight;
            const p = Math.min(1, Math.max(0, (vh * 0.82 - r.top) / (vh * 0.55)));
            const n = Math.floor(p * words.length);
            words.forEach((w, i) => w.classList.toggle('lit', i < n));
        };
        addEventListener('scroll', litWords, { passive: true });
        litWords();
    }

    // feature tabs (auto-rotate + click)
    const tabs = [...document.querySelectorAll('.ld-site .tabs .tab')];
    const panels = [...document.querySelectorAll('.ld-site .f-panel')];
    if (tabs.length && panels.length) {
        let ti = 0;
        let auto = null;
        const setTab = (i) => {
            ti = i;
            tabs.forEach((t, j) => t.classList.toggle('active', j === i));
            panels.forEach((p, j) => p.classList.toggle('active', j === i));
        };
        const startAuto = () => reduceMotion ? null : setInterval(() => setTab((ti + 1) % tabs.length), 6000);
        tabs.forEach((t, i) => t.addEventListener('click', () => {
            setTab(i);
            clearInterval(auto);
            auto = startAuto();
        }));
        auto = startAuto();
    }

    // industry tabs
    const iTabs = [...document.querySelectorAll('.ld-site .ind-tab')];
    const iPanels = [...document.querySelectorAll('.ld-site .ind-panel')];
    if (iTabs.length && iPanels.length) {
        iTabs.forEach((t, i) => t.addEventListener('click', () => {
            iTabs.forEach((x, j) => x.classList.toggle('active', j === i));
            iPanels.forEach((p, j) => p.classList.toggle('active', j === i));
        }));
    }

    // FAQ accordion
    document.querySelectorAll('.ld-site .faq-item').forEach((item) => {
        const q = item.querySelector('.faq-q');
        const a = item.querySelector('.faq-a');
        if (!q || !a) return;
        q.addEventListener('click', () => {
            const wasOpen = item.classList.contains('open');
            document.querySelectorAll('.ld-site .faq-item.open').forEach((o) => {
                o.classList.remove('open');
                o.querySelector('.faq-a').style.maxHeight = null;
            });
            if (!wasOpen) {
                item.classList.add('open');
                a.style.maxHeight = a.scrollHeight + 'px';
            }
        });
    });

    // launch timeline: scroll-driven rail fill + active steps + countdown clock
    const tlineEl = document.getElementById('ldTline');
    const railFill = document.getElementById('ldRailFill');
    const clockFace = document.getElementById('ldClockFace');
    const titems = [...document.querySelectorAll('.ld-site .titem')];
    if (tlineEl && railFill && titems.length) {
        const tlineUpdate = () => {
            const r = tlineEl.getBoundingClientRect();
            const p = Math.min(1, Math.max(0, (innerHeight * 0.72 - r.top) / r.height));
            railFill.style.height = (p * 100) + '%';
            const fillY = r.top + p * r.height;
            titems.forEach((it) => {
                const ir = it.getBoundingClientRect();
                it.classList.toggle('active', ir.top + 30 <= fillY);
            });
            if (clockFace) {
                const remaining = Math.round((1 - p) * 15 * 60);
                const m = String(Math.floor(remaining / 60)).padStart(2, '0');
                const s = String(remaining % 60).padStart(2, '0');
                clockFace.textContent = `${m}:${s}`;
            }
        };
        addEventListener('scroll', tlineUpdate, { passive: true });
        tlineUpdate();
    }

    // stat counters (format with Indian digit grouping and keep the data-suffix, e.g. "+")
    const counters = document.querySelectorAll('.ld-site .counter');
    if (counters.length) {
        const formatCounter = (value, suffix) => value.toLocaleString('en-IN') + suffix;
        const cio = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                cio.unobserve(entry.target);
                const el = entry.target;
                const target = +el.dataset.target;
                const suffix = el.dataset.suffix || '';
                if (reduceMotion || !Number.isFinite(target)) {
                    el.textContent = formatCounter(target, suffix);
                    return;
                }
                const duration = 1400;
                const t0 = performance.now();
                const tick = (t) => {
                    const p = Math.min(1, (t - t0) / duration);
                    el.textContent = formatCounter(Math.round(target * (1 - Math.pow(1 - p, 3))), suffix);
                    if (p < 1) requestAnimationFrame(tick);
                };
                requestAnimationFrame(tick);
            });
        }, { threshold: 0.5 });
        counters.forEach((c) => cio.observe(c));
    }

    // "One CRM for every role" tabs (homepage)
    const roleBoxes = document.querySelectorAll('[data-l365-tabs]');
    roleBoxes.forEach((box) => {
        const rTabs = [...box.querySelectorAll('[data-role-tab]')];
        const rPanels = [...box.querySelectorAll('[data-role-panel]')];
        rTabs.forEach((tab) => tab.addEventListener('click', () => {
            const key = tab.dataset.roleTab;
            rTabs.forEach((t) => {
                const on = t === tab;
                t.classList.toggle('is-active', on);
                t.setAttribute('aria-selected', on ? 'true' : 'false');
            });
            rPanels.forEach((p) => {
                const on = p.dataset.rolePanel === key;
                p.classList.toggle('is-active', on);
                if (on) p.removeAttribute('hidden'); else p.setAttribute('hidden', '');
            });
        }));
    });

    // FAQ "View more questions" (homepage)
    const faqToggle = document.querySelector('[data-l365-faq-toggle]');
    if (faqToggle) {
        const section = faqToggle.closest('.l365-faq-section');
        const grid = section?.querySelector('.l365-faq-grid');
        const chevron = (up) => `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${up ? 'm18 15-6-6-6 6' : 'm6 9 6 6 6-6'}"/></svg>`;
        faqToggle.addEventListener('click', () => {
            if (!grid) return;
            const expanded = grid.classList.toggle('is-expanded');
            faqToggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            faqToggle.innerHTML = (expanded ? 'View fewer questions ' : 'View more questions ') + chevron(expanded);
            if (!expanded) section?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }
});
