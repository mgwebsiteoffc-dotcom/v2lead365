<x-app-layout>
    <x-slot:title>{{ $article['title'] }}</x-slot:title>

    <nav class="mb-4 text-sm text-gray-500" aria-label="Breadcrumb">
        <a href="{{ route('help-center.index') }}" class="text-blue-600 hover:underline">Help center</a>
        <span class="mx-1">/</span>
        <span>{{ $article['group_label'] }}</span>
    </nav>

    <div class="grid gap-6 lg:grid-cols-[17rem_minmax(0,1fr)]">
        {{-- Other guides: a list on large screens, a collapsible list on small ones --}}
        <details class="card p-3 lg:hidden">
            <summary class="cursor-pointer text-sm font-semibold text-gray-700">All guides</summary>
            <div class="mt-2">@include('help-center._nav')</div>
        </details>
        <aside class="card hidden h-fit p-3 lg:sticky lg:top-20 lg:block">
            @include('help-center._nav')
        </aside>

        <article class="min-w-0 space-y-5">
            <div class="card p-6">
                <p class="text-xs font-semibold uppercase tracking-wider text-blue-600">{{ $article['group_label'] }}</p>
                <h1 class="page-title mt-1 flex items-center gap-2"><x-icon :name="$article['icon']" class="h-5 w-5 text-blue-600" /> {{ $article['title'] }}</h1>
                <p class="mt-2 text-gray-600">{{ $article['summary'] }}</p>

                @if ($article['where'])
                    <p class="mt-3 text-sm text-gray-500">Where to find it: <span class="font-medium text-gray-700">{{ $article['where'] }}</span></p>
                @endif

                @if ($article['open_url'])
                    <a href="{{ $article['open_url'] }}" class="btn-primary btn-sm mt-4">{{ $article['open_label'] ?? 'Open' }}</a>
                @endif
            </div>

            @foreach ($article['sections'] as $section)
                <section class="card p-6">
                    <h2 class="text-base font-semibold text-gray-800">{{ $section['heading'] }}</h2>

                    @if (!empty($section['steps']))
                        <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm leading-relaxed text-gray-700">
                            @foreach ($section['steps'] as $step)
                                <li>{{ $step }}</li>
                            @endforeach
                        </ol>
                    @endif

                    @if (!empty($section['chat']))
                        <div class="mt-4 space-y-2 rounded-lg bg-gray-50 p-4 text-sm text-gray-700">
                            @foreach ($section['chat'] as $line)
                                <p><span class="font-semibold text-gray-900">{{ $line['who'] }}:</span> {{ $line['text'] }}</p>
                            @endforeach
                        </div>
                    @endif

                    @if (!empty($section['tips']))
                        <div class="mt-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">
                            <p class="font-semibold">Good to know</p>
                            <ul class="mt-1 list-disc space-y-1 pl-5">
                                @foreach ($section['tips'] as $tip)
                                    <li>{{ $tip }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </section>
            @endforeach

            @if (!empty($article['related']))
                <div class="card p-6">
                    <p class="font-semibold text-gray-800">Guides used in this example</p>
                    <ul class="mt-3 flex flex-wrap gap-2">
                        @foreach ($article['related'] as $rel)
                            <li><a href="{{ route('help-center.show', $rel['slug']) }}" class="inline-flex rounded-full border border-gray-200 px-3 py-1 text-sm text-blue-700 hover:bg-blue-50">{{ $rel['title'] }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="card flex flex-col gap-3 p-6 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="font-semibold text-gray-800">Still stuck?</p>
                    <p class="text-sm text-gray-500">Raise a ticket and the Lead365 team will reply in the same thread.</p>
                </div>
                <a href="{{ route('support.create') }}" class="btn-secondary btn-sm">Raise a ticket</a>
            </div>
        </article>
    </div>
</x-app-layout>
