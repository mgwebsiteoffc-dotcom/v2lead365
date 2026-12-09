<x-website-layout
    title="Careers at Lead365"
    meta-description="Learn about working with Lead365 and contact the team about future opportunities."
    :breadcrumbs="[['name' => 'Home', 'url' => route('website.home')], ['name' => 'Careers']]"
>
    <div class="ld-site ft-page">
        <section class="page-hero ft-hero">
            <div class="shell">
                <span class="eyebrow" style="justify-content:center">Careers</span>
                <h1>Help Indian businesses <span class="serif">make every lead count.</span></h1>
                <p class="sub">We build practical software for teams that need to capture, organise, and follow up with customers.</p>
            </div>
        </section>
        <section class="ft-section">
            <div class="shell">
                <div class="ft-empty-page ft-careers-card">
                    <span aria-hidden="true"><x-icon name="heart" class="h-4 w-4" /></span>
                    <h2>No open roles are listed right now</h2>
                    <p>We don’t have a public vacancies board at the moment. If you’d like to be considered for future opportunities, send our team a note with your area of interest and a link to your work.</p>
                    <a class="btn btn-primary" href="{{ route('website.contact') }}">Contact the team <span class="arrow">→</span></a>
                </div>
            </div>
        </section>
    </div>
</x-website-layout>
