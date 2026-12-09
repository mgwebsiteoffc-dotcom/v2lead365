<x-website-layout
    :title="$toolData['title']"
    :meta-description="$toolData['meta_description']"
    :meta-keywords="'free lead tools, ' . strtolower($toolData['short_title']) . ', Lead365'"
    :canonical-url="route('website.free-tools.show', $toolData['slug'])"
    :breadcrumbs="[['name' => 'Home', 'url' => route('website.home')], ['name' => 'Free Tools', 'url' => route('website.free-tools.index')], ['name' => $toolData['short_title']]]"
>
    <div class="ld-site ft-page">
        <section class="page-hero ft-hero ft-tool-hero">
            <div class="shell">
                <a class="ft-back-link" href="{{ route('website.free-tools.index') }}">← All free tools</a>
                <span class="eyebrow" style="justify-content:center">{{ $toolData['category'] }} · Free tool</span>
                <h1><span aria-hidden="true"><x-icon :name="$toolData['icon']" :size="28" /></span> {{ $toolData['short_title'] }}</h1>
                <p class="sub">{{ $toolData['detail'] }}</p>
            </div>
        </section>

        <section class="ft-section ft-tool-section">
            <div class="shell">
                <div class="ft-tool-layout">
                    <aside class="ft-tool-copy">
                        <span class="ft-live-label"><i aria-hidden="true"></i> Runs in your browser</span>
                        <h2>Use the tool</h2>
                        <p>{{ $toolData['description'] }}</p>
                        <div class="ft-tool-expectation">
                            <strong>What this page does</strong>
                            @if($toolData['kind'] === 'csv-viewer')
                                <p>Reads a CSV export you select, displays it locally, and lets you download a filtered copy. It does not connect to {{ $toolData['platform'] }} or fetch leads from an account.</p>
                            @elseif($toolData['kind'] === 'lead-distribution')
                                <p>Splits a selected CSV in your browser. Your source file is not uploaded, stored, or sent to Lead365.</p>
                            @elseif($toolData['kind'] === 'whatsapp-bulk-sender' || $toolData['kind'] === 'whatsapp-quick-message')
                                <p>Prepares a WhatsApp link. You review the message in WhatsApp and choose whether to send it; this page never sends messages automatically.</p>
                            @elseif($toolData['kind'] === 'privacy-policy')
                                <p>Creates an editable policy draft from your answers. It is not legal advice; check that it matches your actual practices and local requirements.</p>
                            @elseif($toolData['kind'] === 'lead-capture')
                                <p>Creates copyable front-end form markup. It does not host the form or collect submissions until you connect a backend endpoint.</p>
                            @else
                                <p>Build and export a local configuration draft. This page does not connect to a WhatsApp account or send messages.</p>
                            @endif
                        </div>
                        <div class="ft-trust-points">
                            <span><x-icon name="check" class="h-4 w-4 inline" /> No account needed</span>
                            <span><x-icon name="check" class="h-4 w-4 inline" /> No automatic messaging</span>
                            <span><x-icon name="check" class="h-4 w-4 inline" /> Your choice to export</span>
                        </div>
                    </aside>

                    <div class="ft-workspace" data-tool-kind="{{ $toolData['kind'] }}" @if(isset($toolData['filename'])) data-csv-filename="{{ $toolData['filename'] }}" @endif>
                        @include('website.free-tools.partials.' . $toolData['kind'])
                    </div>
                </div>
            </div>
        </section>

        <section class="ft-section ft-related-section">
            <div class="shell">
                <div class="ft-section-heading">
                    <div>
                        <span class="eyebrow">More utilities</span>
                        <h2>Keep going</h2>
                    </div>
                    <a class="ft-text-link" href="{{ route('website.free-tools.index') }}">View all tools →</a>
                </div>
                <div class="ft-related-grid">
                    @foreach($relatedTools as $slug => $related)
                        <a class="ft-related-card" href="{{ route('website.free-tools.show', $slug) }}">
                            <span aria-hidden="true"><x-icon :name="$related['icon']" :size="16" /></span>
                            <div><strong>{{ $related['short_title'] }}</strong><small>{{ $related['description'] }}</small></div>
                            <span aria-hidden="true">→</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    </div>
</x-website-layout>
