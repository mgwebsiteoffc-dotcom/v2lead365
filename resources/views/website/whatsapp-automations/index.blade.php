<x-website-layout
    title="WhatsApp Automations"
    meta-description="Explore Lead365 WhatsApp workflows for first responses, campaign messaging, and shared conversation follow-up."
    meta-keywords="WhatsApp automation, WhatsApp CRM, WhatsApp campaigns, WhatsApp inbox monitoring"
    :breadcrumbs="[['name' => 'Home', 'url' => route('website.home')], ['name' => 'WhatsApp Automations']]"
>
    <div class="ld-site ft-page">
        <section class="page-hero ft-hero">
            <div class="shell">
                <span class="eyebrow" style="justify-content:center">WhatsApp workflows</span>
                <h1>Make every WhatsApp lead <span class="serif">easier to follow up.</span></h1>
                <p class="sub">Explore practical ways to draft replies, plan campaigns, and keep conversations connected to your sales workflow.</p>
            </div>
        </section>

        <section class="ft-section">
            <div class="shell">
                <div class="ft-card-grid ft-automation-grid">
                    @foreach($automations as $slug => $automation)
                        <a class="ft-card" href="{{ route('website.whatsapp-automations.show', $slug) }}">
                            <span class="ft-card-icon" aria-hidden="true"><x-icon :name="$automation['icon']" :size="22" /></span>
                            <span class="ft-card-category">WhatsApp workflow</span>
                            <h2>{{ $automation['title'] }}</h2>
                            <p>{{ $automation['summary'] }}</p>
                            <span class="ft-card-link">Explore workflow <span aria-hidden="true">→</span></span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="ft-note-section">
            <div class="shell ft-note-card">
                <div class="ft-note-icon" aria-hidden="true"><x-icon name="check-circle" class="h-4 w-4" /></div>
                <div><h2>Use approved channels and respect opt-in</h2><p>Connect only numbers and messaging workflows you are authorised to use. Review WhatsApp Business platform rules and local consent requirements before sending campaigns or automated replies.</p></div>
                <a class="btn btn-ghost" href="{{ route('website.free-tools.show', 'whatsapp-auto-responder') }}">Draft a reply rule <span class="arrow">→</span></a>
            </div>
        </section>
    </div>
</x-website-layout>
