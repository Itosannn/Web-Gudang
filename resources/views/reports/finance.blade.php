@extends('layouts.app')
@section('title', 'Laporan Keuangan')
@section('heading', 'Laporan Keuangan Persediaan')

@section('content')
@php
    $rp = fn ($v) => \App\Support\Money::rp($v);
    $exportQuery = array_filter(['category' => $category, 'from' => $from->toDateString(), 'to' => $to->toDateString()], fn ($v) => $v !== null && $v !== '');
@endphp
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <x-back-button :href="route('dashboard')" label="Dashboard" />
    <div class="flex flex-wrap items-center gap-3">
        <span class="text-xs text-slate-500">{{ $category ? 'Kategori '.$category : 'Semua kategori' }}</span>
        <x-export-buttons route="reports.finance.export" :query="$exportQuery" />
    </div>
</div>

<form method="GET" class="card mb-4 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-5">
    <select name="category" class="input"><option value="">Semua kategori</option>
        @foreach ($categories as $c)<option value="{{ $c }}" @selected($category === $c)>{{ $c }}</option>@endforeach
    </select>
    <input type="date" name="from" value="{{ $from->toDateString() }}" class="input">
    <input type="date" name="to" value="{{ $to->toDateString() }}" class="input">
    <div class="flex gap-2 lg:col-span-2"><button class="btn-primary">Terapkan</button><a href="{{ route('reports.finance') }}" class="btn-secondary">Reset</a>
        <button type="button" onclick="window.print()" class="btn-secondary ml-auto">Cetak</button></div>
</form>

<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-5">
    <div class="card bg-emerald-50 p-4"><div class="text-xs text-slate-500">Nilai persediaan saat ini</div><div class="mt-1 text-lg font-bold text-emerald-700">{{ $rp($totals['stock_value']) }}</div></div>
    <div class="card p-4"><div class="text-xs text-slate-500">Nilai barang masuk (periode)</div><div class="mt-1 text-lg font-bold">{{ $rp($totals['in_val']) }}</div></div>
    <div class="card p-4"><div class="text-xs text-slate-500">Nilai barang keluar (periode)</div><div class="mt-1 text-lg font-bold text-sky-700">{{ $rp($totals['out_val']) }}</div></div>
    <div class="card p-4"><div class="text-xs text-slate-500">Nilai barang dibuang (periode)</div><div class="mt-1 text-lg font-bold text-rose-700">{{ $rp($totals['disp_val']) }}</div></div>
    <div class="card p-4"><div class="text-xs text-slate-500">Selisih opname (periode)</div><div class="mt-1 text-lg font-bold {{ $totals['adj_val'] < 0 ? 'text-red-600' : 'text-slate-800' }}">{{ $rp($totals['adj_val']) }}</div></div>
</div>

@if ($byCategory->count() > 1)
<div class="card mb-4 overflow-x-auto">
    <div class="border-b border-slate-200 px-5 py-3"><h3 class="font-semibold">Ringkasan per kategori</h3></div>
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50"><tr><th class="th">Kategori</th><th class="th text-right">Jenis barang</th><th class="th text-right">Nilai persediaan</th><th class="th text-right">Masuk</th><th class="th text-right">Keluar</th><th class="th text-right">Dibuang</th><th class="th text-right">Opname</th><th class="th"></th></tr></thead>
        <tbody class="divide-y divide-slate-100">
            @foreach ($byCategory as $cat => $g)
                <tr class="hover:bg-slate-50">
                    <td class="td font-medium">{{ $cat }}</td>
                    <td class="td text-right">{{ $g['items'] }}</td>
                    <td class="td text-right font-semibold">{{ $rp($g['stock_value']) }}</td>
                    <td class="td text-right">{{ $rp($g['in_val']) }}</td>
                    <td class="td text-right">{{ $rp($g['out_val']) }}</td>
                    <td class="td text-right">{{ $rp($g['disp_val']) }}</td>
                    <td class="td text-right">{{ $rp($g['adj_val']) }}</td>
                    <td class="td text-right"><a href="{{ route('reports.finance', ['category' => $cat, 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="btn-secondary btn-sm">Rincian</a></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

<div class="card overflow-x-auto">
    <div class="border-b border-slate-200 px-5 py-3"><h3 class="font-semibold">Rincian per barang · {{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}</h3></div>
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50"><tr>
            <th class="th">Barang</th><th class="th">Kategori</th><th class="th text-right">Stok akhir</th><th class="th text-right">Nilai persediaan</th>
            <th class="th text-right">Masuk (qty)</th><th class="th text-right">Masuk (Rp)</th><th class="th text-right">Keluar (qty)</th><th class="th text-right">Keluar (Rp)</th>
            <th class="th text-right">Dibuang (qty)</th><th class="th text-right">Dibuang (Rp)</th><th class="th text-right">Opname (Rp)</th>
        </tr></thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($rows as $r)
                <tr class="hover:bg-slate-50">
                    <td class="td"><a href="{{ route('inventory.card', $r['item']) }}" class="font-medium hover:text-emerald-700">{{ $r['item']->name }}</a><div class="text-xs text-slate-500">{{ $r['item']->code }}</div></td>
                    <td class="td">{{ $r['item']->category }}</td>
                    <td class="td text-right">{{ number_format($r['stock']) }} <span class="text-slate-500">{{ $r['item']->uom }}</span></td>
                    <td class="td text-right font-semibold">{{ \App\Support\Money::num($r['stock_value']) }}</td>
                    <td class="td text-right">{{ number_format($r['in_qty']) }}</td>
                    <td class="td text-right">{{ \App\Support\Money::num($r['in_val']) }}</td>
                    <td class="td text-right">{{ number_format($r['out_qty']) }}</td>
                    <td class="td text-right">{{ \App\Support\Money::num($r['out_val']) }}</td>
                    <td class="td text-right {{ $r['disp_qty'] ? 'text-rose-700' : '' }}">{{ number_format($r['disp_qty']) }}</td>
                    <td class="td text-right {{ $r['disp_qty'] ? 'text-rose-700' : '' }}">{{ \App\Support\Money::num($r['disp_val']) }}</td>
                    <td class="td text-right">{{ \App\Support\Money::num($r['adj_val']) }}</td>
                </tr>
            @empty
                <tr><td colspan="11" class="px-4 py-10 text-center text-sm text-slate-500">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
        @if ($rows->count())
        <tfoot class="bg-emerald-50 font-semibold">
            <tr><td class="td" colspan="3">TOTAL</td><td class="td text-right">{{ \App\Support\Money::num($totals['stock_value']) }}</td>
                <td class="td"></td><td class="td text-right">{{ \App\Support\Money::num($totals['in_val']) }}</td>
                <td class="td"></td><td class="td text-right">{{ \App\Support\Money::num($totals['out_val']) }}</td>
                <td class="td"></td><td class="td text-right">{{ \App\Support\Money::num($totals['disp_val']) }}</td>
                <td class="td text-right">{{ \App\Support\Money::num($totals['adj_val']) }}</td></tr>
        </tfoot>
        @endif
    </table>
</div>
<p class="mt-2 text-xs text-slate-500">Nilai persediaan = stok saat ini × harga batch (termasuk batch kedaluwarsa yang belum dibuang). Masuk/keluar/dibuang/opname dihitung dari mutasi pada periode terpilih.</p>
@endsection
