<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin Login — Lead365</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-900 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-sm">
        <div class="text-center mb-8">
            <div class="inline-flex items-center gap-2">
                <div class="w-10 h-10 bg-red-600 rounded-xl flex items-center justify-center">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                </div>
                <span class="text-2xl font-bold text-white">Lead365</span>
            </div>
            <p class="text-gray-500 text-sm mt-2">Super Admin Panel</p>
        </div>

        <div class="bg-gray-800 rounded-2xl p-8 border border-gray-700">
            <h2 class="text-xl font-bold text-white text-center mb-6">Admin Login <x-icon name="lock" class="h-7 w-7" /></h2>

            <form method="POST" action="{{ route('super.login.post') }}">
                @csrf

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-300 mb-1">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}"
                           class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400 focus:ring-2 focus:ring-red-500 focus:border-red-500"
                           placeholder="admin@leadflow.in" required autofocus>
                    @error('email') <p class="text-red-400 text-sm mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-300 mb-1">Password</label>
                    <input type="password" name="password"
                           class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400 focus:ring-2 focus:ring-red-500 focus:border-red-500"
                           placeholder="••••••••" required>
                </div>

                <label class="flex items-center gap-2 text-sm text-gray-400 mb-6">
                    <input type="checkbox" name="remember" class="rounded bg-gray-700 border-gray-600 text-red-600">
                    Remember me
                </label>

                <button type="submit"
                        class="w-full py-3 bg-red-600 hover:bg-red-700 text-white font-semibold rounded-xl transition-colors">
                    Login to Admin Panel
                </button>
            </form>
        </div>

        <p class="text-center text-gray-600 text-xs mt-4">Lead365 Super Admin Panel • Restricted Access</p>
    </div>
</body>
</html>