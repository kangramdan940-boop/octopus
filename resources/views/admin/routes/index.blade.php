@extends('admin.layout')

@section('content')
    <div class="flex items-center justify-between gap-4">
        <div>
            <div class="text-xl font-semibold">Daftar Routes</div>
            <div class="text-sm text-[#706f6c]">
                @if ($showAll)
                    Menampilkan semua route (web + api)
                @else
                    Menampilkan route API saja (prefix /api)
                @endif
            </div>
        </div>

        <div class="flex items-center gap-3">
            @if ($showAll)
                <a class="text-sm underline underline-offset-4" href="{{ route('admin.routes.index') }}">Hanya API</a>
            @else
                <a class="text-sm underline underline-offset-4" href="{{ route('admin.routes.index', ['all' => 1]) }}">Semua Route</a>
            @endif
        </div>
    </div>

    <div class="mt-6 bg-white border rounded p-5">
        <div class="flex items-center justify-between gap-3">
            <div class="font-medium">Routes</div>
            <input id="routeSearch" class="border rounded px-3 py-2 text-sm w-96" placeholder="Cari method/uri/name/action/middleware..." />
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-left">
                <tr class="border-b">
                    <th class="py-2 pr-3">Methods</th>
                    <th class="py-2 pr-3">URI</th>
                    <th class="py-2 pr-3">Name</th>
                    <th class="py-2 pr-3">Action</th>
                    <th class="py-2 pr-3">Middleware</th>
                </tr>
                </thead>
                <tbody id="routeRows">
                @foreach ($rows as $r)
                    @php($hay = strtolower(($r['methods'] ?? '').' '.($r['uri'] ?? '').' '.($r['name'] ?? '').' '.($r['action'] ?? '').' '.($r['middleware'] ?? '')))
                    <tr class="border-b" data-search="{{ $hay }}">
                        <td class="py-2 pr-3 font-mono">{{ $r['methods'] }}</td>
                        <td class="py-2 pr-3 font-mono">{{ $r['uri'] }}</td>
                        <td class="py-2 pr-3 font-mono">{{ $r['name'] ?? '-' }}</td>
                        <td class="py-2 pr-3 font-mono">{{ $r['action'] ?? '-' }}</td>
                        <td class="py-2 pr-3">{{ $r['middleware'] !== '' ? $r['middleware'] : '-' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <script>
            (function () {
                const input = document.getElementById('routeSearch');
                const rows = document.querySelectorAll('#routeRows tr');

                input.addEventListener('input', function () {
                    const q = (input.value || '').toLowerCase().trim();
                    rows.forEach((tr) => {
                        const hay = tr.getAttribute('data-search') || '';
                        tr.style.display = hay.includes(q) ? '' : 'none';
                    });
                });
            })();
        </script>
    </div>
@endsection