@extends('admin.layout')

@section('content')
    <div class="flex items-center justify-between gap-4">
        <div>
            <div class="text-xl font-semibold">Roles</div>
            <div class="text-sm text-[#706f6c]">Kelola roles (global)</div>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white border rounded p-5">
            <div class="font-medium">Tambah Role</div>

            <form method="POST" action="{{ route('admin.rbac.roles.store') }}" class="mt-4 space-y-3">
                @csrf

                <div>
                    <label class="block text-sm mb-1">Nama</label>
                    <input name="name" class="w-full border rounded px-3 py-2" required />
                </div>

                <div>
                    <label class="block text-sm mb-1">Slug</label>
                    <input name="slug" class="w-full border rounded px-3 py-2" placeholder="admin / manager / staff" required />
                    <div class="text-xs text-[#706f6c] mt-1">Huruf kecil, angka, titik/strip/underscore.</div>
                </div>

                <button class="border rounded px-3 py-2 bg-[#1b1b18] text-white w-full" type="submit">Simpan</button>
            </form>
        </div>

        <div class="bg-white border rounded p-5 lg:col-span-2">
            <div class="flex items-center justify-between gap-3">
                <div class="font-medium">Daftar Role</div>
                <input id="roleSearch" class="border rounded px-3 py-2 text-sm w-64" placeholder="Cari slug/nama..." />
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-left">
                    <tr class="border-b">
                        <th class="py-2 pr-3">Slug</th>
                        <th class="py-2 pr-3">Nama</th>
                        <th class="py-2 pr-3">Aksi</th>
                    </tr>
                    </thead>
                    <tbody id="roleRows">
                    @foreach ($roles as $role)
                        <tr class="border-b" data-search="{{ strtolower($role->slug.' '.$role->name) }}">
                            <td class="py-2 pr-3 font-mono">{{ $role->slug }}</td>
                            <td class="py-2 pr-3">{{ $role->name }}</td>
                            <td class="py-2 pr-3">
                                <div class="flex items-center gap-2">
                                    <a class="underline underline-offset-4" href="{{ route('admin.rbac.roles.edit', $role) }}">Edit</a>
                                    <a class="underline underline-offset-4" href="{{ route('admin.rbac.role_permissions.edit', $role) }}">Permissions</a>
                                    <form method="POST" action="{{ route('admin.rbac.roles.destroy', $role) }}" onsubmit="return confirm('Hapus role ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="underline underline-offset-4" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <script>
                (function () {
                    const input = document.getElementById('roleSearch');
                    const rows = document.querySelectorAll('#roleRows tr');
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
    </div>
@endsection