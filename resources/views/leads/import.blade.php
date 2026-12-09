<x-app-layout>
    <x-slot:title>Import Leads</x-slot:title>

    <div class="max-w-2xl mx-auto">
        <a href="{{ route('leads.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-4">
            ← Back to Leads
        </a>

        <div class="card p-6">
            <h2 class="text-lg font-bold text-gray-800 mb-2"><x-icon name="download" class="h-4 w-4 inline" /> Import Leads from CSV</h2>
            <p class="text-sm text-gray-500 mb-6">Upload a CSV file with your leads. We'll auto-detect columns.</p>

            <!-- Download Template -->
            <div class="bg-blue-50 border border-blue-100 rounded-xl p-4 mb-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-blue-800"><x-icon name="file-text" class="h-4 w-4 inline" /> Download CSV Template</p>
                        <p class="text-xs text-blue-600 mt-0.5">Use our template for best results</p>
                    </div>
                    <a href="{{ route('leads.import.template') }}" class="btn-sm bg-blue-600 text-white rounded-lg px-3 py-1.5 font-medium hover:bg-blue-700">
                        Download
                    </a>
                </div>
            </div>

            <!-- Upload Form -->
            <form method="POST" action="{{ route('leads.import.process') }}" enctype="multipart/form-data"
                x-data="{ fileName: '', hasFile: false, uploading: false }"
                @submit="uploading = true">
                @csrf

                <div class="border-2 border-dashed border-gray-300 rounded-xl p-8 text-center hover:border-blue-400 transition-colors cursor-pointer"
                     @click="$refs.fileInput.click()"
                     @dragover.prevent="$el.classList.add('border-blue-400', 'bg-blue-50')"
                     @dragleave.prevent="$el.classList.remove('border-blue-400', 'bg-blue-50')"
                       @drop.prevent="$el.classList.remove('border-blue-400', 'bg-blue-50'); $refs.fileInput.files = $event.dataTransfer.files; fileName = $refs.fileInput.files[0]?.name || ''; hasFile = ($refs.fileInput.files.length > 0)">

                    <input type="file" name="file" accept=".csv,.txt" class="hidden" x-ref="fileInput"
                           @change="fileName = $refs.fileInput.files[0]?.name || ''; hasFile = ($refs.fileInput.files.length > 0)">

                    <div x-show="!fileName">
                        <div class="text-4xl mb-3"><x-icon name="file-text" class="h-10 w-10" /></div>
                        <p class="text-sm font-medium text-gray-700">Click to upload or drag & drop</p>
                        <p class="text-xs text-gray-400 mt-1">CSV files only, max 5MB</p>
                    </div>

                    <div x-show="fileName">
                        <div class="text-4xl mb-3"><x-icon name="check-circle" class="h-10 w-10" /></div>
                        <p class="text-sm font-medium text-gray-700" x-text="fileName"></p>
                        <p class="text-xs text-blue-600 mt-1 hover:underline" @click.stop="$refs.fileInput.click()">Change file</p>
                    </div>
                </div>

                @error('file')
                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                @enderror

                <button type="submit"
                    :disabled="!hasFile || uploading"
                        class="btn-primary w-full mt-4 flex items-center justify-center gap-2"
                    :class="{ 'opacity-50 cursor-not-allowed': !hasFile }">
                    <span x-show="!uploading"><x-icon name="download" class="h-4 w-4 inline" /> Import Leads</span>
                    <span x-show="uploading" class="flex items-center gap-2">
                        <svg class="animate-spin h-5 w-5" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        Importing...
                    </span>
                </button>
            </form>

            <!-- Column Mapping Info -->
            <div class="mt-6 pt-6 border-t border-gray-100">
                <h3 class="text-sm font-semibold text-gray-700 mb-3"><x-icon name="file-text" class="h-4 w-4 inline" /> Supported Column Names</h3>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    @foreach([
                        'Name' => 'name, full_name, contact_name',
                        'Phone' => 'phone, mobile, phone_number',
                        'Email' => 'email, email_address',
                        'City' => 'city, location',
                        'Deal Value' => 'deal_value, amount, budget',
                        'Priority' => 'priority (hot/warm/cold)',
                        'Tags' => 'tags (comma separated)',
                        'Notes' => 'notes, comment, message',
                    ] as $field => $columns)
                        <div class="bg-gray-50 rounded-lg p-2">
                            <span class="font-medium text-gray-700">{{ $field }}:</span>
                            <span class="text-gray-500">{{ $columns }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-app-layout>