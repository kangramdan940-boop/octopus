@extends('admin.layout')

@section('content')
    <div class="flex items-center justify-between gap-4">
        <div>
            <div class="text-xl font-semibold">Role Permissions</div>
            <div class="text-sm text-[#706f6c]">Role: <span class="font-mono">{{ $role->slug }}</span></div>
        </div>
        <a href="{{ route('admin.rbac.roles.index') }}" class="text-sm underline underline-offset-4">Kembali</a>
    </div>

    <div class="mt-6 bg-white border rounded p-5">
        <form method="POST" action="{{ route('admin.rbac.role_permissions.update', $role) }}">
            @csrf
            @method('PUT')

            <div class="font-medium">Hak Akses (Matriks)</div>
            <div class="text-xs text-[#706f6c] mt-1">Centang permission per menu. Scope default saat dicentang: branch.</div>

            <div class="mt-4 flex items-center justify-between gap-3">
                <input id="menuFilter" class="border rounded px-3 py-2 text-sm w-full lg:w-96" placeholder="Cari menu..." />
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-left">
                    <tr class="border-b">
                        <th class="py-2 pr-3">Menu</th>
                        <th class="py-2 pr-3 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <span>View</span>
                                <input type="checkbox" class="js-col" data-action="view" />
                            </div>
                        </th>
                        <th class="py-2 pr-3 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <span>Create</span>
                                <input type="checkbox" class="js-col" data-action="create" />
                            </div>
                        </th>
                        <th class="py-2 pr-3 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <span>Update</span>
                                <input type="checkbox" class="js-col" data-action="update" />
                            </div>
                        </th>
                        <th class="py-2 pr-3 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <span>Delete</span>
                                <input type="checkbox" class="js-col" data-action="delete" />
                            </div>
                        </th>
                        <th class="py-2 pr-3">Row</th>
                    </tr>
                    </thead>
                    <tbody id="menuMatrixBody">
                    @foreach ($menuRows as $row)
                        @php($hay = strtolower($row['name'].' '.$row['slug'].' '.$row['route']))
                        <tr class="border-b" data-search="{{ $hay }}">
                            <td class="py-2 pr-3">
                                <div class="text-sm" style="padding-left: {{ (int) $row['depth'] * 14 }}px">
                                    {{ $row['name'] }}
                                    <span class="text-xs text-[#706f6c] font-mono">{{ $row['route'] }}</span>
                                </div>
                            </td>

                            @foreach (['view','create','update','delete'] as $action)
                                @php($pid = $row['actions'][$action] ?? null)
                                <td class="py-2 pr-3 text-center">
                                    @if (is_int($pid))
                                        @php($current = $scopesByPermissionId[$pid] ?? '')
                                        <div class="flex items-center justify-center gap-2">
                                            <input
                                                type="checkbox"
                                                class="js-perm"
                                                data-action="{{ $action }}"
                                                data-menu-id="{{ $row['id'] }}"
                                                data-permission-id="{{ $pid }}"
                                                @checked($current !== '')
                                            />

                                            <select
                                                name="scopes[{{ $pid }}]"
                                                class="border rounded px-2 py-1 text-xs js-scope"
                                                data-permission-id="{{ $pid }}"
                                                @disabled($current === '')
                                            >
                                                <option value="" @selected($current === '')>none</option>
                                                <option value="own" @selected($current === 'own')>own</option>
                                                <option value="branch" @selected($current === 'branch')>branch</option>
                                                <option value="all" @selected($current === 'all')>all</option>
                                            </select>
                                        </div>
                                    @else
                                        <span class="text-xs text-[#706f6c]">-</span>
                                    @endif
                                </td>
                            @endforeach

                            <td class="py-2 pr-3">
                                <button type="button" class="text-xs border rounded px-2 py-1 js-row" data-menu-id="{{ $row['id'] }}">Check All</button>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <details class="mt-6">
                <summary class="cursor-pointer text-sm underline underline-offset-4">Mode Lanjutan (Semua Permission)</summary>

                <div class="mt-4 flex items-center justify-between gap-3">
                    <div class="font-medium">Atur scope per permission</div>
                    <input id="rpSearch" class="border rounded px-3 py-2 text-sm w-72" placeholder="Cari permission..." />
                </div>

                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="text-left">
                        <tr class="border-b">
                            <th class="py-2 pr-3">Permission</th>
                            <th class="py-2 pr-3">Scope</th>
                        </tr>
                        </thead>
                        <tbody id="rpRows">
                        @foreach ($permissions as $permission)
                            @php($current = $scopesByPermissionId[$permission->id] ?? '')
                            <tr class="border-b" data-search="{{ strtolower($permission->slug.' '.$permission->name) }}">
                                <td class="py-2 pr-3">
                                    <div class="font-mono">{{ $permission->slug }}</div>
                                    <div class="text-xs text-[#706f6c]">{{ $permission->name }}</div>
                                </td>
                                <td class="py-2 pr-3">
                                    <select name="scopes[{{ $permission->id }}]" class="border rounded px-3 py-2 text-sm">
                                        <option value="" @selected($current === '')>Tidak ada</option>
                                        <option value="own" @selected($current === 'own')>own</option>
                                        <option value="branch" @selected($current === 'branch')>branch</option>
                                        <option value="all" @selected($current === 'all')>all</option>
                                    </select>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </details>

            <div class="mt-6">
                <button type="submit" class="border rounded px-4 py-2 bg-[#1b1b18] text-white">Simpan</button>
            </div>
        </form>

        <script>
            (function () {
                const setPerm = (cb, checked) => {
                    cb.checked = checked;
                    const pid = cb.getAttribute('data-permission-id');
                    const sel = document.querySelector('.js-scope[data-permission-id="' + pid + '"]');
                    if (!sel) return;
                    sel.disabled = !checked;
                    if (checked && !sel.value) sel.value = 'branch';
                    if (!checked) sel.value = '';
                };

                document.querySelectorAll('.js-perm').forEach((cb) => {
                    cb.addEventListener('change', () => setPerm(cb, cb.checked));
                });

                document.querySelectorAll('.js-col').forEach((cb) => {
                    cb.addEventListener('change', () => {
                        const action = cb.getAttribute('data-action');
                        document.querySelectorAll('.js-perm[data-action="' + action + '"]').forEach((x) => {
                            if (x.offsetParent !== null) setPerm(x, cb.checked);
                        });
                    });
                });

                document.querySelectorAll('.js-row').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const menuId = btn.getAttribute('data-menu-id');
                        ['view','create','update','delete'].forEach((action) => {
                            document.querySelectorAll('.js-perm[data-menu-id="' + menuId + '"][data-action="' + action + '"]').forEach((x) => setPerm(x, true));
                        });
                    });
                });

                const menuFilter = document.getElementById('menuFilter');
                if (menuFilter) {
                    menuFilter.addEventListener('input', () => {
                        const q = (menuFilter.value || '').toLowerCase().trim();
                        document.querySelectorAll('#menuMatrixBody tr').forEach((tr) => {
                            const hay = tr.getAttribute('data-search') || '';
                            tr.style.display = hay.includes(q) ? '' : 'none';
                        });
                    });
                }

                const rpSearch = document.getElementById('rpSearch');
                if (rpSearch) {
                    const rows = document.querySelectorAll('#rpRows tr');
                    rpSearch.addEventListener('input', function () {
                        const q = (rpSearch.value || '').toLowerCase().trim();
                        rows.forEach((tr) => {
                            const hay = tr.getAttribute('data-search') || '';
                            tr.style.display = hay.includes(q) ? '' : 'none';
                        });
                    });
                }
            })();
        </script>
    </div>
@endsection