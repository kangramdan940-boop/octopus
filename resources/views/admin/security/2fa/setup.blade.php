

@extends('admin.layout')

@section('content')
    <div class="flex items-center justify-between gap-4">
        <div>
            <div class="text-xl font-semibold">Setup 2FA</div>
            <div class="text-sm text-[#706f6c]">Simpan recovery codes dan verifikasi OTP</div>
        </div>

        <a href="{{ route('admin.security.2fa') }}" class="text-sm underline underline-offset-4">Kembali</a>
    </div>

    <div class="mt-6 grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white border rounded p-5">
            <div class="font-medium">Secret</div>
            <div class="text-xs text-[#706f6c] mt-1">Bisa diinput manual di Authenticator</div>

            <div class="mt-3 font-mono text-sm border rounded p-3 bg-[#FDFDFC] break-all">{{ $secret }}</div>

            <div class="mt-4 font-medium">OTPAuth URI</div>
            <div class="mt-2 font-mono text-xs border rounded p-3 bg-[#FDFDFC] break-all">{{ $otpauth }}</div>
        </div>

        <div class="bg-white border rounded p-5">
            <div class="font-medium">Recovery Codes</div>
            <div class="text-xs text-[#706f6c] mt-1">Simpan di tempat aman. Kode ini hanya ditampilkan sekali.</div>

            <div class="mt-3 grid grid-cols-2 gap-2">
                @foreach ($recoveryCodes as $c)
                    <div class="font-mono text-sm border rounded p-2 bg-[#FDFDFC]">{{ $c }}</div>
                @endforeach
            </div>

            <form class="mt-6 space-y-3" method="POST" action="{{ route('admin.security.2fa.confirm') }}">
                @csrf

                <div>
                    <label class="block text-sm mb-1">Masukkan OTP (6 digit)</label>
                    <input name="code" class="w-full border rounded px-3 py-2" placeholder="123456" required />
                </div>

                <button type="submit" class="border rounded px-4 py-2 bg-[#1b1b18] text-white">Konfirmasi & Aktifkan</button>
            </form>
        </div>
    </div>
@endsection