<x-super-admin-layout>
    <x-slot:title>Create Blog Post</x-slot:title>

    <a href="{{ route('super.blog.index') }}" class="text-sm text-gray-400 hover:text-gray-200 mb-4 inline-block">← Back</a>

    <form method="POST" action="{{ route('super.blog.store') }}" enctype="multipart/form-data"
          id="blog-form" onsubmit="return prepareBlogSubmit()">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Main Content --}}
            <div class="lg:col-span-2 space-y-4">
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
                    <h3 class="text-white font-semibold mb-4"><x-icon name="edit" class="h-4 w-4 inline" /> Content</h3>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm text-gray-300 mb-1">Title *</label>
                            <input type="text" name="title" value="{{ old('title') }}"
                                   class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400"
                                   placeholder="How to Reduce Meta Ad CPL by 40%" required>
                            @error('title') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-sm text-gray-300 mb-1">Slug</label>
                            <input type="text" name="slug" value="{{ old('slug') }}"
                                   class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400 font-mono text-sm"
                                   placeholder="auto-generated-from-title">
                        </div>

                        <div>
                            <label class="block text-sm text-gray-300 mb-1">Excerpt</label>
                            <textarea name="excerpt" rows="2"
                                      class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400"
                                      placeholder="Brief summary for listing pages (max 500 chars)">{{ old('excerpt') }}</textarea>
                        </div>

                        <div>
                            <label class="block text-sm text-gray-300 mb-1">
                                Body *
                                <span id="body-error" class="text-red-400 text-xs ml-2 hidden">Body content is required</span>
                            </label>
                            {{-- NO required attribute — we validate manually --}}
                            <textarea name="body" rows="20"
                                      class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400 font-mono text-sm"
                                      id="blog-content"
                                      placeholder="Write your blog post content here...">{{ old('body') }}</textarea>
                            @error('body') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                {{-- SEO Section --}}
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
                    <h3 class="text-white font-semibold mb-4"><x-icon name="search" class="h-4 w-4 inline" /> SEO Settings</h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm text-gray-300 mb-1">
                                Meta Title
                                <span class="text-gray-500 text-xs ml-1" id="meta-title-count">(0/60)</span>
                            </label>
                            <input type="text" name="meta_title" value="{{ old('meta_title') }}" maxlength="60"
                                   class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400"
                                   placeholder="How to Reduce Meta Ad CPL by 40% | Lead365 Blog"
                                   oninput="document.getElementById('meta-title-count').textContent = '(' + this.value.length + '/60)'">
                        </div>
                        <div>
                            <label class="block text-sm text-gray-300 mb-1">
                                Meta Description
                                <span class="text-gray-500 text-xs ml-1" id="meta-desc-count">(0/160)</span>
                            </label>
                            <textarea name="meta_description" rows="2" maxlength="160"
                                      class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400"
                                      placeholder="Learn proven strategies to reduce your Facebook and Instagram ad cost per lead..."
                                      oninput="document.getElementById('meta-desc-count').textContent = '(' + this.value.length + '/160)'">{{ old('meta_description') }}</textarea>
                        </div>
                        <div>
                            <label class="block text-sm text-gray-300 mb-1">Meta Keywords <span class="text-gray-500 text-xs">(comma separated)</span></label>
                            <input type="text" name="meta_keywords" value="{{ old('meta_keywords') }}"
                                   class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400"
                                   placeholder="meta ads, CPL, facebook ads, lead generation">
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm text-gray-300 mb-1">OG Title</label>
                                <input type="text" name="og_title" value="{{ old('og_title') }}"
                                       class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400">
                            </div>
                            <div>
                                <label class="block text-sm text-gray-300 mb-1">OG Description</label>
                                <input type="text" name="og_description" value="{{ old('og_description') }}"
                                       class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400">
                            </div>
                        </div>
                        <label class="flex items-center gap-2 text-sm text-gray-400 cursor-pointer">
                            <input type="checkbox" name="noindex" value="1" class="rounded bg-gray-700 border-gray-600 text-blue-600">
                            No Index (hide from search engines)
                        </label>
                    </div>
                </div>

                {{-- FAQ Schema (AEO) --}}
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-6" x-data="faqBuilder()">
                    <h3 class="text-white font-semibold mb-2"><x-icon name="help-circle" class="h-4 w-4 inline" /> FAQ Schema (AEO)</h3>
                    <p class="text-xs text-gray-500 mb-4">Add FAQs to appear in Google's "People Also Ask" and AI answers</p>

                    <div class="space-y-3 mb-3">
                        <template x-for="(faq, i) in faqs" :key="i">
                            <div class="bg-gray-700/50 rounded-lg p-3 border border-gray-600">
                                <div class="flex items-start gap-2">
                                    <span class="text-xs text-gray-400 mt-2" x-text="'Q' + (i+1)"></span>
                                    <div class="flex-1 space-y-2">
                                        <input type="text" x-model="faq.q"
                                               class="w-full px-3 py-1.5 bg-gray-700 border border-gray-600 rounded-lg text-white text-sm"
                                               placeholder="Question...">
                                        <textarea x-model="faq.a" rows="2"
                                                  class="w-full px-3 py-1.5 bg-gray-700 border border-gray-600 rounded-lg text-white text-sm"
                                                  placeholder="Answer..."></textarea>
                                    </div>
                                    <button type="button" @click="faqs.splice(i, 1)" class="text-red-400 text-xs mt-2"><x-icon name="x" class="h-4 w-4" /></button>
                                </div>
                            </div>
                        </template>
                    </div>

                    <button type="button" @click="faqs.push({q:'',a:''})"
                            class="text-xs text-blue-400 hover:text-blue-300 font-medium">+ Add FAQ</button>

                    <input type="hidden" name="faq_json" :value="JSON.stringify(faqs.filter(f => f.q && f.a))">
                </div>
            </div>

            {{-- Sidebar --}}
            <div class="space-y-4">
                {{-- Publish Settings --}}
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-5">
                    <h3 class="text-white font-semibold mb-4"><x-icon name="upload" class="h-4 w-4 inline" /> Publish</h3>
                    <div class="space-y-3">
                        <div>
                            <label class="block text-sm text-gray-300 mb-1">Status</label>
                            <select name="status" class="w-full px-3 py-2 bg-gray-700 border border-gray-600 rounded-xl text-gray-300 text-sm">
                                <option value="draft"> Draft</option>
                                <option value="published"> Published</option>
                                <option value="scheduled"> Scheduled</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm text-gray-300 mb-1">Publish Date</label>
                            <input type="datetime-local" name="published_at"
                                   class="w-full px-3 py-2 bg-gray-700 border border-gray-600 rounded-xl text-gray-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm text-gray-300 mb-1">Category</label>
                            <select name="blog_category_id" class="w-full px-3 py-2 bg-gray-700 border border-gray-600 rounded-xl text-gray-300 text-sm">
                                <option value="">None</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm text-gray-300 mb-1">Tags (comma separated)</label>
                            <input type="text" name="tags"
                                   class="w-full px-3 py-2 bg-gray-700 border border-gray-600 rounded-xl text-gray-300 text-sm"
                                   placeholder="meta-ads, crm, tips">
                        </div>
                        <div>
                            <label class="block text-sm text-gray-300 mb-1">Author Name</label>
                            <input type="text" name="author_name"
                                   class="w-full px-3 py-2 bg-gray-700 border border-gray-600 rounded-xl text-gray-300 text-sm"
                                   placeholder="Lead365 Team">
                        </div>
                        <label class="flex items-center gap-2 text-sm text-gray-400 cursor-pointer">
                            <input type="checkbox" name="is_featured" value="1" class="rounded bg-gray-700 border-gray-600 text-blue-600">
                            Featured Post
                        </label>
                    </div>

                    <button type="submit" id="submit-btn"
                            class="w-full mt-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-medium transition-colors">
                        Create Post
                    </button>
                </div>

                {{-- Image --}}
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-5">
                    <h3 class="text-white font-semibold mb-3"><x-icon name="image" class="h-4 w-4 inline" /> Featured Image</h3>
                    <input type="file" name="featured_image" accept="image/*"
                           class="w-full text-sm text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-gray-700 file:text-gray-300 hover:file:bg-gray-600">
                    <div class="mt-2">
                        <label class="block text-xs text-gray-500 mb-1">Image Alt Text</label>
                        <input type="text" name="featured_image_alt"
                               class="w-full px-3 py-1.5 bg-gray-700 border border-gray-600 rounded-lg text-gray-300 text-xs"
                               placeholder="Descriptive alt text for SEO">
                    </div>
                </div>

                {{-- SEO Checklist --}}
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-5" id="seo-checklist">
                    <h3 class="text-white font-semibold mb-3"><x-icon name="check-circle" class="h-4 w-4 inline" /> SEO/AEO Checklist</h3>
                    <div class="space-y-1.5 text-xs text-gray-400">
                        <p id="check-title"><x-icon name="square" class="h-4 w-4 inline" /> Title under 60 characters</p>
                        <p id="check-meta-desc"><x-icon name="square" class="h-4 w-4 inline" /> Meta description under 160 chars</p>
                        <p id="check-image"><x-icon name="square" class="h-4 w-4 inline" /> Featured image with alt text</p>
                        <p id="check-faq"><x-icon name="square" class="h-4 w-4 inline" /> At least 1 FAQ added</p>
                        <p><x-icon name="square" class="h-4 w-4 inline" /> Internal links in body</p>
                        <p><x-icon name="square" class="h-4 w-4 inline" /> Target keyword in H1</p>
                        <p id="check-words"><x-icon name="square" class="h-4 w-4 inline" /> Content > 800 words</p>
                        <p><x-icon name="square" class="h-4 w-4 inline" /> Short paragraphs (2-3 sentences)</p>
                        <p><x-icon name="square" class="h-4 w-4 inline" /> Question-based headings (AEO)</p>
                        <p><x-icon name="square" class="h-4 w-4 inline" /> Schema markup auto-generated <x-icon name="check-circle" class="h-4 w-4" /></p>
                    </div>
                </div>
            </div>
        </div>
    </form>

    @push('scripts')
    {{-- TinyMCE --}}
    <script src="https://cdn.tiny.cloud/1/py0ferr8zuqpdxsbtadnn8zlykn7jdea0pemtlydi0x92oyf/tinymce/7/tinymce.min.js" referrerpolicy="origin"></script>

    <script>
        // ===== TinyMCE Init =====
        let editorReady = false;

        document.addEventListener('DOMContentLoaded', function() {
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
                        font-size: 15px;
                        line-height: 1.7;
                        color: #e5e7eb;
                        background: #1f2937;
                        padding: 16px;
                    }
                    a { color: #60a5fa; }
                    h1, h2, h3, h4 { color: #f9fafb; margin-top: 1.5em; }
                    p { margin-bottom: 1em; }
                    img { max-width: 100%; height: auto; border-radius: 8px; }
                    blockquote { border-left: 3px solid #3b82f6; padding-left: 16px; color: #9ca3af; }
                    code { background: #374151; padding: 2px 6px; border-radius: 4px; font-size: 13px; }
                    pre { background: #111827; padding: 16px; border-radius: 8px; overflow-x: auto; }
                    table { border-collapse: collapse; width: 100%; }
                    th, td { border: 1px solid #374151; padding: 8px 12px; }
                    th { background: #374151; }
                `,
                skin: 'oxide-dark',
                content_css: 'dark',
                image_title: true,
                automatic_uploads: true,
                file_picker_types: 'image',
                branding: false,
                promotion: false,
                statusbar: true,
                wordcount_countcharacters: true,
                setup: function(editor) {
                    editor.on('init', function() {
                        editorReady = true;
                        console.log('TinyMCE ready ');
                    });
                },
            });
        });

        // ===== Form Submit Handler =====
        function prepareBlogSubmit() {
            // Step 1: Sync TinyMCE content to textarea
            if (typeof tinymce !== 'undefined' && tinymce.get('blog-content')) {
                tinymce.get('blog-content').save();
            }

            // Step 2: Get the content
            const textarea = document.getElementById('blog-content');
            const content = textarea.value.trim();
            const errorEl = document.getElementById('body-error');

            // Step 3: Validate body is not empty
            if (!content || content === '<p><br></p>' || content === '<p>&nbsp;</p>' || content.replace(/<[^>]*>/g, '').trim() === '') {
                errorEl.classList.remove('hidden');
                errorEl.textContent = 'Body content is required';

                // Scroll to editor
                textarea.closest('.space-y-4')?.scrollIntoView({ behavior: 'smooth', block: 'center' });

                // Focus TinyMCE
                if (tinymce.get('blog-content')) {
                    tinymce.get('blog-content').focus();
                }

                return false; // Prevent submit
            }

            // Step 4: Clear error
            errorEl.classList.add('hidden');

            // Step 5: Disable button to prevent double submit
            const btn = document.getElementById('submit-btn');
            btn.textContent = 'Publishing...';
            btn.disabled = true;

            return true; // Allow submit
        }

        // ===== FAQ Builder =====
        function faqBuilder() {
            return {
                faqs: [{ q: '', a: '' }],
            }
        }
    </script>
    @endpush
</x-super-admin-layout>