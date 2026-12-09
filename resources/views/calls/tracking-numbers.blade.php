<x-app-layout>
    <x-slot:title>Call Tracking Numbers</x-slot:title>

    <a href="{{ route('calls.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-4">
        ← Back to Calls
    </a>

    <div class="max-w-3xl mx-auto">
        <div class="mb-6">
            <h2 class="text-xl font-bold text-gray-800"><x-icon name="hash" class="h-4 w-4 inline" /> Call Tracking Numbers</h2>
            <p class="text-gray-500 text-sm">Assign different phone numbers to different marketing channels to track which campaigns generate calls</p>
        </div>

        <!-- How it works -->
        <div class="card p-5 mb-6 bg-blue-50 border-blue-100">
            <h3 class="font-semibold text-blue-800 mb-2"><x-icon name="lightbulb" class="h-4 w-4 inline" /> How Call Tracking Works</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs text-blue-700">
                <div class="bg-white rounded-lg p-3">
                    <p class="font-medium mb-1">1. Get Tracking Numbers</p>
                    <p>Buy virtual numbers from Exotel, Knowlarity, or Mcube for each campaign</p>
                </div>
                <div class="bg-white rounded-lg p-3">
                    <p class="font-medium mb-1">2. Add Numbers Here</p>
                    <p>Add each tracking number and set a forward-to number and source tag</p>
                </div>
                <div class="bg-white rounded-lg p-3">
                    <p class="font-medium mb-1">3. Track Automatically</p>
                    <p>When someone calls, we auto-create a lead tagged with the campaign</p>
                </div>
            </div>
        </div>

        <!-- Add Tracking Number -->
        <div class="card p-6 mb-6">
            <h3 class="font-semibold text-gray-800 mb-4"><x-icon name="plus" class="h-4 w-4 inline" /> Add Tracking Number</h3>
            <form method="POST" action="{{ route('calls.add-tracking-number') }}">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tracking Number</label>
                        <input type="text" name="tracking_number" class="input-field" placeholder="e.g., 9090901234" required>
                        <p class="text-xs text-gray-400 mt-0.5">Virtual number from your call provider</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Forward To</label>
                        <input type="text" name="forward_to_number" class="input-field" placeholder="e.g., 9876543210" required>
                        <p class="text-xs text-gray-400 mt-0.5">Your actual phone number</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Label</label>
                        <input type="text" name="label" class="input-field" placeholder="e.g., Google Ads Campaign">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Source Tag</label>
                        <input type="text" name="source_tag" class="input-field" placeholder="e.g., google_ads">
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn-primary btn-sm">Add Number</button>
                </div>
            </form>
        </div>

        <!-- List -->
        <div class="card overflow-hidden">
            <div class="p-4 border-b border-gray-100">
                <h3 class="font-semibold text-gray-800"><x-icon name="smartphone" class="h-4 w-4 inline" /> Tracking Numbers ({{ $numbers->count() }})</h3>
            </div>

            @if($numbers->isNotEmpty())
                <div class="divide-y divide-gray-50">
                    @foreach($numbers as $number)
                        <div class="p-4 flex items-center justify-between">
                            <div>
                                <div class="flex items-center gap-2">
                                    <p class="font-medium text-gray-800">{{ $number->tracking_number }}</p>
                                    @if($number->label)
                                        <span class="badge badge-blue text-xs">{{ $number->label }}</span>
                                    @endif
                                    @if($number->source_tag)
                                        <span class="badge badge-purple text-xs">{{ $number->source_tag }}</span>
                                    @endif
                                </div>
                                <p class="text-xs text-gray-400 mt-0.5">
                                    → Forwards to: {{ $number->forward_to_number }}
                                    • <x-icon name="phone" class="h-4 w-4 inline" /> {{ number_format($number->total_calls) }} calls
                                </p>
                            </div>
                            <form method="POST" action="{{ route('calls.delete-tracking-number', $number) }}"
                                  onsubmit="return confirm('Delete this tracking number?')">
                                @csrf @method('DELETE')
                                <button class="text-red-400 hover:text-red-600 text-sm"><x-icon name="trash" class="h-4 w-4 inline" /></button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="p-8 text-center text-gray-400 text-sm">
                    No tracking numbers added yet
                </div>
            @endif
        </div>
    </div>
</x-app-layout>