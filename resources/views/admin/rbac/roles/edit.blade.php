@extends('admin.layout')

@section('content')
    <div class="flex items-center justify-between gap-4">
        <div>
            <div class="text-xl font-semibold">Edit Role</div>
            <div class="text-sm text-[#706f6c] font-mono">{{ $role->slug }}</div>
        </div>

        <a href="{{ route('admin.rbac.roles.index') }}" class="text-sm underline underline-offset-4">Kembali</a>
    </div>

    <div class="mt-6 bg-white border rounded p-5 max-w-xl">
        <form method="POST" action="{{ route('admin.rbac.roles.update', $role) }}" class="space-y-3">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm mb-1">Nama</label>
                <input name="name" class="w-full border rounded px-3 py-2" value="{{ old('name', $role->name) }}" required />
            </div>

            <div>
                <label class="block text-sm mb-1">Slug</label>
                <input name="slug" class="w-full border rounded px-3 py-2" value="{{ old('slug', $role->slug) }}" required />
                <div class="text-xs text-[#706f6c] mt-1">Huruf kecil, angka, titik/strip/underscore.</div>
            </div>

            <div class="flex items-center gap-3">
                <button class="border rounded px-3 py-2 bg-[#1b1b18] text-white" type="submit">Simpan</button>
                <a class="underline underline-offset-4 text-sm" href="{{ route('admin.rbac.role_permissions.edit', $role) }}">Atur Permissions</a>
            </div>
        </form>
    </div>
@endsection