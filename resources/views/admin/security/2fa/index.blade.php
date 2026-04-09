@extends('admin.layout')

@section('content')
    <div class="flex items-center justify-between gap-4">
        <div>
            <div class="text-xl font-semibold">Manajemen 2FA</div>
            <div class="text-sm text-[#706f6c]">Enable/disable 2FA untuk akun admin</div>
        </div>
    </div>

    <div class="mt-6 bg-white border rounded p-5 max-w-2xl">
        <div class="text-sm">
            <div><span class="text-[#706f6c]">User:</span> {{ $user->name }} — {{ $user->email }}</div>
            <div class="mt-1">
                <span class="text-[#706f6c]">Status:</span>
                @if ($user->twoFactorEnabled())
                    <span class="font-medium">Enabled</span>
                @else
                    <span class="font-medium">Disabled</span>
                @endif
            </div>
        </div>

        @if (! $user->twoFactorEnabled())
            <form class="mt-6" method="POST" action="{{ route('admin.security.2fa.enable') }}">
                @csrf
                <button type="submit" class="border rounded px-4 py-2 bg-[#1b1b18] text-white">Enable 2FA</button>
            </form>
        @else
            <div class="mt-6 text-sm text-[#706f6c]">
                Jika 2FA dinonaktifkan, login tidak akan meminta OTP lagi.
            </div>

            <form class="mt-4 space-y-3" method="POST" action="{{ route('admin.security.2fa.disable') }}">
                @csrf

                <div>
                    <label class="block text-sm mb-1">Konfirmasi Password</label>
                    <input type="password" name="password" class="w-full border rounded px-3 py-2" required />
                </div>

                <button type="submit" class="border rounded px-4 py-2">Disable 2FA</button>
            </form>
        @endif
    </div>
@endsection