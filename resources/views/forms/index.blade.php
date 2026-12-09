<x-app-layout>
    <x-slot:title>Lead Forms</x-slot:title>

    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl font-bold text-gray-800"><x-icon name="file-text" class="h-4 w-4 inline" /> Lead Forms</h2>
            <p class="text-gray-500 text-sm">Create forms to capture leads from anywhere</p>
        </div>
        <a href="{{ route('forms.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="h-4 w-4 inline" /> Create Form</a>
    </div>

    @if($forms->isNotEmpty())
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($forms as $form)
                <div class="card p-5 hover:shadow-md transition-shadow">
                    <div class="flex items-start justify-between mb-3">
                        <div>
                            <h3 class="font-semibold text-gray-800">{{ $form->name }}</h3>
                            <p class="text-xs text-gray-400 mt-0.5">{{ count($form->fields) }} fields</p>
                        </div>
                        <span class="badge {{ $form->is_active ? 'badge-green' : 'badge-gray' }} text-xs">
                            {{ $form->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </div>

                    @if($form->description)
                        <p class="text-sm text-gray-500 mb-3 line-clamp-2">{{ $form->description }}</p>
                    @endif

                    <div class="flex items-center gap-4 text-sm text-gray-500 mb-4">
                        <span><x-icon name="download" class="h-4 w-4 inline" /> {{ $form->leads_count }} leads</span>
                        <span><x-icon name="calendar" class="h-4 w-4 inline" /> {{ $form->created_at->format('d M Y') }}</span>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('forms.show', $form) }}" class="btn-primary btn-sm flex-1 text-center text-xs">View & Share</a>
                        <a href="{{ route('forms.edit', $form) }}" class="btn-secondary btn-sm text-xs">Edit</a>
                        <form method="POST" action="{{ route('forms.toggle', $form) }}" class="inline">
                            @csrf @method('PATCH')
                            <button type="submit" class="btn-sm text-xs {{ $form->is_active ? 'text-red-500' : 'text-green-500' }} hover:bg-gray-50 border border-gray-200 rounded-xl px-2 py-1.5">
                                <x-icon :name=\"$form->is_active ? 'toggle-on' : 'toggle-off'\" class="h-5 w-5" />
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6">{{ $forms->links() }}</div>
    @else
        <div class="card p-12 text-center">
            <div class="text-5xl mb-4"><x-icon name="file-text" class="h-10 w-10" /></div>
            <h3 class="text-lg font-semibold text-gray-800 mb-2">No Forms Yet</h3>
            <p class="text-gray-500 text-sm mb-6">Create your first lead form and start capturing leads</p>
            <a href="{{ route('forms.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4 inline" /> Create Your First Form</a>
        </div>
    @endif
</x-app-layout>