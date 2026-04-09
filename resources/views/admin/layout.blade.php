<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ config('app.name') }} - Admin RBAC</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="bg-[#FDFDFC] text-[#1b1b18] min-h-screen relative">
    <div class="fixed inset-0 z-[-1] opacity-10">
        <div class="absolute inset-0 bg-cover bg-center bg-no-repeat" style="background-image: url('/oktopus.png');"></div>
    </div>
    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <div class="w-64 bg-white border-r border-gray-200 shadow-sm">
            <div class="p-4 border-b border-gray-200">
                <div class="flex items-center gap-3">
                    <a href="/admin/rbac/roles" class="font-semibold text-lg">Admin RBAC</a>
                    <div class="text-xs text-[#706f6c]">Laravel</div>
                </div>
            </div>

            <nav class="p-4 space-y-1">
                @php
                    $navBase = 'flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors';
                    $navActive = $navBase.' bg-blue-50 text-blue-700 border-l-4 border-blue-500';
                    $navIdle = $navBase.' text-gray-700 hover:bg-gray-50 hover:text-gray-900';
                @endphp

                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? $navActive : $navIdle }}">
                    📊 Dashboard
                </a>

                <div class="pt-4 pb-2 text-xs font-semibold text-gray-500 uppercase tracking-wider">RBAC Management</div>
                
                <a href="{{ route('admin.rbac.roles.index') }}" class="{{ request()->routeIs('admin.rbac.roles.*') ? $navActive : $navIdle }}">
                    👑 Roles
                </a>
                <a href="{{ route('admin.rbac.permissions.index') }}" class="{{ request()->routeIs('admin.rbac.permissions.*') ? $navActive : $navIdle }}">
                    🔑 Permissions
                </a>
                <a href="{{ route('admin.rbac.menus.index') }}" class="{{ request()->routeIs('admin.rbac.menus.*') ? $navActive : $navIdle }}">
                    📋 Menus
                </a>
                <a href="{{ route('admin.rbac.user_roles.index') }}" class="{{ request()->routeIs('admin.rbac.user_roles.*') ? $navActive : $navIdle }}">
                    👥 User Roles
                </a>

                <div class="pt-4 pb-2 text-xs font-semibold text-gray-500 uppercase tracking-wider">User Management</div>
                
                @if (Route::has('admin.users.index'))
                    <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? $navActive : $navIdle }}">
                        👤 Users
                    </a>
                @endif

                <div class="pt-4 pb-2 text-xs font-semibold text-gray-500 uppercase tracking-wider">Company Management</div>
                
                @if (Route::has('admin.companies.index'))
                    <a href="{{ route('admin.companies.index') }}" class="{{ request()->routeIs('admin.companies.*') ? $navActive : $navIdle }}">
                        🏢 Companies
                    </a>
                @endif

                @if (Route::has('admin.branches.index'))
                    <a href="{{ route('admin.branches.index') }}" class="{{ request()->routeIs('admin.branches.*') ? $navActive : $navIdle }}">
                        🏬 Branches
                    </a>
                @endif

                <div class="pt-4 pb-2 text-xs font-semibold text-gray-500 uppercase tracking-wider">Tools</div>
                
                @if (Route::has('admin.menu_preview.index'))
                    <a href="{{ route('admin.menu_preview.index') }}" class="{{ request()->routeIs('admin.menu_preview.*') ? $navActive : $navIdle }}">
                        👀 Menu Preview
                    </a>
                @endif

                @if (Route::has('admin.security.2fa'))
                    <a href="{{ route('admin.security.2fa') }}" class="{{ request()->routeIs('admin.security.2fa*') ? $navActive : $navIdle }}">
                        🔒 2FA
                    </a>
                @endif

                @if (Route::has('admin.dashboard.json'))
                    <a href="{{ route('admin.dashboard.json') }}" class="{{ request()->routeIs('admin.dashboard.json') ? $navActive : $navIdle }}">
                        📄 Dashboard JSON
                    </a>
                @endif

                @if (Route::has('admin.routes.index'))
                    <a href="{{ route('admin.routes.index') }}" class="{{ request()->routeIs('admin.routes.*') ? $navActive : $navIdle }}">
                        🌐 API Routes
                    </a>
                @endif

                <div class="pt-8">
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-red-600 hover:bg-red-50 hover:text-red-700 transition-colors">
                            🚪 Logout
                        </button>
                    </form>
                </div>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="flex-1 p-6">

        @if (session('status'))
            <div class="mt-4 px-4 py-3 border rounded bg-white">
                <div class="text-sm">{{ session('status') }}</div>
            </div>
        @endif

        @if ($errors->any())
            <div class="mt-4 px-4 py-3 border rounded bg-white">
                <div class="text-sm font-medium">Validasi gagal</div>
                <ul class="mt-2 text-sm list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

            @if (session('status'))
                <div class="mb-4 px-4 py-3 border rounded bg-white shadow-sm">
                    <div class="text-sm">{{ session('status') }}</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 px-4 py-3 border rounded bg-white shadow-sm">
                    <div class="text-sm font-medium">Validasi gagal</div>
                    <ul class="mt-2 text-sm list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-[rgba(218, 6, 6, 0.97)] rounded-lg shadow-sm border p-6">
                @yield('content')
            </div>

            @if (config('app.debug'))
                <div class="mt-8 text-xs text-[#706f6c]">
                    View: {{ str_replace(base_path().DIRECTORY_SEPARATOR, '', __FILE__) }}
                </div>
            @endif
        </div>
    </div>
</body>
</html>