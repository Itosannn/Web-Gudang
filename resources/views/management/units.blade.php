@extends('layouts.app')
@section('title', 'Unit / Poli')
@section('heading', 'Manajemen Unit / Poli')

@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <x-back-button :href="route('dashboard')" label="Dashboard" />
    <a href="{{ route('management.units.create') }}" class="btn-primary btn-sm">+ Unit Baru</a>
</div>

<div class="card overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50"><tr><th class="th">Nama unit</th><th class="th">Kode</th><th class="th">Pengguna</th><th class="th">Tiket</th><th class="th"></th></tr></thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($units as $u)
                <tr class="hover:bg-slate-50">
                    <td class="td font-medium">{{ $u->name }}</td>
                    <td class="td">{{ $u->code ?? '—' }}</td>
                    <td class="td">{{ $u->users_count }}</td>
                    <td class="td">{{ $u->tickets_count }}</td>
                    <td class="td whitespace-nowrap text-right">
                        <a href="{{ route('management.units.edit', $u) }}" class="btn-secondary btn-sm">Edit</a>
                        <form method="POST" action="{{ route('management.units.destroy', $u) }}" class="inline" onsubmit="return confirm('Hapus unit ini?')">
                            @csrf @method('DELETE') <button class="btn-secondary btn-sm text-red-600">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500">Belum ada unit.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
