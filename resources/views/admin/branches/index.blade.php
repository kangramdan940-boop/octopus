@extends('admin.layout')

@section('content')
    <div class="flex items-center justify-between gap-4">
        <div>
            <div class="text-xl font-semibold">Branches</div>
            <div class="text-sm text-[#706f6c]">CRUD cabang berdasarkan company</div>
        </div>

        <a href="{{ route('admin.branches.create') }}" class="border rounded px-4 py-2 bg-[#1b1b18] text-white text-sm">
            Create Branch
        </a>
    </div>

    <div class="mt-6 bg-white border rounded p-5">
        <form method="GET" action="{{ route('admin.branches.index') }}" class="flex items-center justify-between gap-3">
            <input name="q" value="{{ $q }}" class="border rounded px-3 py-2 text-sm w-full lg:w-96" placeholder="Cari branch / company / ID..." />
            <button class="border rounded px-4 py-2 bg-[#1b1b18] text-white" type="submit">Cari</button>
        </form>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-left">
                <tr class="border-b">
                    <th class="py-2 pr-3">ID</th>
                    <th class="py-2 pr-3">Company</th>
                    <th class="py-2 pr-3">Branch</th>
                    <th class="py-2 pr-3">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($branches as $b)
                    <tr class="border-b">
                        <td class="py-2 pr-3 font-mono">{{ $b->id }}</td>
                        <td class="py-2 pr-3">{{ $b->company->name }}</td>
                        <td class="py-2 pr-3">{{ $b->name }}</td>
                        <td class="py-2 pr-3">
                            <div class="flex items-center gap-3">
                                <a class="underline underline-offset-4" href="{{ route('admin.branches.edit', $b) }}">Edit</a>
                                <form method="POST" action="{{ route('admin.branches.destroy', $b) }}" onsubmit="return confirm('Hapus branch ini?')">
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
    </div>
@endsection