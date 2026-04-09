@extends('admin.layout')

@section('content')
    <div class="flex items-center justify-between gap-4">
        <div>
            <div class="text-xl font-semibold">Edit Company</div>
            <div class="text-sm text-[#706f6c] font-mono">ID: {{ $company->id }}</div>
        </div>

        <a href="{{ route('admin.companies.index') }}" class="text-sm underline underline-offset-4">Kembali</a>
    </div>

    <div class="mt-6 bg-white border rounded p-5 max-w-xl">
        <form method="POST" action="{{ route('admin.companies.update', $company) }}" class="space-y-3">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm mb-1">Nama Company</label>
                <input name="name" class="w-full border rounded px-3 py-2" value="{{ old('name', $company->name) }}" required />
            </div>

            <button type="submit" class="border rounded px-4 py-2 bg-[#1b1b18] text-white">Simpan</button>
        </form>
    </div>
@endsection