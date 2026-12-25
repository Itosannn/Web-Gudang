@extends('layouts.app')
@section('title', 'Pemakaian Unit')
@section('heading', 'Laporan Pemakaian per Unit')

@section('content')
<div class="mb-4"><x-back-button :href="route('dashboard')" label="Dashboard" /></div>

<form method="GET" class="card mb-4 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-5">
    <select name="unit_id" class="input"><option value="">Semua unit</option>
        @foreach ($units as $u)<option value="{{ $u->id }}" @selected(request('unit_id') == $u->id)>{{ $u->name }}</option>@endforeach
    </select>
    <input type="date" name="from" value="{{ $from }}" class="input">
    <input type="date" name="to" value="{{ $to }}" class="input">
    <div class="flex gap-2 lg:col-span-2"><button class="btn-primary">Terapkan</button><a href="{{ route('reports.usage') }}" class="btn-secondary">Reset</a>
        <button type="button" onclick="window.print()" class="btn-secondary ml-auto">Cetak</button></div>
</form>

<div class="card mb-4 flex items-center justify-between p-4">
    <div class="text-sm text-slate-500">Periode {{ \Carbon\Carbon::parse($from)->format('d M Y') }} – {{ \Carbon\Carbon::parse($to)->format('d M Y') }} (berdasarkan mutasi keluar yang terkait tiket)</div>
    <div class="flex gap-6 text-right">
        <div><div class="text-xs text-slate-500">Total unit barang keluar</div><div class="text-2xl font-bold">{{ number_format($grandTotal) }}</div></div>
        <div><div class="text-xs text-slate-500">Total nilai (Rp)</div><div class="text-2xl font-bold text-emerald-700">{{ \App\Support\Money::rp($grandValue) }}</div></div>
    </div>
</div>

@forelse ($byUnit as $unitName => $rows)
    <div class="card mb-4 overflow-x-auto">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3">
            <h3 class="font-semibold">{{ $unitName }}</h3><span class="text-sm text-slate-500">Total {{ number_format($rows->sum('total_out')) }} unit · {{ \App\Support\Money::rp($rows->sum('total_value')) }}</span>
        </div>
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50"><tr><th class="th">Kode</th><th class="th">Barang</th><th class="th text-right">Jumlah keluar</th><th class="th">Satuan</th><th class="th text-right">Nilai (Rp)</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($rows as $r)
                    <tr><td class="td">{{ $r->item_code }}</td><td class="td font-medium">{{ $r->item_name }}</td><td class="td text-right font-semibold">{{ number_format($r->total_out) }}</td><td class="td">{{ $r->uom }}</td><td class="td text-right">{{ \App\Support\Money::num($r->total_value) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
@empty
    <div class="card p-10 text-center text-sm text-slate-500">Belum ada pemakaian pada periode ini.</div>
@endforelse
@endsection
