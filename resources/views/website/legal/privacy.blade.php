<x-website-layout>
    <x-slot:title>Privacy Policy</x-slot:title>

    <div class="ld-site">
        <section class="page-hero" style="padding-bottom:40px">
            <div class="shell">
                <h1 style="font-size:clamp(32px,4.6vw,52px)">Privacy <span class="serif">Policy.</span></h1>
                <p class="sub">Last updated: {{ now()->format('d M Y') }}</p>
            </div>
        </section>

        <section style="padding:0 24px 90px">
            <div class="ld-prose">
                <h2>1. Information We Collect</h2>
                <p>We collect information you provide directly to us, such as your name, email, phone number, and business details when you create an account.</p>

                <h2>2. How We Use Information</h2>
                <p>We use the information to provide and improve our service, send you notifications about your account, and process payments.</p>

                <h2>3. Data Storage</h2>
                <p>Your data is stored securely on servers located in India (AWS Mumbai region). We use encryption for sensitive data.</p>

                <h2>4. Third Party Services</h2>
                <p>We use Razorpay for payments, Meta (Facebook) APIs for lead synchronization, and standard analytics tools. These services have their own privacy policies.</p>

                <h2>5. Data Deletion</h2>
                <p>You can request deletion of your account and all associated data at any time from Settings &rarr; Danger Zone or by contacting us.</p>

                <h2>6. Contact</h2>
                <p>Data Protection Officer: <a href="mailto:privacy@lead365.in">privacy@lead365.in</a></p>
            </div>
        </section>
    </div>
</x-website-layout>
