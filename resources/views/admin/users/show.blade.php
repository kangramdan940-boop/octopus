@extends('admin.layout')

@section('content')
    <div class="flex items-center justify-between gap-4">
        <div>
            <div class="text-xl font-semibold">User</div>
            <div class="text-sm text-[#706f6c]">{{ $user->name }} — {{ $user->email }}</div>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('admin.users.edit', $user) }}" class="border rounded px-4 py-2 bg-[#1b1b18] text-white text-sm">Edit</a>
            <a href="{{ route('admin.users.index') }}" class="text-sm underline underline-offset-4">Kembali</a>
        </div>
    </div>

    @php
        $tab = isset($tab) ? (string) $tab : 'detail';
        $isDetail = $tab === 'detail';
        $isSecurity = $tab === 'security';

        $tabBase = 'text-sm px-3 py-2 border rounded';
        $tabActive = $tabBase.' bg-[#1b1b18] text-white border-[#1b1b18]';
        $tabIdle = $tabBase;

        $membership = $user->branches
            ->map(fn ($b) => $b->company->name.' — '.$b->name)
            ->values()
            ->all();
    @endphp

    <div class="mt-6 flex items-center gap-2">
        <a href="{{ route('admin.users.show', [$user, 'tab' => 'detail']) }}" class="{{ $isDetail ? $tabActive : $tabIdle }}">Detail</a>
        <a href="{{ route('admin.users.show', [$user, 'tab' => 'security']) }}" class="{{ $isSecurity ? $tabActive : $tabIdle }}">Security</a>
    </div>

    @if ($isDetail)
        <div class="mt-6 grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white border rounded p-5">
                <div class="font-medium">Profil</div>

                <div class="mt-3 text-sm">
                    <div><span class="text-[#706f6c]">Nama:</span> {{ $user->name }}</div>
                    <div class="mt-1"><span class="text-[#706f6c]">Email:</span> {{ $user->email }}</div>
                    <div class="mt-1 font-mono text-xs text-[#706f6c]">ID: {{ $user->id }}</div>
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <a class="underline underline-offset-4 text-sm" href="{{ route('admin.rbac.user_roles.index', ['user_id' => $user->id]) }}">Atur Roles</a>
                    <a class="underline underline-offset-4 text-sm" href="{{ route('admin.menu_preview.index', ['user_id' => $user->id]) }}">Menu Preview</a>
                </div>
            </div>

            <div class="bg-white border rounded p-5">
                <div class="font-medium">Cabang (membership)</div>

                <div class="mt-3">
                    @if (count($membership) === 0)
                        <div class="text-sm text-[#706f6c]">-</div>
                    @else
                        <ul class="text-sm list-disc list-inside">
                            @foreach ($membership as $m)
                                <li>{{ $m }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div class="mt-6 font-medium">Role per Cabang</div>
                <div class="mt-3">
                    @if (count($roleParts) === 0)
                        <div class="text-sm text-[#706f6c]">Belum ada role assignment</div>
                    @else
                        <ul class="text-sm list-disc list-inside">
                            @foreach ($roleParts as $p)
                                <li>{{ $p }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    @endif

    @if ($isSecurity)
        <div class="mt-6 bg-white border rounded p-5 max-w-2xl">
            <div class="font-medium">Akun</div>

            <div class="mt-3 text-sm">
                <div>
                    <span class="text-[#706f6c]">Status:</span>
                    @if ((bool) $user->is_active)
                        <span class="font-medium">Aktif</span>
                    @else
                        <span class="font-medium">Nonaktif</span>
                        @if ($user->disabled_at)
                            <span class="text-[#706f6c]">({{ $user->disabled_at }})</span>
                        @endif
                    @endif
                </div>
                <div class="mt-1">
                    <span class="text-[#706f6c]">2FA:</span>
                    @if ($user->twoFactorEnabled())
                        <span class="font-medium">Enabled</span>
                    @else
                        <span class="font-medium">Disabled</span>
                    @endif
                </div>
            </div>

            <div class="mt-6 flex flex-wrap items-center gap-3">
                @if ((bool) $user->is_active)
                    <form method="POST" action="{{ route('admin.users.security.disable', $user) }}" onsubmit="return confirm('Nonaktifkan user ini dan force logout?')">
                        @csrf
                        <button type="submit" class="border rounded px-4 py-2">Disable User</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('admin.users.security.enable', $user) }}" onsubmit="return confirm('Aktifkan kembali user ini?')">
                        @csrf
                        <button type="submit" class="border rounded px-4 py-2 bg-[#1b1b18] text-white">Enable User</button>
                    </form>
                @endif
            </div>

            <div class="mt-4 text-xs text-[#706f6c]">Perubahan status user akan memaksa logout session/token yang aktif.</div>
        </div>
    @endif
@endsection