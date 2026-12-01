<x-website-layout>
    <x-slot:title>Welcome to Lead365!</x-slot:title>

    <div class="ld-site">
        <section class="trial-wrap">
            <div class="shell" style="max-width:520px;text-align:center">
                <div class="success-progress">
                    <div class="dot">&#10003;</div>
                    <div class="line"></div>
                    <div class="dot">&#10003;</div>
                    <div class="line"></div>
                    <div class="dot">&#10003;</div>
                </div>

                <div class="info-card" style="padding:36px">
                    <div class="success-check">&#10003;</div>
                    <h1 style="font-size:26px;font-weight:800;color:var(--green-950);letter-spacing:-.02em">Welcome to Lead365!</h1>
                    <p class="sub" style="color:var(--muted);margin-top:8px;margin-bottom:22px">Your {{ $trialSuccess['plan'] ?? 'trial' }} trial is active. Let's start capturing leads!</p>

                    @if($trialSuccess)
                        <div style="background:rgba(201,241,88,.14);border:1px solid rgba(14,92,72,.18);border-radius:14px;padding:16px;margin-bottom:22px;text-align:left">
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;font-size:13.5px">
                                <div>
                                    <p style="color:var(--green-700);font-size:11.5px;font-weight:700">Name</p>
                                    <p style="color:var(--green-950);font-weight:600">{{ $trialSuccess['name'] }}</p>
                                </div>
                                <div>
                                    <p style="color:var(--green-700);font-size:11.5px;font-weight:700">Business</p>
                                    <p style="color:var(--green-950);font-weight:600">{{ $trialSuccess['business'] }}</p>
                                </div>
                                <div>
                                    <p style="color:var(--green-700);font-size:11.5px;font-weight:700">Plan</p>
                                    <p style="color:var(--green-950);font-weight:600">{{ $trialSuccess['plan'] }} (Trial)</p>
                                </div>
                                <div>
                                    <p style="color:var(--green-700);font-size:11.5px;font-weight:700">Valid For</p>
                                    <p style="color:var(--green-950);font-weight:600">{{ $trialSuccess['days'] }} days</p>
                                </div>
                            </div>
                        </div>
                    @endif

                    <h3 style="font-size:14.5px;font-weight:700;color:var(--green-950);text-align:left;margin-bottom:10px">Quick Start:</h3>
                    <div class="quick-start">
                        @foreach([
                            ['1', 'Connect your Facebook Page', 'Start syncing Meta leads automatically'],
                            ['2', 'Create a popup widget', 'Capture website visitors with entry/exit popups'],
                            ['3', 'Share a lead form', 'Create and share via WhatsApp or QR code'],
                            ['4', 'Add your first lead', 'Or import existing leads from Excel'],
                        ] as [$step, $title, $desc])
                            <div class="item">
                                <span class="num">{{ $step }}</span>
                                <div>
                                    <b>{{ $title }}</b>
                                    <span>{{ $desc }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <a href="{{ route('dashboard') }}" class="btn btn-lime btn-block" style="font-size:16px;padding:16px">
                        Go to Dashboard
                    </a>
                </div>

                <p style="font-size:13.5px;color:var(--muted);margin-top:18px">
                    Need help? WhatsApp us at
                    <a href="https://wa.me/917275013628" style="color:var(--green-700);font-weight:600">+91 72750 13628</a>
                </p>
            </div>
        </section>
    </div>
</x-website-layout>
