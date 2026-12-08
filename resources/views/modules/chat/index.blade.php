<x-app-layout>
    <x-slot:title>Team chat</x-slot:title>

    @include('modules.partials.header', [
        'title' => 'Team chat',
        'subtitle' => 'Quick updates for everyone in ' . (auth()->user()->organization?->name ?? 'your workspace') . ' — new messages appear automatically.',
        'icon' => 'message-circle',
    ])

    <div class="card flex h-[calc(100vh-14rem)] flex-col overflow-hidden" x-data="teamChat({ messages: @json($messages), pollUrl: @json($pollUrl), storeUrl: @json($storeUrl), csrf: @json(csrf_token()) })">
        <div x-ref="feed" class="flex-1 space-y-4 overflow-y-auto p-5">
            <template x-for="message in messages" :key="message.id">
                <div class="flex items-start gap-3" :class="message.mine ? 'flex-row-reverse' : ''">
                    <span class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full text-[11px] font-bold text-white" :class="message.mine ? 'bg-blue-600' : 'bg-violet-600'" x-text="message.name.charAt(0)"></span>
                    <div class="max-w-[70%]" :class="message.mine ? 'text-right' : ''">
                        <p class="text-xs text-gray-500"><span x-text="message.name"></span> · <span x-text="message.time"></span></p>
                        <p class="mt-1 whitespace-pre-line rounded-2xl px-4 py-2 text-sm text-left" :class="message.mine ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-800'" x-text="message.body"></p>
                    </div>
                </div>
            </template>
        </div>
        <form @submit.prevent="send()" class="flex items-center gap-2 border-t border-gray-100 p-3">
            <input type="text" x-model="draft" x-ref="input" placeholder="Write to the team…" maxlength="2000" class="input-field py-2" @keydown.enter.prevent="send()">
            <button type="submit" :disabled="sending || !draft.trim()" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50">
                <x-icon name="send" class="h-4 w-4" /> Send
            </button>
        </form>
    </div>

    @push('scripts')
        <script>
            function teamChat(config) {
                return {
                    messages: config.messages || [],
                    draft: '',
                    sending: false,
                    init() { this.scroll(); this.timer = setInterval(() => this.poll(), 5000); },
                    scroll() { this.$nextTick(() => { const feed = this.$refs.feed; if (feed) feed.scrollTop = feed.scrollHeight; }); },
                    async poll() {
                        try {
                            const last = this.messages.length ? this.messages[this.messages.length - 1].id : 0;
                            const response = await fetch(config.pollUrl + '?after=' + last, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                            const json = await response.json();
                            if (json.messages && json.messages.length) { this.messages = this.messages.concat(json.messages).slice(-200); this.scroll(); }
                        } catch (e) { /* retry on the next tick */ }
                    },
                    async send() {
                        const body = this.draft.trim();
                        if (!body) return;
                        this.sending = true;
                        try {
                            const response = await fetch(config.storeUrl, { method: 'POST', headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': config.csrf }, credentials: 'same-origin', body: JSON.stringify({ body }) });
                            const json = await response.json();
                            if (json.message) { this.messages.push(json.message); this.draft = ''; this.scroll(); }
                        } catch (e) { alert('Message could not be sent. Please try again.'); }
                        finally { this.sending = false; }
                    },
                };
            }
        </script>
    @endpush
</x-app-layout>
