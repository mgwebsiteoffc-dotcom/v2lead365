<x-website-layout
    title="Thank You"
    meta-description="Thanks for reaching out to Lead365. Our team will contact you shortly."
    :noindex="true"
>
    <style>
        .ty-wrap{position:relative;overflow:hidden;padding:150px 24px 90px;background:radial-gradient(900px 420px at 50% -10%,rgba(201,241,88,.35),transparent 70%),var(--cream);}
        .ty-card{max-width:760px;margin:0 auto;text-align:center;}
        .ty-badge{width:92px;height:92px;margin:0 auto 26px;border-radius:999px;background:var(--lime);display:grid;place-items:center;box-shadow:0 0 0 12px rgba(201,241,88,.28),0 0 0 26px rgba(201,241,88,.12);animation:ty-pop .7s cubic-bezier(.2,1.4,.4,1) both;}
        .ty-badge svg{width:46px;height:46px;stroke:var(--green-950);stroke-width:3.2;fill:none;stroke-linecap:round;stroke-linejoin:round;stroke-dasharray:48;stroke-dashoffset:48;animation:ty-draw .6s .45s ease forwards;}
        .ty-wrap h1{font-size:clamp(34px,5.5vw,56px);font-weight:800;letter-spacing:-.03em;line-height:1.08;color:var(--green-950);}
        .ty-wrap h1 .serif{font-family:var(--serif);font-style:italic;font-weight:400;color:var(--green-700);}
        .ty-lead{max-width:540px;margin:18px auto 0;font-size:17px;color:var(--muted);}
        .ty-steps{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin:48px 0 40px;text-align:left;}
        .ty-step{background:var(--white);border:1px solid rgba(4,35,28,.08);border-radius:var(--radius);padding:22px;}
        .ty-step .n{width:30px;height:30px;border-radius:999px;background:var(--green-950);color:var(--lime);font-size:13px;font-weight:800;display:grid;place-items:center;margin-bottom:14px;}
        .ty-step b{display:block;font-size:15px;color:var(--green-950);margin-bottom:4px;}
        .ty-step span{font-size:13.5px;color:var(--muted);}
        .ty-actions{display:flex;flex-wrap:wrap;gap:12px;justify-content:center;}
        .ty-note{margin-top:26px;font-size:13.5px;color:var(--muted);}
        .ty-note a{color:var(--green-700);font-weight:600;}
        .ty-confetti{position:absolute;inset:0;pointer-events:none;}
        .ty-confetti i{position:absolute;top:-20px;width:9px;height:14px;border-radius:2px;opacity:0;animation:ty-fall 3.4s ease-in forwards;}
        @keyframes ty-pop{from{transform:scale(.3);opacity:0}to{transform:scale(1);opacity:1}}
        @keyframes ty-draw{to{stroke-dashoffset:0}}
        @keyframes ty-fall{0%{opacity:1;transform:translateY(0) rotate(0)}100%{opacity:0;transform:translateY(520px) rotate(540deg)}}
        @media (max-width:720px){.ty-steps{grid-template-columns:1fr}.ty-wrap{padding-top:120px}}
        @media (prefers-reduced-motion:reduce){.ty-badge,.ty-badge svg,.ty-confetti i{animation:none}.ty-badge svg{stroke-dashoffset:0}.ty-confetti{display:none}}
    </style>

    <section class="ty-wrap">
        <div class="ty-confetti" aria-hidden="true">
            @foreach(range(1, 28) as $i)
                <i style="left:{{ ($i * 37) % 100 }}%;background:{{ ['#C9F158', '#0E5C48', '#E4FBA8', '#04231C'][$i % 4] }};animation-delay:{{ number_format(($i % 9) * 0.12, 2) }}s"></i>
            @endforeach
        </div>

        <div class="ty-card">
            <div class="ty-badge">
                <svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
            </div>

            <h1>Thank you! <span class="serif">We've got it.</span></h1>
            <p class="ty-lead">Your request is in. A Lead365 specialist will reach out shortly to help you stop losing leads and get your pipeline running.</p>

            <div class="ty-steps">
                <div class="ty-step"><div class="n">1</div><b>We review your request</b><span>Our team looks at your business and what you want to achieve.</span></div>
                <div class="ty-step"><div class="n">2</div><b>We get in touch</b><span>Expect a call or WhatsApp from us, usually within a few business hours.</span></div>
                <div class="ty-step"><div class="n">3</div><b>You're set up fast</b><span>Meta leads, forms and follow-ups running in about 15 minutes.</span></div>
            </div>

            <div class="ty-actions">
                <a class="btn btn-primary" href="https://wa.me/917275013628?text={{ urlencode('Hi! I just submitted a request on Lead365.') }}" target="_blank" rel="noopener">Chat on WhatsApp <span class="arrow">→</span></a>
                <a class="btn btn-ghost" href="{{ route('website.features') }}">Explore features</a>
                <a class="btn btn-ghost" href="{{ route('website.home') }}">Back to home</a>
            </div>

            <p class="ty-note">Prefer to talk now? Call <a href="tel:+917275013628">+91 72750 13628</a></p>
        </div>
    </section>

    @push('scripts')
        <script>
            if (typeof gtag === 'function') {
                gtag('event', 'thank_you_view', { page_location: window.location.href });
            }
        </script>
    @endpush
</x-website-layout>
