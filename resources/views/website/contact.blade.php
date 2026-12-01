<x-website-layout>
    <x-slot:title>Contact Us</x-slot:title>

    <div class="ld-site">
        <section class="page-hero">
            <div class="shell">
                <h1>Get in <span class="serif">touch.</span></h1>
                <p class="sub">We reply within 2 hours on business days</p>
            </div>
        </section>

        <section class="pricing" style="padding-top:0">
            <div class="shell">
                <div class="contact-grid">
                    <div class="contact-methods">
                        @foreach([
                            ['whatsapp', 'WhatsApp', '+91 7275013628', 'https://wa.me/917275013628', 'Fastest response — usually within 15 minutes'],
                            ['mail', 'Email', 'hello@lead365.in', 'mailto:hello@lead365.in', 'For detailed queries and feature requests'],
                            ['phone-call', 'Phone', '+91 7275013628', 'tel:+917275013628', 'Mon-Sat, 10 AM - 7 PM IST'],
                        ] as [$icon, $label, $value, $link, $desc])
                            <a href="{{ $link }}" class="contact-method">
                                <span class="ico"><x-icon :name="$icon" size="20" /></span>
                                <span>
                                    <b>{{ $label }}</b>
                                    <span class="val">{{ $value }}</span>
                                    <small>{{ $desc }}</small>
                                </span>
                            </a>
                        @endforeach
                    </div>

                    <div class="ld-form">
                        @if(session('success'))
                            <p class="success-note">{{ session('success') }}</p>
                        @endif

                        <form method="POST" action="{{ route('website.contact.submit') }}">
                            @csrf
                            <div class="field">
                                <label for="name">Name</label>
                                <input type="text" name="name" id="name" required>
                            </div>
                            <div class="field">
                                <label for="email">Email</label>
                                <input type="email" name="email" id="email" required>
                            </div>
                            <div class="field">
                                <label for="phone">Phone</label>
                                <input type="tel" name="phone" id="phone">
                            </div>
                            <div class="field">
                                <label for="subject">Subject</label>
                                <input type="text" name="subject" id="subject" required>
                            </div>
                            <div class="field">
                                <label for="message">Message</label>
                                <textarea name="message" id="message" rows="4" required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">Send Message</button>
                        </form>
                    </div>
                </div>
            </div>
        </section>
    </div>
</x-website-layout>
