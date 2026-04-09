@extends('admin.layout')

@section('content')
    <div class="flex items-center justify-between gap-4">
        <div>
            <div class="text-xl font-semibold">Edit User</div>
            <div class="text-sm text-[#706f6c]">{{ $user->email }}</div>
        </div>

        <a href="{{ route('admin.users.show', $user) }}" class="text-sm underline underline-offset-4">Kembali</a>
    </div>

    <div class="mt-6 bg-white border rounded p-5 max-w-xl">
        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-3">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm mb-1">Nama</label>
                <input name="name" class="w-full border rounded px-3 py-2" value="{{ old('name', $user->name) }}" required />
            </div>

            <div>
                <label class="block text-sm mb-1">Email</label>
                <input name="email" type="email" class="w-full border rounded px-3 py-2" value="{{ old('email', $user->email) }}" required />
            </div>

            <div>
                <label class="block text-sm mb-1">Password Baru (opsional)</label>
                <input name="password" type="password" class="w-full border rounded px-3 py-2" />
                <div class="text-xs text-[#706f6c] mt-1">Kosongkan jika tidak ingin mengganti password.</div>
            </div>

            <div>
                <div class="flex items-center justify-between gap-3">
                    <label class="block text-sm">Cabang (membership)</label>
                    <div class="text-xs text-[#706f6c]">Cabang yang bisa dipilih saat login</div>
                </div>

                @php
                    $selectedBranchIds = collect(old('branch_ids', $user->branches->pluck('id')->all()))
                        ->map(fn ($v) => (int) $v)
                        ->values()
                        ->all();

                    $grouped = $branches->groupBy(fn ($b) => (string) $b->company->name);
                @endphp

                <div class="mt-2 max-h-64 overflow-auto border rounded p-3 bg-[#FDFDFC]">
                    @foreach ($grouped as $companyName => $items)
                        <div class="text-sm font-medium">{{ $companyName }}</div>
                        <div class="mt-2 mb-4 space-y-1">
                            @foreach ($items as $b)
                                <label class="flex items-center gap-2 text-sm">
                                    <input type="checkbox" name="branch_ids[]" value="{{ $b->id }}" @checked(in_array((int) $b->id, $selectedBranchIds, true)) />
                                    <span>{{ $b->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>

            <button type="submit" class="border rounded px-4 py-2 bg-[#1b1b18] text-white">Simpan</button>
        </form>
    </div>
@endsection