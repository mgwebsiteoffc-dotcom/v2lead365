<x-app-layout>
    <x-slot:title>New Support Ticket</x-slot:title>

    <a href="{{ route('support.index') }}" class="text-sm text-gray-400 hover:text-gray-600 mb-4 inline-block">← Back to Support</a>

    <div class="max-w-2xl">
        <div class="mb-6">
            <h2 class="text-xl font-bold text-gray-800">Open a new ticket</h2>
            <p class="text-gray-500 text-sm">Describe your issue and our team will respond here.</p>
        </div>

        @if($errors->any())
            <div class="mb-4 p-3 rounded-xl bg-red-50 border border-red-200 text-sm text-red-700">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('support.store') }}" class="card p-6 space-y-4">
            @csrf

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Subject</label>
                <input type="text" name="subject" value="{{ old('subject') }}" required maxlength="150"
                       class="input-field" placeholder="Short summary of the issue">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                    <select name="category" class="input-field">
                        @foreach($categories as $c)
                            <option value="{{ $c }}" @selected(old('category') === $c)>{{ ucfirst(str_replace('_', ' ', $c)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Priority</label>
                    <select name="priority" class="input-field">
                        @foreach($priorities as $p)
                            <option value="{{ $p }}" @selected(old('priority', 'medium') === $p)>{{ ucfirst($p) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                <textarea name="description" rows="6" required maxlength="5000"
                          class="input-field" placeholder="What happened? Include steps to reproduce, screenshots links, and anything that helps us understand.">{{ old('description') }}</textarea>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit" class="btn-primary btn-sm">Submit Ticket</button>
                <a href="{{ route('support.index') }}" class="btn-secondary btn-sm">Cancel</a>
            </div>
        </form>
    </div>
</x-app-layout>
