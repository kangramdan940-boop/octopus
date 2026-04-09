<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ config('app.name') }} - 2FA</title>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="bg-[#FDFDFC] text-[#1b1b18] min-h-screen flex items-center justify-center px-4">
    <div class="w-full max-w-md bg-white border rounded p-6">
        <div class="text-lg font-semibold">Verifikasi 2FA</div>
        <div class="text-sm text-[#706f6c] mt-1">Masukkan kode dari Authenticator atau recovery code</div>

        @if ($errors->any())
            <div class="mt-4 px-4 py-3 border rounded">
                <div class="text-sm font-medium">Verifikasi gagal</div>
                <ul class="mt-2 text-sm list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.2fa.verify') }}" class="mt-6 space-y-4">
            @csrf

            <div>
                <label class="block text-sm mb-1">Kode OTP (6 digit)</label>
                <input name="code" class="w-full border rounded px-3 py-2" placeholder="123456" autofocus />
            </div>

            <div>
                <label class="block text-sm mb-1">Recovery Code (opsional)</label>
                <input name="recovery_code" class="w-full border rounded px-3 py-2" placeholder="AB12CD34EF" />
                <div class="text-xs text-[#706f6c] mt-1">Gunakan jika kamu kehilangan akses ke Authenticator.</div>
            </div>

            <button type="submit" class="w-full border rounded px-3 py-2 bg-[#1b1b18] text-white">
                Verifikasi
            </button>
        </form>

        <form method="POST" action="{{ route('admin.logout') }}" class="mt-4">
            @csrf
            <button type="submit" class="w-full border rounded px-3 py-2 text-sm">Logout</button>
        </form>

        @if (config('app.debug'))
            <div class="mt-6 text-xs text-[#706f6c]">
                View: {{ str_replace(base_path().DIRECTORY_SEPARATOR, '', __FILE__) }}
            </div>
        @endif
    </div>
</body>
</html>