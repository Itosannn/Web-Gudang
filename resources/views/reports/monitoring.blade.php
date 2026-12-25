@extends('layouts.app')
@section('title', 'Monitoring Stok')
@section('heading', 'Laporan Monitoring Stok')

@section('content')
@php $exportQuery = array_filter(request()->only('q', 'status', 'category'), fn ($v) => $v !== null && $v !== ''); @endphp
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <x-back-button :href="route('dashboard')" label="Dashboard" />
    <div class="flex flex-wrap items-center gap-3">
        <span class="text-xs text-slate-500">{{ request('category') ? 'Kategori '.request('category') : ($exportQuery ? 'Sesuai filter aktif' : 'Semua barang') }}</span>
        <x-export-buttons route="reports.monitoring.export" :query="$exportQuery" />
    </div>
</div>

<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-6">
    @foreach ([['Semua barang','total','', 'text-slate-800'],['Menipis','low','low','text-amber-600'],['Habis','empty','empty','text-red-600'],['Batch < 90 hari ED','expiring','expiring','text-orange-600'],['Batch kedaluwarsa','expired','expired','text-red-600']] as [$lbl,$key,$st,$cls])
        <a href="{{ route('reports.monitoring', $st ? ['status' => $st] : []) }}" class="card p-4 hover:shadow-md {{ request('status') === $st && $st ? 'ring-2 ring-emerald-500' : '' }}">
            <div class="text-xs text-slate-500">{{ $lbl }}</div><div class="mt-1 text-2xl font-bold {{ $cls }}">{{ $summary[$key] }}</div></a>
    @endforeach
    <div class="card bg-emerald-50 p-4"><div class="text-xs text-slate-500">Nilai stok (sesuai filter)</div><div class="mt-1 text-lg font-bold text-emerald-700">{{ \App\Support\Money::rp($filteredValue) }}</div></div>
</div>

<form method="GET" class="card mb-4 flex flex-wrap gap-3 p-4">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari barang…" class="input max-w-xs">
    <select name="category" class="input max-w-xs">
        <option value="">Semua kategori</option>
        @foreach ($categories as $c)<option value="{{ $c }}" @selected(request('category') === $c)>{{ $c }}</option>@endforeach
    </select>
    <select name="status" class="input max-w-xs">
        <option value="">Semua kondisi</option>
        @foreach (['low' => 'Menipis', 'empty' => 'Habis', 'expiring' => 'Segera kedaluwarsa', 'expired' => 'Ada batch kedaluwarsa'] as $k => $v)
            <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
        @endforeach
    </select>
    <button class="btn-primary">Filter</button><a href="{{ route('reports.monitoring') }}" class="btn-secondary">Reset</a>
</form>

<div class="card overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50"><tr><th class="th">Barang</th><th class="th">Kategori</th><th class="th text-right">Stok</th><th class="th text-right">Tersedia</th><th class="th text-right">Min</th><th class="th text-right">Harga rata-rata</th><th class="th text-right">Nilai stok</th><th class="th">Status</th><th class="th">ED terdekat</th><th class="th text-right">Qty kedaluwarsa</th><th class="th"></th></tr></thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($items as $i)
                @php $ed = $i->nearest_expiry ? \Carbon\Carbon::parse($i->nearest_expiry) : null; @endphp
                <tr class="hover:bg-slate-50">
                    <td class="td"><div class="font-medium">{{ $i->name }}</div><div class="text-xs text-slate-500">{{ $i->code }}</div></td>
                    <td class="td">{{ $i->category }}</td>
                    <td class="td text-right font-semibold">{{ number_format($i->stock) }} <span class="font-normal text-slate-500">{{ $i->uom }}</span></td>
                    <td class="td text-right">{{ number_format((int) $i->available_stock) }}</td>
                    <td class="td text-right">{{ number_format($i->min_stock) }}</td>
                    <td class="td text-right">{{ $i->stock > 0 ? \App\Support\Money::num($i->stock_value / $i->stock) : '—' }}</td>
                    <td class="td text-right font-medium">{{ \App\Support\Money::num($i->stock_value) }}</td>
                    <td class="td"><span class="badge {{ $i->statusClasses() }}">{{ $i->statusLabel() }}</span></td>
                    <td class="td whitespace-nowrap">
                        @if ($ed)<span class="{{ $ed->lt(today()) ? 'font-semibold text-red-600' : ($ed->lte(today()->addDays(90)) ? 'font-semibold text-orange-600' : '') }}">{{ $ed->format('d M Y') }}</span>@else — @endif
                    </td>
                    <td class="td text-right {{ (int) $i->expired_qty > 0 ? 'font-semibold text-red-600' : '' }}">{{ (int) $i->expired_qty > 0 ? number_format((int) $i->expired_qty) : '—' }}</td>
                    <td class="td text-right"><a href="{{ route('inventory.card', $i) }}" class="btn-secondary btn-sm">Kartu</a></td>
                </tr>
            @empty
                <tr><td colspan="11" class="px-4 py-10 text-center text-sm text-slate-500">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $items->links() }}</div>
@endsection
