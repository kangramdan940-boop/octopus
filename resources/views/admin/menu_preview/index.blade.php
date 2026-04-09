@extends('admin.layout')

@section('content')
    <div class="flex items-center justify-between gap-4">
        <div>
            <div class="text-xl font-semibold">Menu Preview</div>
            <div class="text-sm text-[#706f6c]">Preview sidebar berdasarkan menu yang dimiliki user + branch</div>
        </div>
    </div>

    <div class="mt-6 bg-white/40 border rounded p-5 backdrop-blur-sm">
        <form method="GET" action="{{ route('admin.menu_preview.index') }}" class="flex flex-col lg:flex-row lg:items-end gap-3">
            <div class="w-full lg:w-96">
                <label class="block text-sm mb-1">Preview Untuk User</label>
                <select name="user_id" class="w-full border rounded px-3 py-2 text-sm" onchange="this.form.submit()">
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected((int) $previewUser->id === (int) $u->id)>
                            {{ $u->name }} — {{ $u->email }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="w-full lg:w-96">
                <label class="block text-sm mb-1">Pilih Branch</label>
                <select name="branch_id" class="w-full border rounded px-3 py-2 text-sm">
                    <option value="">(pilih branch)</option>
                    @foreach ($branches as $b)
                        <option value="{{ $b->id }}" @selected((int) $branchId === (int) $b->id)>
                            {{ $b->company->name }} — {{ $b->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <button class="border rounded px-4 py-2 bg-[#1b1b18] text-white" type="submit">Tampilkan</button>
        </form>
    </div>

    <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white/40 border rounded p-5 lg:col-span-2 backdrop-blur-sm">
            <div class="font-medium">Preview Sidebar</div>
            <div class="text-xs text-[#706f6c] mt-1">Struktur parent → child, sesuai menu yang lolos permission</div>

            @if (!is_int($branchId))
                <div class="mt-4 text-sm text-[#706f6c]">Pilih branch dulu untuk menampilkan preview.</div>
            @elseif (count($menuTree) === 0)
                <div class="mt-4 text-sm text-[#706f6c]">Tidak ada menu yang bisa diakses untuk branch ini.</div>
            @else
                @php
                    $selectedBranch = $branches->firstWhere('id', $branchId);
                    $selectedBranchLabel = $selectedBranch ? ($selectedBranch->company->name.' — '.$selectedBranch->name) : null;
                    $previewUserLabel = $previewUser->name.' — '.$previewUser->email;

                    $accessByMenuId = is_array($accessByMenuId ?? null) ? $accessByMenuId : [];
                    $accessCounts = is_array($accessCounts ?? null) ? $accessCounts : ['view' => 0, 'create' => 0, 'update' => 0, 'delete' => 0];

                    $render = function (array $nodes, int $depth) use (&$render, $accessByMenuId): void {
                        foreach ($nodes as $node) {
                            $id = $node['id'] ?? null;
                            $name = isset($node['name']) ? (string) $node['name'] : '';
                            $route = isset($node['route']) ? (string) $node['route'] : '';
                            $children = isset($node['children']) && is_array($node['children']) ? $node['children'] : [];

                            $pad = 12 + ($depth * 16);

                            $flags = is_int($id) && isset($accessByMenuId[$id]) ? $accessByMenuId[$id] : ['view' => false, 'create' => false, 'update' => false, 'delete' => false];

                            echo '<div class="sb-entry" style="padding-left: '.$pad.'px">';
                            echo '  <a class="sb-item" href="#" onclick="return false;">';
                            echo '    <span class="sb-dot"></span>';
                            echo '    <span class="sb-text">';
                            echo '      <span class="sb-label">'.e($name).'</span>';
                            echo '      <span class="sb-meta">'.e($route).'</span>';
                            echo '    </span>';
                            echo '    <span class="sb-badges">';
                            echo '      <span class="sb-badge '.($flags['view'] ? 'on' : '').'">V</span>';
                            echo '      <span class="sb-badge '.($flags['create'] ? 'on' : '').'">C</span>';
                            echo '      <span class="sb-badge '.($flags['update'] ? 'on' : '').'">U</span>';
                            echo '      <span class="sb-badge '.($flags['delete'] ? 'on' : '').'">D</span>';
                            echo '    </span>';
                            echo '  </a>';
                            echo '</div>';

                            if (count($children) > 0) {
                                $render($children, $depth + 1);
                            }
                        }
                    };
                @endphp

                <style>
                    .sb-frame{display:flex;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;background:#fff}
                    .sb-sidebar{width:288px;background:#0f172a;color:#e2e8f0}
                    .sb-header{padding:14px 14px;border-bottom:1px solid rgba(255,255,255,.08)}
                    .sb-title{font-weight:600;letter-spacing:.2px}
                    .sb-subtitle{margin-top:4px;font-size:12px;color:rgba(226,232,240,.72);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
                    .sb-nav{padding:10px 8px;max-height:560px;overflow:auto}
                    .sb-entry{margin:2px 0}
                    .sb-item{display:flex;gap:10px;align-items:flex-start;padding:8px 10px;border-radius:10px;color:inherit;text-decoration:none}
                    .sb-item:hover{background:rgba(255,255,255,.08)}
                    .sb-dot{width:6px;height:6px;border-radius:999px;background:rgba(226,232,240,.7);margin-top:7px;flex:0 0 auto}
                    .sb-text{min-width:0;display:flex;flex-direction:column;gap:2px}
                    .sb-label{font-size:14px;line-height:18px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
                    .sb-meta{font-size:11px;line-height:14px;color:rgba(226,232,240,.7);font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,"Liberation Mono","Courier New",monospace;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
                    .sb-badges{display:flex;gap:6px;align-items:center;flex:0 0 auto}
                    .sb-badge{width:20px;height:18px;display:inline-flex;align-items:center;justify-content:center;border-radius:6px;font-size:11px;line-height:11px;border:1px solid rgba(226,232,240,.25);color:rgba(226,232,240,.65);background:rgba(15,23,42,.45)}
                    .sb-badge.on{border-color:rgba(56,189,248,.45);color:#e0f2fe;background:rgba(56,189,248,.12)}
                    .sb-content{flex:1;background:#f8fafc}
                    .sb-topbar{padding:12px 16px;border-bottom:1px solid #e5e7eb;background:#fff;display:flex;align-items:center;justify-content:space-between;gap:12px}
                    .sb-pill{font-size:12px;border:1px solid #e5e7eb;border-radius:999px;padding:6px 10px;background:#fff;color:#111827;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:520px}
                    .sb-body{padding:16px}
                    .sb-card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:14px}
                    .sb-card-title{font-weight:600}
                    .sb-card-sub{margin-top:4px;font-size:12px;color:#6b7280}
                </style>

                <div class="mt-4 sb-frame">
                    <aside class="sb-sidebar">
                        <div class="sb-header">
                            <div class="sb-title">Aplikasi</div>
                            <div class="sb-subtitle">{{ $previewUserLabel }}</div>
                            <div class="sb-subtitle">{{ $selectedBranchLabel ?? 'Branch belum dipilih' }}</div>
                        </div>
                        <nav class="sb-nav">
                            @php($render($menuTree, 0))
                        </nav>
                    </aside>

                    <section class="sb-content">
                        <div class="sb-topbar">
                            <div class="sb-pill">Preview halaman konten</div>
                            <div class="sb-pill">Menu: {{ count($menuTree) }} root</div>
                        </div>

                        <div class="sb-body">
                            <div class="sb-card">
                                <div class="sb-card-title">Cara baca</div>
                                <div class="sb-card-sub">
                                    Menu di kiri mengikuti urutan dan hierarki parent → child. Badge akses: V (View), C (Create), U (Update), D (Delete).
                                </div>

                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    <span class="sb-pill">View: {{ (int) ($accessCounts['view'] ?? 0) }}</span>
                                    <span class="sb-pill">Create: {{ (int) ($accessCounts['create'] ?? 0) }}</span>
                                    <span class="sb-pill">Update: {{ (int) ($accessCounts['update'] ?? 0) }}</span>
                                    <span class="sb-pill">Delete: {{ (int) ($accessCounts['delete'] ?? 0) }}</span>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            @endif
        </div>

        <div class="bg-white/40 border rounded p-5 backdrop-blur-sm">
            <div class="font-medium">Data (JSON)</div>
            <div class="text-xs text-[#706f6c] mt-1">Mudah untuk debug posisi parent/child</div>

            <pre class="mt-4 text-xs overflow-auto border rounded p-3 bg-[#FDFDFC] max-h-[650px]">{{ json_encode($menuTree, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
        </div>
    </div>
@endsection