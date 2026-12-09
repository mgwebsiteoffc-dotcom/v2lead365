<x-super-admin-layout>
    <x-slot:title>Blog Categories</x-slot:title>

    <div class="flex items-center justify-between mb-6">
        <div>
            <a href="{{ route('super.blog.index') }}" class="text-sm text-gray-400 hover:text-gray-200 mb-2 inline-block">← Back to Blog</a>
            <h2 class="text-xl font-bold text-white"><x-icon name="folder" class="h-4 w-4 inline" /> Blog Categories</h2>
        </div>
    </div>

    {{-- Add Category --}}
    <div class="bg-gray-800 border border-gray-700 rounded-xl p-6 mb-6">
        <h3 class="text-white font-semibold mb-4"><x-icon name="plus" class="h-4 w-4 inline" /> Add Category</h3>
        <form method="POST" action="{{ route('super.blog.store-category') }}">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm text-gray-300 mb-1">Name *</label>
                    <input type="text" name="name" value="{{ old('name') }}"
                           class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400"
                           placeholder="e.g., Lead Generation Tips" required>
                    @error('name')
                        <p class="text-red-400 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm text-gray-300 mb-1">Slug</label>
                    <input type="text" name="slug" value="{{ old('slug') }}"
                           class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400 font-mono text-sm"
                           placeholder="auto-generated">
                    @error('slug')
                        <p class="text-red-400 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm text-gray-300 mb-1">Description</label>
                    <input type="text" name="description" value="{{ old('description') }}"
                           class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400"
                           placeholder="Brief description for SEO">
                </div>
            </div>
            <button type="submit" class="mt-4 px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-medium text-sm">
                Create Category
            </button>
        </form>
    </div>

    {{-- Categories List --}}
    <div class="bg-gray-800 border border-gray-700 rounded-xl overflow-hidden">
        <div class="p-4 border-b border-gray-700">
            <h3 class="text-white font-semibold"><x-icon name="file-text" class="h-4 w-4 inline" /> All Categories ({{ $categories->count() }})</h3>
        </div>

        @if($categories->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-gray-700">
                        <tr>
                            <th class="text-left py-3 px-4 text-gray-400 font-medium">Category</th>
                            <th class="text-left py-3 px-4 text-gray-400 font-medium">Slug</th>
                            <th class="text-left py-3 px-4 text-gray-400 font-medium">Description</th>
                            <th class="text-left py-3 px-4 text-gray-400 font-medium">Posts</th>
                            <th class="text-left py-3 px-4 text-gray-400 font-medium">Status</th>
                            <th class="text-right py-3 px-4 text-gray-400 font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-700/50">
                        @foreach($categories as $category)
                            <tr class="hover:bg-gray-700/30">
                                <td class="py-3 px-4">
                                    <p class="text-gray-200 font-medium">{{ $category->name }}</p>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="text-gray-400 font-mono text-xs">/blog/category/{{ $category->slug }}</span>
                                </td>
                                <td class="py-3 px-4">
                                    <p class="text-gray-400 text-xs truncate max-w-xs">{{ $category->description ?: '—' }}</p>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="text-gray-300">{{ $category->posts_count }}</span>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-0.5 rounded-full text-xs {{ $category->is_active ? 'bg-green-900/50 text-green-300' : 'bg-gray-700 text-gray-400' }}">
                                        {{ $category->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        @if($category->posts_count === 0)
                                            <form method="POST" action="{{ route('super.blog.destroy-category', $category) }}"
                                                  onsubmit="return confirm('Delete category \'{{ $category->name }}\'?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="text-xs text-red-400 hover:text-red-300 px-2 py-1"><x-icon name="trash" class="h-4 w-4 inline" /> Delete</button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('super.blog.destroy-category', $category) }}"
                                                  onsubmit="return confirm('Delete \'{{ $category->name }}\'? Its {{ $category->posts_count }} posts will be uncategorized.')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="text-xs text-red-400 hover:text-red-300 px-2 py-1"><x-icon name="trash" class="h-4 w-4 inline" /> Delete</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="p-12 text-center text-gray-500">
                <div class="text-4xl mb-3"><x-icon name="folder" class="h-10 w-10" /></div>
                <p>No categories yet. Create your first one above.</p>
            </div>
        @endif
    </div>

    {{-- Suggested Categories --}}
    <div class="bg-gray-800 border border-gray-700 rounded-xl p-6 mt-6">
        <h3 class="text-white font-semibold mb-3"><x-icon name="lightbulb" class="h-4 w-4 inline" /> Suggested Categories for CRM Blog</h3>
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
            @foreach([
                ['Lead Generation', 'Tips to capture more leads from Meta Ads and websites'],
                ['Meta Ads', 'Facebook and Instagram advertising strategies'],
                ['CRM Tips', 'How to use CRM effectively for your business'],
                ['Sales', 'Sales techniques and pipeline management'],
                ['WhatsApp Marketing', 'WhatsApp Business API tips and automation'],
                ['Industry Guides', 'CRM guides for specific industries'],
                ['Product Updates', 'Lead365 feature announcements and updates'],
                ['Case Studies', 'Success stories from Lead365 customers'],
            ] as [$name, $desc])
                <div class="bg-gray-700/50 rounded-lg p-3 text-sm">
                    <p class="text-gray-200 font-medium text-xs">{{ $name }}</p>
                    <p class="text-gray-500 text-[10px] mt-0.5">{{ $desc }}</p>
                </div>
            @endforeach
        </div>
    </div>
</x-super-admin-layout>