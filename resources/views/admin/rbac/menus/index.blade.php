@extends('admin.layout')

@section('content')
    <div class="flex items-center justify-between gap-4">
        <div>
            <div class="text-xl font-semibold">Menus</div>
            <div class="text-sm text-[#706f6c]">Kelola menu (parent-child) dan mapping permission</div>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 lg:grid-cols-4 gap-6">
        <div class="bg-white border rounded p-5">
            <div class="font-medium">Tambah Menu</div>

            <form method="POST" action="{{ route('admin.rbac.menus.store') }}" class="mt-4 space-y-3">
                @csrf

                <div>
                    <label class="block text-sm mb-1">Nama</label>
                    <input name="name" class="w-full border rounded px-3 py-2" required />
                </div>

                <div>
                    <label class="block text-sm mb-1">Slug</label>
                    <input name="slug" class="w-full border rounded px-3 py-2" placeholder="master.users" required />
                </div>

                <div>
                    <label class="block text-sm mb-1">Parent</label>
                    <select name="parent_id" class="w-full border rounded px-3 py-2 text-sm">
                        <option value="">(root)</option>
                        @foreach ($menus as $m)
                            <option value="{{ $m->id }}">{{ $m->slug }} — {{ $m->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm mb-1">Route</label>
                    <input name="route" class="w-full border rounded px-3 py-2" placeholder="/users" required />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm mb-1">Icon</label>
                        <input name="icon" class="w-full border rounded px-3 py-2" placeholder="users" />
                    </div>
                    <div>
                        <label class="block text-sm mb-1">Order</label>
                        <input name="order" type="number" class="w-full border rounded px-3 py-2" placeholder="10" />
                    </div>
                </div>

                <div>
                    <div class="text-sm mb-2">Permissions</div>
                    <input id="permSearchCreate" class="w-full border rounded px-3 py-2 text-sm" placeholder="Cari permission..." />

                    <div id="permListCreate" class="mt-2 max-h-44 overflow-auto border rounded p-2 space-y-1">
                        @foreach ($permissions as $p)
                            <label class="flex items-center gap-2 text-sm" data-search="{{ strtolower($p->slug.' '.$p->name) }}">
                                <input type="checkbox" name="permission_ids[]" value="{{ $p->id }}" />
                                <span class="font-mono">{{ $p->slug }}</span>
                                <span class="text-xs text-[#706f6c]">{{ $p->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <button class="border rounded px-3 py-2 bg-[#1b1b18] text-white w-full" type="submit">Simpan</button>
            </form>

            <script>
                (function () {
                    const input = document.getElementById('permSearchCreate');
                    const items = document.querySelectorAll('#permListCreate [data-search]');
                    input.addEventListener('input', function () {
                        const q = (input.value || '').toLowerCase().trim();
                        items.forEach((el) => {
                            const hay = el.getAttribute('data-search') || '';
                            el.style.display = hay.includes(q) ? '' : 'none';
                        });
                    });
                })();
            </script>
        </div>

        <div class="bg-white border rounded p-5 lg:col-span-2">
            <div class="flex items-center justify-between gap-3">
                <div class="font-medium">Daftar Menu</div>
                <input id="menuSearch" class="border rounded px-3 py-2 text-sm w-72" placeholder="Cari slug/nama/route..." />
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-left">
                    <tr class="border-b">
                        <th class="py-2 pr-3">Slug</th>
                        <th class="py-2 pr-3">Nama</th>
                        <th class="py-2 pr-3">Parent</th>
                        <th class="py-2 pr-3">Route</th>
                        <th class="py-2 pr-3">Order</th>
                        <th class="py-2 pr-3">Aksi</th>
                    </tr>
                    </thead>
                    <tbody id="menuRows">
                    @foreach ($menus as $menu)
                        <tr class="border-b" data-search="{{ strtolower($menu->slug.' '.$menu->name.' '.$menu->route) }}">
                            <td class="py-2 pr-3 font-mono">{{ $menu->slug }}</td>
                            <td class="py-2 pr-3">{{ $menu->name }}</td>
                            <td class="py-2 pr-3">
                                {{ $menu->parent_id ?? '-' }}
                            </td>
                            <td class="py-2 pr-3 font-mono">{{ $menu->route }}</td>
                            <td class="py-2 pr-3">{{ $menu->order ?? '-' }}</td>
                            <td class="py-2 pr-3">
                                <div class="flex items-center gap-2">
                                    <a class="underline underline-offset-4" href="{{ route('admin.rbac.menus.edit', $menu) }}">Edit</a>
                                    <form method="POST" action="{{ route('admin.rbac.menus.destroy', $menu) }}" onsubmit="return confirm('Hapus menu ini?')">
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
                    const input = document.getElementById('menuSearch');
                    const rows = document.querySelectorAll('#menuRows tr');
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

        <div class="bg-white border rounded p-5">
            <div class="font-medium">Susun Menu (Drag & Drop)</div>
            <div class="text-xs text-[#706f6c] mt-1">Drag untuk mengubah urutan dan parent/child, lalu simpan.</div>

            <div class="mt-4 flex flex-wrap items-center gap-2">
                <label class="flex items-center gap-2 text-sm">
                    <input type="radio" name="ddMode" value="sibling" checked>
                    <span>Urutkan (sibling)</span>
                </label>
                <label class="flex items-center gap-2 text-sm">
                    <input type="radio" name="ddMode" value="child">
                    <span>Jadikan child</span>
                </label>
                <button id="ddSave" type="button" class="border rounded px-3 py-2 bg-[#1b1b18] text-white text-sm">Simpan Susunan</button>
                <button id="ddReset" type="button" class="border rounded px-3 py-2 text-sm">Reset</button>
            </div>

            <div id="ddStatus" class="mt-3 text-sm text-[#706f6c]"></div>

            @php
                $byParent = $menus->groupBy('parent_id');

                $render = function ($parentId) use (&$render, $byParent): void {
                    $children = $byParent->get($parentId);
                    if ($children === null) {
                        $children = collect();
                    }

                    $children = $children->sortBy(function ($m) {
                        $order = $m->order ?? 0;
                        return ((int) $order * 1000000) + (int) $m->id;
                    });

                    echo '<ul class="dd-list">';

                    foreach ($children as $m) {
                        echo '<li class="dd-item" data-id="'.e((string) $m->id).'">';
                        echo '  <div class="dd-row" draggable="true">';
                        echo '    <span class="dd-handle">⋮⋮</span>';
                        echo '    <span class="dd-name">'.e((string) $m->name).'</span>';
                        echo '    <span class="dd-route">'.e((string) $m->route).'</span>';
                        echo '    <span class="dd-id">#'.e((string) $m->id).'</span>';
                        echo '  </div>';

                        $render((int) $m->id);

                        echo '</li>';
                    }

                    echo '</ul>';
                };
            @endphp

            <style>
                .dd-list{list-style:none;margin:0;padding:8px;border:1px solid #e5e7eb;border-radius:12px;background:#0f172a;max-height:560px;overflow:auto}
                .dd-item{margin:4px 0}
                .dd-row{display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:10px;background:rgba(255,255,255,.06);color:#e2e8f0;cursor:grab;user-select:none}
                .dd-row:hover{background:rgba(255,255,255,.10)}
                .dd-row.dragging{opacity:.55}
                .dd-row.over{outline:2px solid rgba(56,189,248,.65)}
                .dd-handle{font-size:12px;opacity:.85;flex:0 0 auto}
                .dd-name{font-size:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;min-width:0;flex:1 1 auto}
                .dd-route{font-size:11px;opacity:.8;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,"Liberation Mono","Courier New",monospace;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:140px}
                .dd-id{font-size:11px;opacity:.7;flex:0 0 auto}
                .dd-list .dd-list{margin-top:6px;margin-left:18px;background:rgba(255,255,255,.04)}
                .dd-drop-root{margin-top:10px;padding:10px;border:1px dashed #e5e7eb;border-radius:12px;text-align:center;color:#6b7280;background:#fff}
                .dd-drop-root.over{border-color:#38bdf8;color:#0f172a}
            </style>

            <div class="mt-4 dd-drop-root" id="ddRootDrop">Drop di sini untuk jadikan root</div>

            <div class="mt-3" id="ddTree">
                @php
                    $render(null);
                @endphp
            </div>

            <script>
                (function () {
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    const reorderUrl = "{{ route('admin.rbac.menus.reorder') }}";

                    const status = document.getElementById('ddStatus');
                    const saveBtn = document.getElementById('ddSave');
                    const resetBtn = document.getElementById('ddReset');
                    const rootDrop = document.getElementById('ddRootDrop');
                    const tree = document.getElementById('ddTree');

                    let draggingRow = null;

                    const mode = () => document.querySelector('input[name="ddMode"]:checked')?.value || 'sibling';

                    const findItem = (el) => el?.closest?.('.dd-item') || null;
                    const findRow = (el) => el?.closest?.('.dd-row') || null;

                    const ensureChildList = (item) => {
                        let child = item.querySelector(':scope > ul.dd-list');
                        if (!child) {
                            child = document.createElement('ul');
                            child.className = 'dd-list';
                            item.appendChild(child);
                        }
                        return child;
                    };

                    tree.addEventListener('dragstart', (e) => {
                        const row = findRow(e.target);
                        if (!row) return;
                        draggingRow = row;
                        row.classList.add('dragging');
                        e.dataTransfer.effectAllowed = 'move';
                        const item = findItem(row);
                        if (item) e.dataTransfer.setData('text/plain', item.getAttribute('data-id') || '');
                    });

                    tree.addEventListener('dragend', () => {
                        if (draggingRow) draggingRow.classList.remove('dragging');
                        draggingRow = null;
                        tree.querySelectorAll('.dd-row.over').forEach((x) => x.classList.remove('over'));
                        rootDrop.classList.remove('over');
                    });

                    tree.addEventListener('dragover', (e) => {
                        const row = findRow(e.target);
                        if (!row) return;
                        e.preventDefault();
                        row.classList.add('over');
                    });

                    tree.addEventListener('dragleave', (e) => {
                        const row = findRow(e.target);
                        if (!row) return;
                        row.classList.remove('over');
                    });

                    tree.addEventListener('drop', (e) => {
                        const row = findRow(e.target);
                        if (!row) return;
                        e.preventDefault();

                        const draggedItem = draggingRow ? findItem(draggingRow) : null;
                        const targetItem = findItem(row);

                        if (!draggedItem || !targetItem || draggedItem === targetItem) return;
                        if (targetItem.contains(draggedItem)) return;

                        row.classList.remove('over');

                        if (mode() === 'child') {
                            const childList = ensureChildList(targetItem);
                            childList.appendChild(draggedItem);
                            return;
                        }

                        const targetList = targetItem.parentElement;
                        if (!targetList) return;
                        targetList.insertBefore(draggedItem, targetItem);
                    });

                    rootDrop.addEventListener('dragover', (e) => {
                        e.preventDefault();
                        rootDrop.classList.add('over');
                    });

                    rootDrop.addEventListener('dragleave', () => {
                        rootDrop.classList.remove('over');
                    });

                    rootDrop.addEventListener('drop', (e) => {
                        e.preventDefault();
                        rootDrop.classList.remove('over');

                        const draggedItem = draggingRow ? findItem(draggingRow) : null;
                        const rootList = tree.querySelector(':scope > ul.dd-list');

                        if (!draggedItem || !rootList) return;
                        rootList.appendChild(draggedItem);
                    });

                    const buildPayload = () => {
                        const rootList = tree.querySelector(':scope > ul.dd-list');
                        const items = [];

                        const walk = (ul, parentId) => {
                            const children = ul.querySelectorAll(':scope > li.dd-item');
                            let order = 1;

                            children.forEach((li) => {
                                const id = parseInt(li.getAttribute('data-id') || '0', 10);
                                if (id > 0) {
                                    items.push({ id, parent_id: parentId, order });
                                }

                                const childUl = li.querySelector(':scope > ul.dd-list');
                                if (childUl) {
                                    walk(childUl, id);
                                }

                                order += 1;
                            });
                        };

                        if (rootList) walk(rootList, null);
                        return { items };
                    };

                    const setStatus = (msg) => {
                        status.textContent = msg;
                    };

                    saveBtn.addEventListener('click', async () => {
                        setStatus('Menyimpan...');

                        try {
                            const payload = buildPayload();
                            const res = await fetch(reorderUrl, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrf,
                                },
                                body: JSON.stringify(payload),
                            });

                            const data = await res.json().catch(() => ({}));

                            if (!res.ok) {
                                const message = data?.message || 'Gagal menyimpan.';
                                setStatus(message);
                                return;
                            }

                            setStatus('Berhasil disimpan. Refresh halaman untuk melihat order terbaru di tabel.');
                        } catch (err) {
                            setStatus('Gagal menyimpan.');
                        }
                    });

                    resetBtn.addEventListener('click', () => {
                        window.location.reload();
                    });
                })();
            </script>
        </div>
    </div>
@endsection