<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Lead365 CRM' }} — Never Lose a Lead Again</title>
    <meta name="description" content="{{ $metaDescription ?? 'Lead365 CRM connects with Meta Ads, captures leads from website popups & forms, and manages everything in a simple pipeline. Made for Indian businesses.' }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-white text-gray-800">

    <!-- Navbar -->
    <nav class="fixed top-0 inset-x-0 z-50 bg-white/90 backdrop-blur-lg border-b border-gray-100"
         x-data="{ mobileOpen: false }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Logo -->
       <a href="{{ route('website.home') }}" class="flex items-center gap-2">
    <img src="{{ asset('images/logo.png') }}" alt="Lead365 Logo" class="h-10 w-auto">
</a>

                <!-- Desktop Nav -->
                <div class="hidden md:flex items-center gap-8">
                    @foreach([
                        ['route' => 'website.features', 'label' => 'Features'],
                        ['route' => 'website.pricing', 'label' => 'Pricing'],
                        ['route' => 'website.about', 'label' => 'About'],
                        ['route' => 'website.contact', 'label' => 'Contact'],
                    ] as $item)
                        <a href="{{ route($item['route']) }}"
                           class="text-sm font-medium {{ request()->routeIs($item['route']) ? 'text-blue-600' : 'text-gray-600 hover:text-gray-900' }}">
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </div>

                <!-- CTA -->
                <div class="hidden md:flex items-center gap-3">
                    <a href="{{ route('login') }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">Login</a>
                    <a href="{{ $trialUrl ?? route('website.trial') }}"
                       class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl transition-colors shadow-lg shadow-blue-600/20">
                        {{ isset($siteTrial) && $siteTrial ? 'Start Free Trial — ' . $trialPriceLabel : ($trialCta ?? 'Book a Free Demo') }}
                    </a>
                </div>

                <!-- Mobile -->
                <button @click="mobileOpen = !mobileOpen" class="md:hidden text-gray-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            </div>

            <!-- Mobile Menu -->
            <div x-show="mobileOpen" x-cloak x-transition class="md:hidden pb-4 border-t border-gray-100 mt-2 pt-4">
                <div class="space-y-2">
                    @foreach(['website.features' => 'Features', 'website.pricing' => 'Pricing', 'website.about' => 'About', 'website.contact' => 'Contact'] as $route => $label)
                        <a href="{{ route($route) }}" class="block px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded-lg">{{ $label }}</a>
                    @endforeach
                    <div class="pt-2 border-t border-gray-100 space-y-2">
                        <a href="{{ route('login') }}" class="block px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded-lg">Login</a>
                        <a href="{{ $trialUrl ?? route('website.trial') }}" class="block px-3 py-2.5 bg-blue-600 text-white text-sm font-semibold rounded-xl text-center">
                            {{ isset($siteTrial) && $siteTrial ? 'Start Free Trial — ' . $trialPriceLabel : ($trialCta ?? 'Book a Free Demo') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Content -->
    <main class="pt-16">
        {{ $slot }}
    </main>

    <!-- Footer -->
    <footer class="bg-gray-900 text-gray-400 pt-16 pb-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-8 mb-12">
                <!-- Brand -->
                <div class="col-span-2 md:col-span-1">
                    <div class="flex items-center gap-2 mb-4">
                        <div class="w-8 h-8 bg-blue-600 rounded-lg flex items-center justify-center">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                        </div>
                        <span class="text-lg font-bold text-white">Lead365</span>
                    </div>
                    <p class="text-sm text-gray-500 mb-4">India's simplest CRM for businesses that run Meta Ads.</p>
                    <div class="flex gap-3">
                        <a href="#" class="w-8 h-8 bg-gray-800 rounded-lg flex items-center justify-center hover:bg-gray-700 text-sm">𝕏</a>
                        <a href="#" class="w-8 h-8 bg-gray-800 rounded-lg flex items-center justify-center hover:bg-gray-700 text-sm">in</a>
                        <a href="#" class="w-8 h-8 bg-gray-800 rounded-lg flex items-center justify-center hover:bg-gray-700 text-sm"><x-icon name="instagram" class="h-4 w-4" /></a>
                        <a href="#" class="w-8 h-8 bg-gray-800 rounded-lg flex items-center justify-center hover:bg-gray-700 text-sm"><x-icon name="youtube" class="h-4 w-4" /></a>
                    </div>
                </div>

                <!-- Product -->
                <div>
                    <h4 class="text-white font-semibold text-sm mb-4">Product</h4>
                    <ul class="space-y-2 text-sm">
                        <li><a href="{{ route('website.features') }}" class="hover:text-white">Features</a></li>
                        <li><a href="{{ route('website.pricing') }}" class="hover:text-white">Pricing</a></li>
                        <li><a href="{{ $trialUrl ?? route('website.trial') }}" class="hover:text-white">Start Trial</a></li>
                        <li><a href="{{ route('login') }}" class="hover:text-white">Login</a></li>
                    </ul>
                </div>

                <!-- Industries -->
                <div>
                    <h4 class="text-white font-semibold text-sm mb-4">Industries</h4>
                    <ul class="space-y-2 text-sm">
                        <li>Real Estate</li>
                        <li>Education</li>
                        <li>Healthcare</li>
                        <li>D2C / E-commerce</li>
                        <li>Services</li>
                    </ul>
                </div>

                <!-- Legal -->
                <div>
                    <h4 class="text-white font-semibold text-sm mb-4">Legal</h4>
                    <ul class="space-y-2 text-sm">
                        <li><a href="{{ route('website.terms') }}" class="hover:text-white">Terms of Service</a></li>
                        <li><a href="{{ route('website.privacy') }}" class="hover:text-white">Privacy Policy</a></li>
                        <li><a href="{{ route('website.refund') }}" class="hover:text-white">Refund Policy</a></li>
                        <li><a href="{{ route('website.contact') }}" class="hover:text-white">Contact Us</a></li>
                    </ul>
                </div>
            </div>

            <div class="border-t border-gray-800 pt-8 flex flex-col md:flex-row justify-between items-center gap-4">
                <p class="text-sm text-gray-500">&copy; {{ date('Y') }} Lead365 All rights reserved.</p>
                <p class="text-sm text-gray-400">Made with <x-icon name="heart" class="h-4 w-4 inline" /> in India <x-icon name="flag" class="h-4 w-4 inline" /></p>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>