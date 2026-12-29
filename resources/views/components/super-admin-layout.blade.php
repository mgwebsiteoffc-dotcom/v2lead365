@props(['title' => 'Dashboard'])

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — Lead365 Admin</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="sa-shell sidebar-pre-init font-sans antialiased bg-gray-900 text-gray-100" x-data="{ sidebarOpen: false }" x-init="$el.classList.remove('sidebar-pre-init')">

<div class="min-h-screen flex">
    @include('super-admin.partials.sidebar')

    <div class="flex-1 lg:ml-64">
        @include('super-admin.partials.topbar')

        <main class="p-4 sm:p-6 xl:p-8">
            @if(session('success'))
                <div class="alert alert-success" x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)">
                    <x-icon name="check-circle" class="h-4 w-4 text-green-400" />
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-error" x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 8000)">
                    <x-icon name="x-circle" class="h-4 w-4 text-red-400" />
                    <span>{{ session('error') }}</span>
                </div>
            @endif
            @if(session('warning'))
                <div class="alert alert-warning">
                    <x-icon name="alert-triangle" class="h-4 w-4 text-amber-400" />
                    <span>{{ session('warning') }}</span>
                </div>
            @endif
            @if(session('info'))
                <div class="alert alert-info">
                    <x-icon name="info" class="h-4 w-4 text-blue-400" />
                    <span>{{ session('info') }}</span>
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-error">
                    <x-icon name="x-circle" class="h-4 w-4 text-red-400" />
                    <div>
                        @foreach($errors->all() as $error) <p>{{ $error }}</p> @endforeach
                    </div>
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>
</div>

@stack('scripts')
</body>
</html>