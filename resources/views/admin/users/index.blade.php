@extends('admin.layout')

@section('content')
    <div class="flex items-center justify-between gap-4">
        <div>
            <div class="text-xl font-semibold">Users</div>
            <div class="text-sm text-[#706f6c]">Monitoring akses login: cabang & role per cabang</div>
        </div>

        <a href="{{ route('admin.users.create') }}" class="border rounded px-4 py-2 bg-[#1b1b18] text-white text-sm">
            Create User
        </a>
    </div>

    <div class="mt-6 bg-white border rounded p-5">
        <form method="GET" action="{{ route('admin.users.index') }}" class="flex items-center justify-between gap-3">
            <input name="q" value="{{ $q }}" class="border rounded px-3 py-2 text-sm w-full lg:w-96" placeholder="Cari nama / email..." />
            <button class="border rounded px-4 py-2 bg-[#1b1b18] text-white" type="submit">Cari</button>
        </form>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-left">
                <tr class="border-b">
                    <th class="py-2 pr-3">User</th>
                    <th class="py-2 pr-3">Cabang (membership)</th>
                    <th class="py-2 pr-3">Role per Cabang</th>
                    <th class="py-2 pr-3">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($users as $u)
                    @php
                        $membership = $u->branches
                            ->map(fn ($b) => $b->company->name.' — '.$b->name)
                            ->values()
                            ->all();

                        $roleParts = $accessSummaryByUserId[$u->id] ?? [];
                    @endphp

                    <tr class="border-b align-top">
                        <td class="py-2 pr-3">
                            <div class="font-medium">{{ $u->name }}</div>
                            <div class="text-xs text-[#706f6c]">{{ $u->email }}</div>
                            <div class="text-xs text-[#706f6c] font-mono">ID: {{ $u->id }}</div>
                        </td>

                        <td class="py-2 pr-3">
                            @if (count($membership) === 0)
                                <div class="text-xs text-[#706f6c]">-</div>
                            @else
                                <ul class="text-xs list-disc list-inside">
                                    @foreach ($membership as $m)
                                        <li>{{ $m }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </td>

                        <td class="py-2 pr-3">
                            @if (count($roleParts) === 0)
                                <div class="text-xs text-[#706f6c]">Belum ada role assignment</div>
                            @else
                                <ul class="text-xs list-disc list-inside">
                                    @foreach ($roleParts as $p)
                                        <li>{{ $p }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </td>

                        <td class="py-2 pr-3">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                                <a class="underline underline-offset-4" href="{{ route('admin.users.show', $u) }}">View</a>
                                <a class="underline underline-offset-4" href="{{ route('admin.users.edit', $u) }}">Edit</a>
                                <a class="underline underline-offset-4" href="{{ route('admin.rbac.user_roles.index', ['user_id' => $u->id]) }}">Atur Roles</a>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection