@extends('layouts.app')
@section('title', 'Pengguna')
@section('heading', 'Manajemen Pengguna')

@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <x-back-button :href="route('dashboard')" label="Dashboard" />
    <a href="{{ route('management.users.create') }}" class="btn-primary btn-sm">+ Pengguna Baru</a>
</div>

<form method="GET" class="card mb-4 grid gap-3 p-4 sm:grid-cols-4">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama / email…" class="input sm:col-span-2">
    <select name="role" class="input"><option value="">Semua role</option>
        @foreach (\App\Models\User::ROLES as $k => $v)<option value="{{ $k }}" @selected(request('role') === $k)>{{ $v }}</option>@endforeach
    </select>
    <div class="flex gap-2"><button class="btn-primary flex-1">Filter</button><a href="{{ route('management.users') }}" class="btn-secondary">Reset</a></div>
</form>

<div class="card overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50"><tr><th class="th">Nama</th><th class="th">Email</th><th class="th">Role</th><th class="th">Unit</th><th class="th">Status</th><th class="th"></th></tr></thead>
        <tbody class="divide-y divide-slate-100">
            @foreach ($users as $u)
                <tr class="hover:bg-slate-50">
                    <td class="td font-medium">{{ $u->name }}</td>
                    <td class="td">{{ $u->email }}</td>
                    <td class="td">{{ $u->roleLabel() }}</td>
                    <td class="td">{{ $u->unit?->name ?? '—' }}</td>
                    <td class="td">@if ($u->is_active)<span class="badge bg-emerald-100 text-emerald-700 ring-emerald-200">Aktif</span>@else<span class="badge bg-slate-100 text-slate-600 ring-slate-200">Nonaktif</span>@endif</td>
                    <td class="td whitespace-nowrap text-right">
                        <a href="{{ route('management.users.edit', $u) }}" class="btn-secondary btn-sm">Edit</a>
                        @if ($u->id !== auth()->id())
                            <form method="POST" action="{{ route('management.users.toggle', $u) }}" class="inline" onsubmit="return confirm('{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun ini?')">
                                @csrf <button class="btn-secondary btn-sm {{ $u->is_active ? 'text-red-600' : 'text-emerald-700' }}">{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $users->links() }}</div>
@endsection
