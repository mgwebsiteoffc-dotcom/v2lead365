<x-website-layout
    title="Lead365 Help Guide"
    meta-description="Find product guides and support resources for Lead365 CRM, lead capture, WhatsApp attribution, and free tools."
    :breadcrumbs="[['name' => 'Home', 'url' => route('website.home')], ['name' => 'Help Guide']]"
>
    <div class="ld-site ft-page">
        <section class="page-hero ft-hero">
            <div class="shell">
                <span class="eyebrow" style="justify-content:center">Help guide</span>
                <h1>Get the next step <span class="serif">unstuck.</span></h1>
                <p class="sub">Browse product information, practical articles, or contact the Lead365 team for help with your setup.</p>
            </div>
        </section>
        <section class="ft-section">
            <div class="shell ft-help-grid">
                <a class="ft-help-card" href="{{ route('website.features') }}"><span aria-hidden="true"><x-icon name="target" class="h-4 w-4" /></span><h2>Product features</h2><p>Review Lead365’s lead capture, pipeline, automation, and attribution features.</p><span class="ft-card-link">Explore features →</span></a>
                <a class="ft-help-card" href="{{ route('blog.index') }}"><span aria-hidden="true"><x-icon name="book-open" class="h-4 w-4" /></span><h2>Guides & articles</h2><p>Find practical notes on lead management, Meta Ads, and WhatsApp follow-up.</p><span class="ft-card-link">Browse the blog →</span></a>
                <a class="ft-help-card" href="{{ route('website.free-tools.index') }}"><span aria-hidden="true"><x-icon name="briefcase" class="h-4 w-4" /></span><h2>Free tools</h2><p>Try browser-based utilities for CSV files, WhatsApp links, and lead forms.</p><span class="ft-card-link">Open the toolkit →</span></a>
                <a class="ft-help-card" href="{{ route('website.contact') }}"><span aria-hidden="true"><x-icon name="user-check" class="h-4 w-4" /></span><h2>Contact support</h2><p>Tell us what you’re trying to set up and our team will point you in the right direction.</p><span class="ft-card-link">Get in touch →</span></a>
                <div class="ft-help-card" id="product-updates"><span aria-hidden="true"><x-icon name="sparkles" class="h-4 w-4" /></span><h2>Product updates</h2><p>We’ll publish product notes and new workflow guides in the Lead365 blog as they’re ready.</p><a class="ft-card-link" href="{{ route('blog.index') }}">Read the latest articles →</a></div>
            </div>
        </section>
    </div>
</x-website-layout>
