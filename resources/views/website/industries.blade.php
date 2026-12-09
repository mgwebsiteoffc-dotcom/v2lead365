<x-website-layout
    title="Industries — Lead365 CRM"
    meta-description="Lead365 helps Real Estate, Education, Healthcare, D2C, and B2B service businesses manage Meta leads and convert them faster with a simple CRM."
    meta-keywords="CRM industries India, Real Estate CRM, Healthcare CRM, E-commerce CRM, B2B CRM"
    :schemas="$schemas"
    :breadcrumbs="$breadcrumbs">

    <div class="ld-site">
        <section class="page-hero">
            <div class="shell">
                <span class="eyebrow" style="justify-content:center">Industries</span>
                <h1>Built for businesses that run Meta ads and want <span class="serif">better conversion.</span></h1>
                <p class="sub">See how Lead365 helps Real Estate, Education, Healthcare, D2C, and B2B service teams capture Meta leads, automate follow-up, and close more sales with industry-specific workflows. Pick your industry in Lead365 and the modules businesses like yours use most switch on in one click.</p>
            </div>
        </section>

        <section class="industries" style="margin-top:0;border-radius:0">
            <div class="shell">
                <div class="info-grid">
                    @foreach($industries as $key => $industry)
                        <a href="{{ route('website.industry', $key) }}" class="info-card reveal" style="background:rgba(255,255,255,.05);border-color:rgba(255,255,255,.1)">
                            <div class="ico" style="background:rgba(201,241,88,.12);color:var(--lime)"><x-icon :name="$industry['icon']" size="22" /></div>
                            <h3 style="color:var(--cream)">{{ $industry['label'] }}</h3>
                            <p style="color:rgba(246,244,236,.65)">{{ $industry['subtitle'] }}</p>
                            <span class="tag" style="color:var(--lime)">Read the playbook →</span>
                        </a>
                    @endforeach
                </div>

                <div class="price-card reveal" style="max-width:820px;margin:60px auto 0;text-align:center">
                    <h2 style="color:var(--cream);font-size:clamp(24px,3vw,34px)">Choose the industry path that fits your business</h2>
                    <p style="color:rgba(246,244,236,.65);margin:14px auto 24px;max-width:520px">Every industry page shows the exact Lead365 workflows, features, and results that matter for your business type.</p>
                    <a class="btn btn-lime" href="{{ $trialUrl }}">{{ $trialCta }} <span class="arrow">→</span></a>
                </div>
            </div>
        </section>

        <section class="features">
            <div class="shell" style="text-align:center">
                <span class="eyebrow" style="justify-content:center">How it helps</span>
                <h2 style="margin-top:18px">How Lead365 supports <span class="serif">your industry.</span></h2>
                <p class="sub" style="margin:18px auto 0">Each industry page is designed to explain the exact CRM workflow for your business type, answer common questions, and show what it takes to turn ad leads into customers.</p>

                <div class="info-grid" style="margin-top:44px;text-align:left">
                    <div class="info-card reveal">
                        <h3>Industry-specific playbooks</h3>
                        <p>From property visits to demo bookings, Lead365 maps your lead flow into stages that make sense for your team.</p>
                    </div>
                    <div class="info-card reveal">
                        <h3>Faster responses</h3>
                        <p>Automate WhatsApp replies, reminders, and follow-ups so no lead is left waiting.</p>
                    </div>
                    <div class="info-card reveal">
                        <h3>Better lead insight</h3>
                        <p>Know which campaigns, pages, and enquiries are producing the most qualified leads.</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="faq">
            <div class="shell" style="text-align:center">
                <span class="eyebrow" style="justify-content:center">FAQ</span>
                <h2 style="margin-top:18px">Questions Indian <span class="serif">SMBs ask.</span></h2>
                <div class="faq-list" style="text-align:left">
                    @foreach($faqs as $faq)
                        <div class="faq-item">
                            <button class="faq-q">{{ $faq['q'] }}<span class="fx">+</span></button>
                            <div class="faq-a"><p>{{ $faq['a'] }}</p></div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    </div>
</x-website-layout>
