@extends('layouts.app')
@section('title', 'Stok Barang')
@section('heading', 'Stok Barang')

@section('content')
@php $canManage = auth()->user()->isGudang(); @endphp
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <x-back-button :href="route('dashboard')" label="Dashboard" />
    @if ($canManage)
        <div class="flex gap-2">
            <a href="{{ route('inventory.receipts') }}" class="btn-secondary btn-sm">Penerimaan Barang</a>
            <a href="{{ route('inventory.create') }}" class="btn-primary btn-sm">+ Barang Baru</a>
        </div>
    @endif
</div>

<form method="GET" class="card mb-4 grid gap-3 p-4 sm:grid-cols-5">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama / kode…" class="input sm:col-span-2">
    <select name="category" class="input">
        <option value="">Semua kategori</option>
        @foreach ($categories as $c)<option value="{{ $c }}" @selected(request('category') === $c)>{{ $c }}</option>@endforeach
    </select>
    <select name="status" class="input">
        <option value="">Semua status</option>
        <option value="ok" @selected(request('status') === 'ok')>Aman</option>
        <option value="low" @selected(request('status') === 'low')>Menipis</option>
        <option value="empty" @selected(request('status') === 'empty')>Habis</option>
    </select>
    <div class="flex gap-2"><button class="btn-primary flex-1">Filter</button><a href="{{ route('inventory.index') }}" class="btn-secondary">Reset</a></div>
</form>

<div class="card overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50"><tr>
            <th class="th">Barang</th><th class="th">Kategori</th><th class="th">Stok</th><th class="th">Tersedia*</th><th class="th">Min</th><th class="th text-right">Nilai stok</th><th class="th">Status</th><th class="th"></th>
        </tr></thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($items as $i)
                <tr class="hover:bg-slate-50">
                    <td class="td"><a href="{{ route('inventory.show', $i) }}" class="font-medium text-slate-800 hover:text-emerald-700">{{ $i->name }}</a><div class="text-xs text-slate-500">{{ $i->code }}</div></td>
                    <td class="td">{{ $i->category }}</td>
                    <td class="td font-semibold">{{ number_format($i->stock) }} <span class="font-normal text-slate-500">{{ $i->uom }}</span></td>
                    <td class="td">{{ number_format((int) $i->available_stock) }}</td>
                    <td class="td">{{ number_format($i->min_stock) }}</td>
                    <td class="td text-right">{{ \App\Support\Money::rp($i->stock_value) }}</td>
                    <td class="td"><span class="badge {{ $i->statusClasses() }}">{{ $i->statusLabel() }}</span></td>
                    <td class="td whitespace-nowrap text-right">
                        <a href="{{ route('inventory.show', $i) }}" class="btn-secondary btn-sm">Detail</a>
                        <a href="{{ route('inventory.card', $i) }}" class="btn-secondary btn-sm">Kartu</a>
                        @if ($canManage)<a href="{{ route('inventory.edit', $i) }}" class="btn-secondary btn-sm">Edit</a>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-4 py-10 text-center text-sm text-slate-500">Barang tidak ditemukan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<p class="mt-2 text-xs text-slate-500">*Tersedia = stok dari batch yang belum kedaluwarsa (yang dapat dikeluarkan).</p>
<div class="mt-2">{{ $items->links() }}</div>
@endsection
