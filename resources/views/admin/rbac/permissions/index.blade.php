@extends('admin.layout')

@section('content')
    <div class="flex items-center justify-between gap-4">
        <div>
            <div class="text-xl font-semibold">Permissions</div>
            <div class="text-sm text-[#706f6c]">Format: resource.action (contoh: user.view)</div>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white border rounded p-5">
            <div class="font-medium">Generate CRUD</div>
            <div class="text-xs text-[#706f6c] mt-1">Contoh: aksesoris → aksesoris.view/create/update/delete</div>

            <form method="POST" action="{{ route('admin.rbac.permissions.generate') }}" class="mt-4 space-y-3">
                @csrf

                <div>
                    <label class="block text-sm mb-1">Resource</label>
                    <input id="resInput" name="resource" class="w-full border rounded px-3 py-2" placeholder="aksesoris" required />
                    <div class="text-xs text-[#706f6c] mt-1">Akan dinormalisasi jadi huruf kecil + underscore.</div>
                </div>

                <div>
                    <label class="block text-sm mb-1">Label (opsional)</label>
                    <input id="labelInput" name="label" class="w-full border rounded px-3 py-2" placeholder="Aksesoris" />
                </div>

                <div class="border rounded p-3 bg-[#FDFDFC]">
                    <div class="text-xs text-[#706f6c]">Preview</div>
                    <div id="previewList" class="mt-2 space-y-1 text-sm font-mono"></div>
                </div>

                <button class="border rounded px-3 py-2 bg-[#1b1b18] text-white w-full" type="submit">Generate</button>
            </form>

            <div class="mt-6 border-t pt-5">
                <div class="font-medium">Tambah Permission</div>

                <form method="POST" action="{{ route('admin.rbac.permissions.store') }}" class="mt-4 space-y-3">
                    @csrf

                    <div>
                        <label class="block text-sm mb-1">Nama</label>
                        <input name="name" class="w-full border rounded px-3 py-2" required />
                    </div>

                    <div>
                        <label class="block text-sm mb-1">Slug</label>
                        <input name="slug" class="w-full border rounded px-3 py-2" placeholder="user.view" required />
                        <div class="text-xs text-[#706f6c] mt-1">Gunakan format resource.action.</div>
                    </div>

                    <button class="border rounded px-3 py-2 bg-[#1b1b18] text-white w-full" type="submit">Simpan</button>
                </form>
            </div>

            <script>
                (function () {
                    const resInput = document.getElementById('resInput');
                    const previewList = document.getElementById('previewList');

                    const normalize = (v) => {
                        return (v || '')
                            .trim()
                            .toLowerCase()
                            .replace(/\s+/g, '_')
                            .replace(/-+/g, '_')
                            .replace(/[^a-z0-9_]/g, '');
                    };

                    const render = () => {
                        const base = normalize(resInput.value);
                        previewList.innerHTML = '';
                        if (!base) return;

                        ['view', 'create', 'update', 'delete'].forEach((a) => {
                            const div = document.createElement('div');
                            div.textContent = base + '.' + a;
                            previewList.appendChild(div);
                        });
                    };

                    resInput.addEventListener('input', render);
                    render();
                })();
            </script>
        </div>

        <div class="bg-white border rounded p-5 lg:col-span-2">
            <div class="flex items-center justify-between gap-3">
                <div class="font-medium">Daftar Permission</div>
                <input id="permSearch" class="border rounded px-3 py-2 text-sm w-72" placeholder="Cari slug/nama..." />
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
                    <tbody id="permRows">
                    @foreach ($permissions as $permission)
                        <tr class="border-b" data-search="{{ strtolower($permission->slug.' '.$permission->name) }}">
                            <td class="py-2 pr-3 font-mono">{{ $permission->slug }}</td>
                            <td class="py-2 pr-3">{{ $permission->name }}</td>
                            <td class="py-2 pr-3">
                                <div class="flex items-center gap-2">
                                    <a class="underline underline-offset-4" href="{{ route('admin.rbac.permissions.edit', $permission) }}">Edit</a>
                                    <form method="POST" action="{{ route('admin.rbac.permissions.destroy', $permission) }}" onsubmit="return confirm('Hapus permission ini?')">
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
                    const input = document.getElementById('permSearch');
                    const rows = document.querySelectorAll('#permRows tr');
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