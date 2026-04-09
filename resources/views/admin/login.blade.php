<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ config('app.name') }} - Admin Login</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#FDFDFC] text-[#1b1b18] min-h-screen flex items-center justify-center px-4">
    <div class="w-full max-w-md bg-white border rounded p-6">
        <div class="text-lg font-semibold">Admin Login</div>
        <div class="text-sm text-[#706f6c] mt-1">Masuk untuk mengelola RBAC</div>

        @if ($errors->any())
            <div class="mt-4 px-4 py-3 border rounded">
                <div class="text-sm font-medium">Login gagal</div>
                <ul class="mt-2 text-sm list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.submit') }}" class="mt-6 space-y-4">
            @csrf

            <div>
                <label class="block text-sm mb-1">Email</label>
                <input name="email" type="email" value="{{ old('email') }}" class="w-full border rounded px-3 py-2" required />
            </div>

            <div>
                <label class="block text-sm mb-1">Password</label>
                <input name="password" type="password" class="w-full border rounded px-3 py-2" required />
            </div>

            <button type="submit" class="w-full border rounded px-3 py-2 bg-[#1b1b18] text-white">
                Login
            </button>

            <div class="text-xs text-[#706f6c]">
                Default seed: admin@example.com / password
            </div>
        </form>

        @if (config('app.debug'))
            <div class="mt-6 text-xs text-[#706f6c]">
                View: {{ str_replace(base_path().DIRECTORY_SEPARATOR, '', __FILE__) }}
            </div>
        @endif
    </div>
</body>
</html>