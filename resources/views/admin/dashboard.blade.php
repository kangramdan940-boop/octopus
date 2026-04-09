@extends('admin.layout')

@section('content')
    <div class="flex items-center justify-between gap-4">
        <div>
            <div class="text-xl font-semibold">Dashboard</div>
            <div class="text-sm text-[#706f6c]">Debug session & RBAC snapshot</div>
        </div>

        @if (Route::has('admin.dashboard.json'))
            <a class="text-sm underline underline-offset-4" href="{{ route('admin.dashboard.json') }}">Lihat JSON</a>
        @endif
    </div>

    <div class="mt-6 grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white border rounded p-5">
            <div class="font-medium">Session</div>
            <div class="mt-3 text-sm space-y-2">
                <div><span class="text-[#706f6c]">Session ID:</span> <span class="font-mono">{{ $sessionId }}</span></div>
                <div><span class="text-[#706f6c]">User ID:</span> <span class="font-mono">{{ $userId }}</span></div>
            </div>
        </div>

        <div class="bg-white border rounded p-5">
            <div class="font-medium">RBAC Snapshot</div>
            <div class="text-xs text-[#706f6c] mt-1">Tersimpan saat login (untuk mengurangi hit database)</div>

            @if (empty($rbacSnapshot))
                <div class="mt-4 text-sm text-[#706f6c]">
                    rbac_snapshot masih kosong. Coba logout lalu login ulang.
                </div>
            @else
                <div class="mt-4 text-sm space-y-2">
                    <div><span class="text-[#706f6c]">Generated at:</span> <span class="font-mono">{{ $rbacSnapshot['generated_at'] ?? '-' }}</span></div>
                    <div><span class="text-[#706f6c]">Snapshot user_id:</span> <span class="font-mono">{{ $rbacSnapshot['user_id'] ?? '-' }}</span></div>
                </div>
            @endif
        </div>
    </div>

    <div class="mt-6 bg-white border rounded p-5">
        <div class="flex items-center justify-between gap-3">
            <div class="font-medium">Snapshot (Pretty)</div>
            <div class="text-xs text-[#706f6c]">Untuk dibaca cepat</div>
        </div>

        <pre class="mt-4 text-xs overflow-auto border rounded p-4 bg-[#FDFDFC] max-h-[650px]">{{ json_encode($rbacSnapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
    </div>
@endsection