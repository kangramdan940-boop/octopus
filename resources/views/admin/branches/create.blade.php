@extends('admin.layout')

@section('content')
    <div class="flex items-center justify-between gap-4">
        <div>
            <div class="text-xl font-semibold">Create Branch</div>
            <div class="text-sm text-[#706f6c]">Tambah cabang baru</div>
        </div>

        <a href="{{ route('admin.branches.index') }}" class="text-sm underline underline-offset-4">Kembali</a>
    </div>

    <div class="mt-6 bg-white border rounded p-5 max-w-xl">
        <form method="POST" action="{{ route('admin.branches.store') }}" class="space-y-3">
            @csrf

            <div>
                <label class="block text-sm mb-1">Company</label>
                <select name="company_id" class="w-full border rounded px-3 py-2 text-sm" required>
                    @foreach ($companies as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm mb-1">Nama Branch</label>
                <input name="name" class="w-full border rounded px-3 py-2" value="{{ old('name') }}" required />
            </div>

            <button type="submit" class="border rounded px-4 py-2 bg-[#1b1b18] text-white">Simpan</button>
        </form>
    </div>
@endsection