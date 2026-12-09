<x-super-admin-layout>
    <x-slot:title>Edit: {{ $post->title }}</x-slot:title>

    <a href="{{ route('super.blog.index') }}" class="text-sm text-gray-400 hover:text-gray-200 mb-4 inline-block">← Back to Blog</a>

    {{-- Delete form (separate, outside main form) --}}
    <form id="delete-form" method="POST" action="{{ route('super.blog.destroy', $post) }}"
          onsubmit="return confirm('Permanently delete this post?')">
        @csrf
        @method('DELETE')
    </form>

    {{-- Main Update Form --}}
    <form id="update-form" method="POST" action="{{ route('super.blog.update', $post) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Main Content --}}
            <div class="lg:col-span-2 space-y-4">
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
                    <h3 class="text-white font-semibold mb-4"><x-icon name="edit" class="h-4 w-4 inline" /> Content</h3>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm text-gray-300 mb-1">Title *</label>
                            <input type="text" name="title" value="{{ old('title', $post->title) }}"
                                   class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white" required>
                            @error('title') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-sm text-gray-300 mb-1">Slug</label>
                            <input type="text" name="slug" value="{{ old('slug', $post->slug) }}"
                                   class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white font-mono text-sm">
                        </div>

                        <div>
                            <label class="block text-sm text-gray-300 mb-1">Excerpt</label>
                            <textarea name="excerpt" rows="2"
                                      class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white">{{ old('excerpt', $post->excerpt) }}</textarea>
                        </div>

                        <div>
                            <label class="block text-sm text-gray-300 mb-1">
                                Body *
                                <span id="body-error" class="text-red-400 text-xs ml-2 hidden">Body content is required</span>
                            </label>
                            <textarea name="body" rows="20"
                                      class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white font-mono text-sm"
                                      id="blog-content"
                                      placeholder="Write your post content here...">{{ old('body', $post->body) }}</textarea>
                            @error('body') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                {{-- SEO --}}
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
                    <h3 class="text-white font-semibold mb-4"><x-icon name="search" class="h-4 w-4 inline" /> SEO Settings</h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm text-gray-300 mb-1">Meta Title <span class="text-gray-500">(max 60)</span></label>
                            <input type="text" name="meta_title" value="{{ old('meta_title', $post->meta_title) }}" maxlength="60"
                                   class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white">
                        </div>
                        <div>
                            <label class="block text-sm text-gray-300 mb-1">Meta Description <span class="text-gray-500">(max 160)</span></label>
                            <textarea name="meta_description" rows="2" maxlength="160"
                                      class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white">{{ old('meta_description', $post->meta_description) }}</textarea>
                        </div>
                        <div>
                            <label class="block text-sm text-gray-300 mb-1">Meta Keywords</label>
                            <input type="text" name="meta_keywords" value="{{ old('meta_keywords', $post->meta_keywords) }}"
                                   class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white">
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm text-gray-300 mb-1">OG Title</label>
                                <input type="text" name="og_title" value="{{ old('og_title', $post->og_title) }}"
                                       class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white">
                            </div>
                            <div>
                                <label class="block text-sm text-gray-300 mb-1">OG Description</label>
                                <input type="text" name="og_description" value="{{ old('og_description', $post->og_description) }}"
                                       class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white">
                            </div>
                        </div>
                        <label class="flex items-center gap-2 text-sm text-gray-400">
                            <input type="checkbox" name="noindex" value="1" {{ $post->noindex ? 'checked' : '' }}
                                   class="rounded bg-gray-700 border-gray-600 text-blue-600">
                            No Index (hide from search engines)
                        </label>
                    </div>
                </div>

                {{-- FAQ Schema --}}
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-6" x-data="faqEditor()">
                    <h3 class="text-white font-semibold mb-2"><x-icon name="help-circle" class="h-4 w-4 inline" /> FAQ Schema (AEO)</h3>
                    <p class="text-xs text-gray-500 mb-4">Helps appear in Google's "People Also Ask" section</p>

                    <div class="space-y-3 mb-3">
                        <template x-for="(faq, i) in faqs" :key="i">
                            <div class="bg-gray-700/50 rounded-lg p-3 border border-gray-600">
                                <div class="flex items-start gap-2">
                                    <span class="text-xs text-gray-400 mt-2" x-text="'Q' + (i+1)"></span>
                                    <div class="flex-1 space-y-2">
                                        <input type="text" x-model="faq.q"
                                               class="w-full px-3 py-1.5 bg-gray-700 border border-gray-600 rounded-lg text-white text-sm"
                                               placeholder="Question">
                                        <textarea x-model="faq.a" rows="2"
                                                  class="w-full px-3 py-1.5 bg-gray-700 border border-gray-600 rounded-lg text-white text-sm"
                                                  placeholder="Answer"></textarea>
                                    </div>
                                    <button type="button" @click="faqs.splice(i, 1)" class="text-red-400 text-xs mt-2"><x-icon name="x" class="h-4 w-4" /></button>
                                </div>
                            </div>
                        </template>
                    </div>

                    <button type="button" @click="faqs.push({q:'',a:''})" class="text-xs text-blue-400 hover:text-blue-300">+ Add FAQ</button>
                    <input type="hidden" name="faq_json" :value="JSON.stringify(faqs.filter(f => f.q && f.a))">
                </div>
            </div>

            {{-- Sidebar --}}
            <div class="space-y-4">
                {{-- Publish --}}
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-5">
                    <h3 class="text-white font-semibold mb-4"><x-icon name="upload" class="h-4 w-4 inline" /> Publish</h3>
                    <div class="space-y-3">
                        <div>
                            <label class="block text-sm text-gray-300 mb-1">Status</label>
                            <select name="status" class="w-full px-3 py-2 bg-gray-700 border border-gray-600 rounded-xl text-gray-300 text-sm">
                                @foreach(['draft' => '<x-icon name="file-text" class="h-4 w-4 inline" /> Draft', 'published' => '<x-icon name="check-circle" class="h-4 w-4 inline" /> Published', 'scheduled' => '<x-icon name="calendar" class="h-4 w-4 inline" /> Scheduled', 'archived' => '<x-icon name="package" class="h-4 w-4 inline" /> Archived'] as $val => $label)
                                    <option value="{{ $val }}" {{ $post->status === $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm text-gray-300 mb-1">Publish Date</label>
                            <input type="datetime-local" name="published_at"
                                   value="{{ $post->published_at?->format('Y-m-d\TH:i') }}"
                                   class="w-full px-3 py-2 bg-gray-700 border border-gray-600 rounded-xl text-gray-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm text-gray-300 mb-1">Category</label>
                            <select name="blog_category_id" class="w-full px-3 py-2 bg-gray-700 border border-gray-600 rounded-xl text-gray-300 text-sm">
                                <option value="">None</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ $post->blog_category_id == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm text-gray-300 mb-1">Tags (comma separated)</label>
                            <input type="text" name="tags"
                                   value="{{ is_array($post->tags) ? implode(', ', $post->tags) : $post->tags }}"
                                   class="w-full px-3 py-2 bg-gray-700 border border-gray-600 rounded-xl text-gray-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm text-gray-300 mb-1">Author Name</label>
                            <input type="text" name="author_name" value="{{ old('author_name', $post->author_name) }}"
                                   class="w-full px-3 py-2 bg-gray-700 border border-gray-600 rounded-xl text-gray-300 text-sm">
                        </div>
                        <label class="flex items-center gap-2 text-sm text-gray-400">
                            <input type="checkbox" name="is_featured" value="1" {{ $post->is_featured ? 'checked' : '' }}
                                   class="rounded bg-gray-700 border-gray-600 text-blue-600">
                            Featured Post
                        </label>
                    </div>

                    <button type="submit" form="update-form" class="w-full mt-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-medium">
                        <x-icon name="database" class="h-4 w-4 inline" /> Update Post
                    </button>
                </div>

                {{-- Featured Image --}}
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-5">
                    <h3 class="text-white font-semibold mb-3"><x-icon name="image" class="h-4 w-4 inline" /> Featured Image</h3>

                    @if($post->featured_image)
                        <div class="mb-3">
                            <img src="{{ asset('storage/' . $post->featured_image) }}" alt="{{ $post->featured_image_alt }}"
                                 class="w-full rounded-lg border border-gray-700">
                        </div>
                    @endif

                    <input type="file" name="featured_image" accept="image/*"
                           class="w-full text-sm text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-gray-700 file:text-gray-300 hover:file:bg-gray-600">
                    <div class="mt-2">
                        <label class="block text-xs text-gray-500 mb-1">Image Alt Text</label>
                        <input type="text" name="featured_image_alt" value="{{ old('featured_image_alt', $post->featured_image_alt) }}"
                               class="w-full px-3 py-1.5 bg-gray-700 border border-gray-600 rounded-lg text-gray-300 text-xs"
                               placeholder="Descriptive alt text">
                    </div>
                </div>

                {{-- Post Info --}}
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-5">
                    <h3 class="text-white font-semibold mb-3"><x-icon name="info" class="h-4 w-4 inline" /> Post Info</h3>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-gray-500">Created</span>
                            <span class="text-gray-300">{{ $post->created_at->format('d M Y') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Updated</span>
                            <span class="text-gray-300">{{ $post->updated_at->format('d M Y') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Views</span>
                            <span class="text-gray-300">{{ number_format($post->views_count) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Reading Time</span>
                            <span class="text-gray-300">{{ $post->reading_time }} min</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">URL</span>
                            <a href="{{ route('blog.show', $post->slug) }}" target="_blank" class="text-blue-400 hover:underline text-xs truncate max-w-[150px]">
                                /blog/{{ $post->slug }}
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Danger Zone --}}
                <div class="bg-gray-800 border border-red-900/50 rounded-xl p-5">
                    <h3 class="text-red-400 font-semibold mb-2"><x-icon name="alert-triangle" class="h-4 w-4 inline" /> Danger</h3>
                    <button type="submit" form="delete-form"
                            class="w-full py-2 bg-red-900/30 border border-red-800 text-red-400 rounded-xl text-xs font-medium hover:bg-red-900/50">
                        <x-icon name="trash" class="h-4 w-4 inline" /> Delete Post
                    </button>
                </div>
            </div>
        </div>
    </form>

    @push('scripts')
    <script src="https://cdn.tiny.cloud/1/py0ferr8zuqpdxsbtadnn8zlykn7jdea0pemtlydi0x92oyf/tinymce/7/tinymce.min.js" referrerpolicy="origin"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            tinymce.init({
                selector: '#blog-content',
                height: 500,
                menubar: 'file edit view insert format tools table help',
                plugins: [
                    'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
                    'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
                    'insertdatetime', 'media', 'table', 'help', 'wordcount'
                ],
                toolbar: 'undo redo | blocks | bold italic underline strikethrough | ' +
                         'alignleft aligncenter alignright alignjustify | ' +
                         'bullist numlist outdent indent | link image media | ' +
                         'forecolor backcolor | removeformat code fullscreen',
                content_style: `
                    body {
                        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
                        font-size: 15px; line-height: 1.7; color: #e5e7eb;
                        background: #1f2937; padding: 16px;
                    }
                    a { color: #60a5fa; }
                    h1, h2, h3, h4 { color: #f9fafb; margin-top: 1.5em; }
                    p { margin-bottom: 1em; }
                    img { max-width: 100%; height: auto; border-radius: 8px; }
                `,
                skin: 'oxide-dark',
                content_css: 'dark',
                branding: false,
                promotion: false,
            });
        });

        // Sync TinyMCE before update form submit
        document.getElementById('update-form').addEventListener('submit', function (e) {
            if (typeof tinymce !== 'undefined' && tinymce.get('blog-content')) {
                tinymce.get('blog-content').save();
            }

            const content = document.getElementById('blog-content').value.trim();
            const stripped = content.replace(/<[^>]*>/g, '').trim();

            if (!stripped) {
                e.preventDefault();
                const errorEl = document.getElementById('body-error');
                if (errorEl) {
                    errorEl.classList.remove('hidden');
                    errorEl.textContent = 'Body content is required';
                }
                if (tinymce.get('blog-content')) {
                    tinymce.get('blog-content').focus();
                }
                return false;
            }
        });

        function faqEditor() {
            const existingFaqs = @json($post->faq_schema ?? []);
            const faqs = existingFaqs.map(f => ({
                q: f.name || f.q || '',
                a: f.acceptedAnswer?.text || f.a || ''
            }));
            return {
                faqs: faqs.length > 0 ? faqs : [{ q: '', a: '' }],
            }
        }
    </script>
    @endpush
</x-super-admin-layout>