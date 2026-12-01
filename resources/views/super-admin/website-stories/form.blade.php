<x-super-admin-layout>
    <x-slot:title>{{ $story->exists ? 'Edit client story' : 'Add a client story' }}</x-slot:title>

    <div class="mb-6">
        <a href="{{ route('super.website-stories.index') }}" class="text-sm text-gray-400 hover:text-white">← Back to clients & stories</a>
        <p class="mt-4 text-xs font-semibold uppercase tracking-[0.2em] text-emerald-400">Website CMS</p>
        <h2 class="mt-2 text-2xl font-bold text-white">{{ $heading }}</h2>
        <p class="mt-1 text-sm text-gray-400">Add customer-approved details and assets. Leave ratings or outcome claims blank unless the customer has verified them; nothing is prefilled for the public site.</p>
    </div>

    <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_320px]">
        @csrf
        @if($method !== 'POST') @method($method) @endif

        <div class="space-y-6">
            <section class="rounded-2xl border border-gray-700 bg-gray-800 p-5 sm:p-6">
                <h3 class="font-semibold text-white">Client details</h3>
                <p class="mt-1 text-xs text-gray-500">These details are used beside the logo or testimonial.</p>

                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="client_name" class="mb-1.5 block text-sm font-medium text-gray-300">Client name <span class="text-red-400">*</span></label>
                        <input id="client_name" name="client_name" required maxlength="120" value="{{ old('client_name', $story->client_name) }}" class="w-full rounded-xl border border-gray-600 bg-gray-900 px-3.5 py-2.5 text-sm text-white placeholder:text-gray-600 focus:border-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-400/20" placeholder="Customer's full name">
                    </div>
                    <div>
                        <label for="company" class="mb-1.5 block text-sm font-medium text-gray-300">Company / brand <span class="text-red-400">*</span></label>
                        <input id="company" name="company" required maxlength="160" value="{{ old('company', $story->company) }}" class="w-full rounded-xl border border-gray-600 bg-gray-900 px-3.5 py-2.5 text-sm text-white placeholder:text-gray-600 focus:border-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-400/20" placeholder="Company or brand name">
                    </div>
                    <div>
                        <label for="role" class="mb-1.5 block text-sm font-medium text-gray-300">Role / designation</label>
                        <input id="role" name="role" maxlength="120" value="{{ old('role', $story->role) }}" class="w-full rounded-xl border border-gray-600 bg-gray-900 px-3.5 py-2.5 text-sm text-white placeholder:text-gray-600 focus:border-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-400/20" placeholder="Founder">
                    </div>
                    <div>
                        <label for="city" class="mb-1.5 block text-sm font-medium text-gray-300">City</label>
                        <input id="city" name="city" maxlength="100" value="{{ old('city', $story->city) }}" class="w-full rounded-xl border border-gray-600 bg-gray-900 px-3.5 py-2.5 text-sm text-white placeholder:text-gray-600 focus:border-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-400/20" placeholder="Customer's city">
                    </div>
                    <div>
                        <label for="industry" class="mb-1.5 block text-sm font-medium text-gray-300">Industry</label>
                        <input id="industry" name="industry" maxlength="100" value="{{ old('industry', $story->industry) }}" class="w-full rounded-xl border border-gray-600 bg-gray-900 px-3.5 py-2.5 text-sm text-white placeholder:text-gray-600 focus:border-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-400/20" placeholder="Customer's industry">
                    </div>
                    <div>
                        <label for="metric" class="mb-1.5 block text-sm font-medium text-gray-300">Customer result / highlight</label>
                        <input id="metric" name="metric" maxlength="160" value="{{ old('metric', $story->metric) }}" class="w-full rounded-xl border border-gray-600 bg-gray-900 px-3.5 py-2.5 text-sm text-white placeholder:text-gray-600 focus:border-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-400/20" placeholder="Customer-approved result or highlight">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="quote" class="mb-1.5 block text-sm font-medium text-gray-300">Testimonial quote</label>
                        <textarea id="quote" name="quote" rows="5" maxlength="3000" class="w-full rounded-xl border border-gray-600 bg-gray-900 px-3.5 py-2.5 text-sm text-white placeholder:text-gray-600 focus:border-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-400/20" placeholder="What changed for this customer after using Lead365?">{{ old('quote', $story->quote) }}</textarea>
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-gray-700 bg-gray-800 p-5 sm:p-6">
                <h3 class="font-semibold text-white">Logo & video testimonial</h3>
                <p class="mt-1 text-xs text-gray-500">Upload a transparent PNG/WebP logo and optionally embed a public YouTube or Vimeo video.</p>

                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="logo" class="mb-1.5 block text-sm font-medium text-gray-300">Client logo</label>
                        <input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp" class="block w-full rounded-xl border border-gray-600 bg-gray-900 text-sm text-gray-300 file:mr-4 file:border-0 file:bg-gray-700 file:px-3 file:py-2.5 file:text-sm file:font-semibold file:text-white hover:file:bg-gray-600">
                        <p class="mt-1.5 text-xs text-gray-500">PNG, JPG or WebP · max 2 MB</p>
                        @if($story->logo_url)
                            <div class="mt-4 flex items-center gap-3 rounded-xl border border-gray-700 bg-gray-900 p-3">
                                <img src="{{ $story->logo_url }}" alt="{{ $story->company }} logo" class="h-10 max-w-32 object-contain">
                                <label class="flex items-center gap-2 text-xs text-gray-400">
                                    <input type="checkbox" name="remove_logo" value="1" class="rounded border-gray-600 bg-gray-800 text-emerald-500 focus:ring-emerald-500">
                                    Remove logo
                                </label>
                            </div>
                        @endif
                    </div>
                    <div class="space-y-4">
                        <div>
                            <label for="video_url" class="mb-1.5 block text-sm font-medium text-gray-300">Video URL</label>
                            <input id="video_url" name="video_url" type="url" maxlength="500" value="{{ old('video_url', $story->video_url) }}" class="w-full rounded-xl border border-gray-600 bg-gray-900 px-3.5 py-2.5 text-sm text-white placeholder:text-gray-600 focus:border-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-400/20" placeholder="https://youtu.be/...">
                            <p class="mt-1.5 text-xs text-gray-500">YouTube and Vimeo links are supported.</p>
                        </div>
                        <div>
                            <label for="video_caption" class="mb-1.5 block text-sm font-medium text-gray-300">Video caption</label>
                            <input id="video_caption" name="video_caption" maxlength="180" value="{{ old('video_caption', $story->video_caption) }}" class="w-full rounded-xl border border-gray-600 bg-gray-900 px-3.5 py-2.5 text-sm text-white placeholder:text-gray-600 focus:border-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-400/20" placeholder="How the team follows every ad lead">
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <aside class="h-fit space-y-5 rounded-2xl border border-gray-700 bg-gray-800 p-5">
            <div>
                <h3 class="font-semibold text-white">Publish settings</h3>
                <div class="mt-4 space-y-4">
                    <div>
                        <label for="rating" class="mb-1.5 block text-sm font-medium text-gray-300">Verified star rating <span class="text-gray-500">(optional)</span></label>
                        @php $selectedRating = old('rating', $story->rating); @endphp
                        <select id="rating" name="rating" class="w-full rounded-xl border border-gray-600 bg-gray-900 px-3.5 py-2.5 text-sm text-white focus:border-emerald-400 focus:outline-none">
                            <option value="" {{ filled($selectedRating) ? '' : 'selected' }}>No public rating</option>
                            @for($rating = 5; $rating >= 1; $rating--)
                                <option value="{{ $rating }}" {{ (int) $selectedRating === $rating ? 'selected' : '' }}>{{ str_repeat('★', $rating) }}{{ str_repeat('☆', 5 - $rating) }} — {{ $rating }}</option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label for="sort_order" class="mb-1.5 block text-sm font-medium text-gray-300">Display order</label>
                        <input id="sort_order" type="number" name="sort_order" min="0" max="99999" value="{{ old('sort_order', $story->sort_order ?? 0) }}" class="w-full rounded-xl border border-gray-600 bg-gray-900 px-3.5 py-2.5 text-sm text-white focus:border-emerald-400 focus:outline-none">
                        <p class="mt-1.5 text-xs text-gray-500">Lower numbers appear first.</p>
                    </div>
                    <label class="flex items-start gap-3 rounded-xl border border-gray-700 bg-gray-900/70 p-3.5">
                        <input type="checkbox" name="is_published" value="1" {{ old('is_published', $story->is_published) ? 'checked' : '' }} class="mt-0.5 rounded border-gray-600 bg-gray-800 text-emerald-500 focus:ring-emerald-500">
                        <span>
                            <span class="block text-sm font-semibold text-white">Publish on website</span>
                            <span class="mt-0.5 block text-xs text-gray-500">Show logo, quote and video where available.</span>
                        </span>
                    </label>
                </div>
            </div>

            <div class="border-t border-gray-700 pt-4">
                <button type="submit" class="w-full rounded-xl bg-emerald-500 px-4 py-3 text-sm font-bold text-gray-950 transition hover:bg-emerald-400">
                    {{ $story->exists ? 'Save changes' : 'Create client story' }}
                </button>
                <a href="{{ route('super.website-stories.index') }}" class="mt-3 block text-center text-sm text-gray-400 hover:text-white">Cancel</a>
            </div>
        </aside>
    </form>
</x-super-admin-layout>
