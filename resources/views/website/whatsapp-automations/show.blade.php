<x-website-layout
    :title="$automationData['title'] . ' for Lead365'"
    :meta-description="$automationData['summary']"
    :meta-keywords="'WhatsApp automation, ' . strtolower($automationData['title']) . ', Lead365 CRM'"
    :canonical-url="route('website.whatsapp-automations.show', $automationData['slug'])"
    :breadcrumbs="[['name' => 'Home', 'url' => route('website.home')], ['name' => 'WhatsApp Automations', 'url' => route('website.whatsapp-automations.index')], ['name' => $automationData['title']]]"
>
    <div class="ld-site ft-page">
        <section class="page-hero ft-hero ft-tool-hero">
            <div class="shell">
                <a class="ft-back-link" href="{{ route('website.whatsapp-automations.index') }}">← All WhatsApp automations</a>
                <span class="eyebrow" style="justify-content:center">WhatsApp workflow</span>
                <h1><span aria-hidden="true"><x-icon :name="$automationData['icon']" :size="28" /></span> {{ $automationData['title'] }}</h1>
                <p class="sub">{{ $automationData['summary'] }}</p>
            </div>
        </section>

        <section class="ft-section">
            <div class="shell">
                <div class="ft-feature-panel">
                    <div>
                        <span class="ft-card-category">How this fits into Lead365</span>
                        <h2>{{ $automationData['title'] }}</h2>
                        <p>{{ $automationData['details'] }}</p>
                    </div>
                    <div class="ft-feature-checklist">
                        @foreach($automationData['points'] as $point)
                            <div><span aria-hidden="true"><x-icon name="check" class="h-4 w-4" /></span>{{ $point }}</div>
                        @endforeach
                        <a class="btn btn-primary" href="{{ route('website.free-tools.show', $automationData['tool']) }}">
                            @if($automationData['slug'] === 'auto-responder')
                                Open the free rule builder
                            @elseif($automationData['slug'] === 'campaigns')
                                Prepare manual WhatsApp chats
                            @else
                                Start with a WhatsApp tool
                            @endif
                            <span class="arrow">→</span>
                        </a>
                    </div>
                </div>

                <div class="ft-related-section">
                    <div class="ft-section-heading"><div><span class="eyebrow">Related workflows</span><h2>Explore more</h2></div></div>
                    <div class="ft-related-grid">
                        @foreach($relatedAutomations as $slug => $related)
                            <a class="ft-related-card" href="{{ route('website.whatsapp-automations.show', $slug) }}">
                                <span aria-hidden="true"><x-icon :name="$related['icon']" :size="16" /></span>
                                <div><strong>{{ $related['title'] }}</strong><small>{{ $related['summary'] }}</small></div>
                                <span aria-hidden="true">→</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    </div>
</x-website-layout>
