<x-super-admin-layout>
    <x-slot:title>Blog Management</x-slot:title>

    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-xl font-bold text-white"><x-icon name="edit" class="h-4 w-4 inline" /> Blog Management</h2>
            <p class="text-gray-400 text-sm">Create SEO & AEO optimized content</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('super.blog.categories') }}" class="px-4 py-2 bg-gray-700 text-gray-300 rounded-xl text-sm hover:bg-gray-600"><x-icon name="folder" class="h-4 w-4 inline" /> Categories</a>
            <a href="{{ route('super.blog.create') }}" class="px-4 py-2 bg-blue-600 text-white rounded-xl text-sm font-medium hover:bg-blue-700"><x-icon name="edit" class="h-4 w-4 inline" /> New Post</a>
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-4 gap-4 mb-6">
        @foreach([
            ['file-text', $stats['total'], 'Total Posts'],
            ['check-circle', $stats['published'], 'Published'],
            ['edit', $stats['draft'], 'Drafts'],
            ['eye', number_format($stats['total_views']), 'Total Views'],
        ] as [$icon, $value, $label])
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-4">
                <p class="text-2xl font-bold text-white">{{ $value }}</p>
                <p class="flex items-center gap-1.5 text-sm text-gray-400"><x-icon :name="$icon" class="h-4 w-4" /> {{ $label }}</p>
            </div>
        @endforeach
    </div>

    {{-- Filters --}}
    <div class="bg-gray-800 border border-gray-700 rounded-xl p-4 mb-6">
        <form method="GET" class="flex flex-wrap gap-3">
            <div class="relative flex-1 min-w-[200px]">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                <input type="text" name="search" value="{{ request('search') }}"
                       class="w-full pl-10 pr-4 py-2 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400 text-sm"
                       placeholder="Search posts...">
            </div>
            <select name="status" class="px-3 py-2 bg-gray-700 border border-gray-600 rounded-xl text-gray-300 text-sm">
                <option value="">All Status</option>
                @foreach(['draft', 'published', 'scheduled', 'archived'] as $s)
                    <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
            <select name="category" class="px-3 py-2 bg-gray-700 border border-gray-600 rounded-xl text-gray-300 text-sm">
                <option value="">All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-xl text-sm">Filter</button>
        </form>
    </div>

    {{-- Posts Table --}}
    <div class="bg-gray-800 border border-gray-700 rounded-xl overflow-hidden">
        <table class="w-full text-sm">
            <thead class="border-b border-gray-700">
                <tr>
                    <th class="text-left py-3 px-4 text-gray-400 font-medium">Post</th>
                    <th class="text-left py-3 px-4 text-gray-400 font-medium">Category</th>
                    <th class="text-left py-3 px-4 text-gray-400 font-medium">Status</th>
                    <th class="text-left py-3 px-4 text-gray-400 font-medium">SEO</th>
                    <th class="text-left py-3 px-4 text-gray-400 font-medium">Views</th>
                    <th class="text-left py-3 px-4 text-gray-400 font-medium">Date</th>
                    <th class="text-right py-3 px-4 text-gray-400 font-medium">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-700/50">
                @forelse($posts as $post)
                    <tr class="hover:bg-gray-700/30">
                        <td class="py-3 px-4">
                            <div>
                                <p class="text-gray-200 font-medium">{{ Str::limit($post->title, 50) }}</p>
                                <p class="text-xs text-gray-500 font-mono">/blog/{{ $post->slug }}</p>
                            </div>
                        </td>
                        <td class="py-3 px-4 text-gray-400 text-xs">{{ $post->category?->name ?? '—' }}</td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded-full text-xs {{ match($post->status) {
                                'published' => 'bg-green-900/50 text-green-300',
                                'draft' => 'bg-gray-700 text-gray-400',
                                'scheduled' => 'bg-blue-900/50 text-blue-300',
                                'archived' => 'bg-red-900/50 text-red-300',
                                default => 'bg-gray-700 text-gray-400',
                            } }}">{{ ucfirst($post->status) }}</span>
                        </td>
                        <td class="py-3 px-4">
                            @php
                                $seoScore = 0;
                                if ($post->meta_title) $seoScore++;
                                if ($post->meta_description) $seoScore++;
                                if ($post->featured_image) $seoScore++;
                                if ($post->faq_schema) $seoScore++;
                                $seoColor = match(true) {
                                    $seoScore >= 4 => 'text-green-400',
                                    $seoScore >= 2 => 'text-yellow-400',
                                    default => 'text-red-400',
                                };
                            @endphp
                            <span class="{{ $seoColor }} text-xs">{{ $seoScore }}/4 SEO</span>
                        </td>
                        <td class="py-3 px-4 text-gray-400 text-xs">{{ number_format($post->views_count) }}</td>
                        <td class="py-3 px-4 text-gray-500 text-xs">{{ $post->published_at?->format('d M Y') ?? '—' }}</td>
                        <td class="py-3 px-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                @if($post->status === 'published')
                                    <a href="{{ route('blog.show', $post->slug) }}" target="_blank" class="text-xs text-blue-400 hover:text-blue-300"><x-icon name="link" class="h-4 w-4" /></a>
                                @endif
                                <a href="{{ route('super.blog.edit', $post) }}" class="text-xs text-gray-400 hover:text-white"><x-icon name="edit" class="h-4 w-4 inline" /> Edit</a>
                                <form method="POST" action="{{ route('super.blog.destroy', $post) }}" onsubmit="return confirm('Delete?')">
                                    @csrf @method('DELETE')
                                    <button class="text-xs text-red-400 hover:text-red-300"><x-icon name="trash" class="h-4 w-4 inline" /></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-12 text-center text-gray-500">No posts yet</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($posts->hasPages())
            <div class="p-4 border-t border-gray-700">{{ $posts->links() }}</div>
        @endif
    </div>
</x-super-admin-layout>