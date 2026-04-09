@extends('admin.layout')

@section('content')
    <div class="flex items-center justify-between gap-4">
        <div>
            <div class="text-xl font-semibold">Edit Menu</div>
            <div class="text-sm text-[#706f6c] font-mono">{{ $menu->slug }}</div>
        </div>
        <a href="{{ route('admin.rbac.menus.index') }}" class="text-sm underline underline-offset-4">Kembali</a>
    </div>

    <div class="mt-6 bg-white border rounded p-5 max-w-2xl">
        <form method="POST" action="{{ route('admin.rbac.menus.update', $menu) }}" class="space-y-3">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm mb-1">Nama</label>
                    <input name="name" class="w-full border rounded px-3 py-2" value="{{ old('name', $menu->name) }}" required />
                </div>

                <div>
                    <label class="block text-sm mb-1">Slug</label>
                    <input name="slug" class="w-full border rounded px-3 py-2" value="{{ old('slug', $menu->slug) }}" required />
                </div>
            </div>

            <div>
                <label class="block text-sm mb-1">Parent</label>
                <select name="parent_id" class="w-full border rounded px-3 py-2 text-sm">
                    <option value="">(root)</option>
                    @foreach ($menus as $m)
                        <option value="{{ $m->id }}" @selected((int) old('parent_id', $menu->parent_id ?? 0) === (int) $m->id)>
                            {{ $m->slug }} — {{ $m->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm mb-1">Route</label>
                    <input name="route" class="w-full border rounded px-3 py-2" value="{{ old('route', $menu->route) }}" required />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm mb-1">Icon</label>
                        <input name="icon" class="w-full border rounded px-3 py-2" value="{{ old('icon', $menu->icon) }}" />
                    </div>
                    <div>
                        <label class="block text-sm mb-1">Order</label>
                        <input name="order" type="number" class="w-full border rounded px-3 py-2" value="{{ old('order', $menu->order) }}" />
                    </div>
                </div>
            </div>

            <div>
                <div class="text-sm mb-2">Permissions</div>
                <input id="permFilter" class="border rounded px-3 py-2 text-sm w-full" placeholder="Cari permission..." />

                <div id="permList" class="mt-2 max-h-64 overflow-auto border rounded p-2 space-y-1">
                    @foreach ($permissions as $p)
                        @php($checked = in_array((int) $p->id, $selectedPermissionIds, true))
                        <label class="flex items-center gap-2 text-sm" data-search="{{ strtolower($p->slug.' '.$p->name) }}">
                            <input type="checkbox" name="permission_ids[]" value="{{ $p->id }}" @checked($checked) />
                            <span class="font-mono">{{ $p->slug }}</span>
                            <span class="text-xs text-[#706f6c]">{{ $p->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <button class="border rounded px-4 py-2 bg-[#1b1b18] text-white" type="submit">Simpan</button>

            <script>
                (function () {
                    const input = document.getElementById('permFilter');
                    const items = document.querySelectorAll('#permList [data-search]');

                    input.addEventListener('input', function () {
                        const q = (input.value || '').toLowerCase().trim();
                        items.forEach((el) => {
                            const hay = el.getAttribute('data-search') || '';
                            el.style.display = hay.includes(q) ? '' : 'none';
                        });
                    });
                })();
            </script>
        </form>
    </div>
@endsection