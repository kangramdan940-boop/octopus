@extends('admin.layout')

@section('content')
    <div class="flex items-center justify-between gap-4">
        <div>
            <div class="text-xl font-semibold">User Roles (per Cabang)</div>
            <div class="text-sm text-[#706f6c]">Assign role ke user berdasarkan branch + expires_at (opsional)</div>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white border rounded p-5">
            <div class="font-medium">Tambah Assignment</div>

            <form method="POST" action="{{ route('admin.rbac.user_roles.store') }}" class="mt-4 space-y-3">
                @csrf

                <div>
                    <label class="block text-sm mb-1">User</label>
                    <input id="userSearch" class="w-full border rounded px-3 py-2 text-sm" placeholder="Cari user..." />
                    <select id="userSelect" name="user_id" class="w-full border rounded px-3 py-2 text-sm mt-2" required>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}" data-search="{{ strtolower($u->name.' '.$u->email) }}" @selected(isset($filterUserId) && (int) $filterUserId === (int) $u->id)>
                                {{ $u->name }} — {{ $u->email }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm mb-1">Branch</label>
                    <select name="branch_id" class="w-full border rounded px-3 py-2 text-sm" required>
                        @foreach ($branches as $b)
                            <option value="{{ $b->id }}">
                                {{ $b->company->name }} — {{ $b->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm mb-1">Role</label>
                    <select name="role_id" class="w-full border rounded px-3 py-2 text-sm" required>
                        @foreach ($roles as $r)
                            <option value="{{ $r->id }}">{{ $r->slug }} — {{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm mb-1">Expires At (opsional)</label>
                    <input name="expires_at" type="datetime-local" class="w-full border rounded px-3 py-2 text-sm" />
                </div>

                <button class="border rounded px-3 py-2 bg-[#1b1b18] text-white w-full" type="submit">Simpan</button>
            </form>

            <script>
                (function () {
                    const input = document.getElementById('userSearch');
                    const select = document.getElementById('userSelect');
                    const options = Array.from(select.options);

                    input.addEventListener('input', function () {
                        const q = (input.value || '').toLowerCase().trim();
                        options.forEach((opt) => {
                            const hay = opt.getAttribute('data-search') || '';
                            opt.hidden = q.length > 0 && !hay.includes(q);
                        });

                        const firstVisible = options.find((opt) => !opt.hidden);
                        if (firstVisible) {
                            select.value = firstVisible.value;
                        }
                    });
                })();
            </script>
        </div>

        <div class="bg-white border rounded p-5 lg:col-span-2">
            <div class="flex items-center justify-between gap-3">
                <div class="font-medium">Daftar Assignment</div>
                <input id="urSearch" class="border rounded px-3 py-2 text-sm w-72" placeholder="Cari user/branch/role..." />
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-left">
                    <tr class="border-b">
                        <th class="py-2 pr-3">User</th>
                        <th class="py-2 pr-3">Branch</th>
                        <th class="py-2 pr-3">Role</th>
                        <th class="py-2 pr-3">Expires</th>
                        <th class="py-2 pr-3">Aksi</th>
                    </tr>
                    </thead>
                    <tbody id="urRows">
                    @foreach ($assignments as $a)
                        @php($hay = strtolower($a->user_name.' '.$a->user_email.' '.$a->company_name.' '.$a->branch_name.' '.$a->role_slug))
                        <tr class="border-b" data-search="{{ $hay }}">
                            <td class="py-2 pr-3">
                                <div>{{ $a->user_name }}</div>
                                <div class="text-xs text-[#706f6c]">{{ $a->user_email }}</div>
                            </td>
                            <td class="py-2 pr-3">
                                <div>{{ $a->company_name }}</div>
                                <div class="text-xs text-[#706f6c]">{{ $a->branch_name }}</div>
                            </td>
                            <td class="py-2 pr-3">
                                <div class="font-mono">{{ $a->role_slug }}</div>
                                <div class="text-xs text-[#706f6c]">{{ $a->role_name }}</div>
                            </td>
                            <td class="py-2 pr-3 font-mono">{{ $a->expires_at ?? '-' }}</td>
                            <td class="py-2 pr-3">
                                <form method="POST" action="{{ route('admin.rbac.user_roles.destroy') }}" onsubmit="return confirm('Hapus assignment ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="user_id" value="{{ $a->user_id }}" />
                                    <input type="hidden" name="role_id" value="{{ $a->role_id }}" />
                                    <input type="hidden" name="branch_id" value="{{ $a->branch_id }}" />
                                    <button class="underline underline-offset-4" type="submit">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <script>
                (function () {
                    const input = document.getElementById('urSearch');
                    const rows = document.querySelectorAll('#urRows tr');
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