<x-website-layout
    title="Free Lead & WhatsApp Tools"
    meta-description="Try Lead365’s free browser-first tools for lead CSVs, WhatsApp links, privacy-policy drafts, lead forms, and rep distribution."
    meta-keywords="free lead tools, Facebook leads viewer, LinkedIn leads viewer, WhatsApp tools, lead distribution"
    :breadcrumbs="[['name' => 'Home', 'url' => route('website.home')], ['name' => 'Free Tools']]"
>
    <div class="ld-site ft-page">
        <section class="page-hero ft-hero">
            <div class="shell">
                <span class="eyebrow" style="justify-content:center">Lead365 Free Tools</span>
                <h1>Small tools. <span class="serif">Less busywork.</span></h1>
                <p class="sub">Useful browser-first utilities for lead follow-up, WhatsApp and campaign operations. No account needed for these tools.</p>
            </div>
        </section>

        <section class="ft-section">
            <div class="shell">
                <div class="ft-section-heading">
                    <div>
                        <span class="eyebrow">The toolkit</span>
                        <h2>Choose a free tool</h2>
                    </div>
                    <p>Files and drafts stay in your browser unless you choose to open WhatsApp or download an export.</p>
                </div>

                <div class="ft-card-grid">
                    @foreach($tools as $slug => $tool)
                        <a class="ft-card" href="{{ route('website.free-tools.show', $slug) }}">
                            <span class="ft-card-icon" aria-hidden="true"><x-icon :name="$tool['icon']" :size="22" /></span>
                            <span class="ft-card-category">{{ $tool['category'] }}</span>
                            <h3>{{ $tool['short_title'] }}</h3>
                            <p>{{ $tool['description'] }}</p>
                            <span class="ft-card-link">Open tool <span aria-hidden="true">→</span></span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="ft-note-section">
            <div class="shell ft-note-card">
                <div class="ft-note-icon" aria-hidden="true"><x-icon name="lock" class="h-4 w-4" /></div>
                <div>
                    <h2>Made to keep your working data local</h2>
                    <p>CSV tools process files in your browser. WhatsApp utilities open an official chat for you to review and send manually. The policy and form builders create drafts—not legal advice or a hosted lead inbox.</p>
                </div>
                <a class="btn btn-ghost" href="{{ route('website.features') }}">Explore Lead365 CRM <span class="arrow">→</span></a>
            </div>
        </section>
    </div>
</x-website-layout>
