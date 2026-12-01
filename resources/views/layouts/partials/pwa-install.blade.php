<!-- PWA install banner (state lives in the Alpine 'pwa' store, see resources/js/pwa.js) -->
<div x-data x-cloak x-show="$store.pwa.showBanner" x-transition
     class="mb-4 p-4 bg-blue-50 border border-blue-200 rounded-xl flex items-center gap-3">
    <img src="/android-chrome-192x192.png" alt="" class="w-10 h-10 rounded-lg flex-shrink-0">
    <div class="flex-1 min-w-0">
        <p class="text-sm font-semibold text-blue-900">Install Lead365 on your phone</p>
        <p class="text-xs text-blue-700">Open it from your home screen, full-screen, and stay signed in.</p>
    </div>
    <div class="flex items-center gap-2 flex-shrink-0">
        <button type="button" @click="$store.pwa.install()" class="btn-primary btn-sm">Install</button>
        <button type="button" @click="$store.pwa.dismiss()" class="text-xs text-blue-700 hover:underline">Not now</button>
    </div>
</div>

<!-- iOS has no install prompt: show manual steps -->
<div x-data x-cloak x-show="$store.pwa.iosHelpOpen" x-transition.opacity
     class="fixed inset-0 z-[60] flex items-end sm:items-center justify-center bg-gray-900/50 p-4"
     @click.self="$store.pwa.iosHelpOpen = false" @keydown.escape.window="$store.pwa.iosHelpOpen = false">
    <div class="w-full max-w-sm bg-white rounded-2xl p-5 shadow-xl">
        <h3 class="text-base font-semibold text-gray-900">Install Lead365 on iPhone / iPad</h3>
        <ol class="mt-3 space-y-2 text-sm text-gray-700 list-decimal list-inside">
            <li>Open this page in <strong>Safari</strong>.</li>
            <li>Tap the <strong>Share</strong> button (square with an up arrow).</li>
            <li>Scroll down and tap <strong>Add to Home Screen</strong>, then <strong>Add</strong>.</li>
            <li>Open Lead365 from your home screen and log in once - you'll stay signed in.</li>
        </ol>
        <button type="button" @click="$store.pwa.iosHelpOpen = false" class="btn-primary w-full mt-4">Got it</button>
    </div>
</div>
