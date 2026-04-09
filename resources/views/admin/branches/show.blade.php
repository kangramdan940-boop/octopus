@extends('admin.layout')

@section('content')
    <div class="flex items-center justify-between gap-4">
        <div>
            <div class="text-xl font-semibold">User Detail</div>
            <div class="text-sm text-[#706f6c]">{{ $user->email }}</div>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('admin.users.edit', $user) }}" class="border rounded px-4 py-2 bg-[#1b1b18] text-white text-sm">Edit</a>
            <a href="{{ route('admin.users.index') }}" class="text-sm underline underline-offset-4">Kembali</a>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white border rounded p-5">
            <div class="font-medium">Profil</div>

            <div class="mt-3 text-sm">
                <div><span class="text-[#706f6c]">Nama:</span> {{ $user->name }}</div>
                <div class="mt-1"><span class="text-[#706f6c]">Email:</span> {{ $user->email }}</div>
                <div class="mt-1 font-mono text-xs text-[#706f6c]">ID: {{ $user->id }}</div>
            </div>

            <div class="mt-4">
                <a class="underline underline-offset-4 text-sm" href="{{ route('admin.rbac.user_roles.index', ['user_id' => $user->id]) }}">
                    Atur Roles untuk User ini
                </a>
            </div>
        </div>

        <div class="bg-white border rounded p-5">
            <div class="font-medium">Cabang (membership)</div>

            <div class="mt-3">
                @php
                    $membership = $user->branches
                        ->map(fn ($b) => $b->company->name.' — '.$b->name)
                        ->values()
                        ->all();
                @endphp

                @if (count($membership) === 0)
                    <div class="text-sm text-[#706f6c]">-</div>
                @else
                    <ul class="text-sm list-disc list-inside">
                        @foreach ($membership as $m)
                            <li>{{ $m }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="mt-6 font-medium">Role per Cabang</div>
            <div class="mt-3">
                @if (count($roleParts) === 0)
                    <div class="text-sm text-[#706f6c]">Belum ada role assignment</div>
                @else
                    <ul class="text-sm list-disc list-inside">
                        @foreach ($roleParts as $p)
                            <li>{{ $p }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
@endsection