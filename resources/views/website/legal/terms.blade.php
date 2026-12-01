<x-website-layout>
    <x-slot:title>Terms of Service</x-slot:title>

    <div class="ld-site">
        <section class="page-hero" style="padding-bottom:40px">
            <div class="shell">
                <h1 style="font-size:clamp(32px,4.6vw,52px)">Terms of <span class="serif">Service.</span></h1>
                <p class="sub">Last updated: {{ now()->format('d M Y') }}</p>
            </div>
        </section>

        <section style="padding:0 24px 90px">
            <div class="ld-prose">
                <h2>1. Acceptance of Terms</h2>
                <p>By accessing and using Lead365 CRM, you agree to be bound by these Terms of Service and all applicable laws. If you do not agree, please do not use our service.</p>

                <h2>2. Service Description</h2>
                <p>Lead365 CRM is a customer relationship management platform designed for Indian businesses that helps manage leads from Meta Ads, website forms, and other sources.</p>

                <h2>3. Accounts</h2>
                <p>You must provide accurate information when creating an account. You are responsible for maintaining the security of your account and password.</p>

                <h2>4. Pricing &amp; Payment</h2>
                <p>All prices are in Indian Rupees (INR) and include GST unless stated otherwise. Subscription fees are billed in advance. Trial pricing is available for first-time users at ₹99 for 30 days.</p>

                <h2>5. Cancellation &amp; Refunds</h2>
                <p>You may cancel your subscription at any time. Refund requests within 7 days of payment are processed within 5-7 business days. After 7 days, no refund is applicable but you may continue using the service until the end of the billing period.</p>

                <h2>6. Data Privacy</h2>
                <p>We respect your privacy. See our <a href="{{ route('website.privacy') }}">Privacy Policy</a> for details on how we collect, use, and protect your data.</p>

                <h2>7. Limitation of Liability</h2>
                <p>Lead365 shall not be liable for any indirect, incidental, special, or consequential damages resulting from your use of the service.</p>

                <h2>8. Contact</h2>
                <p>For any questions about these terms, contact us at <a href="mailto:legal@lead365.in">legal@lead365.in</a></p>
            </div>
        </section>
    </div>
</x-website-layout>
