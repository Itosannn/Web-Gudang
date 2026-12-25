@extends('layouts.app')
@section('title', 'Mutasi Barang')
@section('heading', 'Laporan Mutasi Barang')

@section('content')
@php $exportQuery = array_filter(request()->only('item_id', 'type', 'category', 'from', 'to'), fn ($v) => $v !== null && $v !== ''); @endphp
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <x-back-button :href="route('dashboard')" label="Dashboard" />
    <div class="flex flex-wrap items-center gap-3">
        <x-export-buttons route="reports.movements.export" :query="$exportQuery" />
        @if (auth()->user()->isGudang())
            <a href="{{ route('inventory.receipts') }}" class="btn-primary btn-sm">+ Catat Barang Masuk</a>
        @endif
    </div>
</div>

<form method="GET" class="card mb-4 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-6">
    <select name="category" class="input"><option value="">Semua kategori</option>
        @foreach ($categories as $c)<option value="{{ $c }}" @selected(request('category') === $c)>{{ $c }}</option>@endforeach
    </select>
    <select name="item_id" class="input"><option value="">Semua barang</option>
        @foreach ($items as $i)<option value="{{ $i->id }}" @selected(request('item_id') == $i->id)>{{ $i->name }}</option>@endforeach
    </select>
    <select name="type" class="input"><option value="">Semua jenis</option>
        <option value="in" @selected(request('type') === 'in')>Masuk</option>
        <option value="out" @selected(request('type') === 'out')>Keluar</option>
        <option value="dispose" @selected(request('type') === 'dispose')>Dibuang</option>
        <option value="adjust" @selected(request('type') === 'adjust')>Opname</option>
        <option value="reprice" @selected(request('type') === 'reprice')>Ubah Harga</option>
    </select>
    <input type="date" name="from" value="{{ request('from') }}" class="input" title="Dari tanggal">
    <input type="date" name="to" value="{{ request('to') }}" class="input" title="Sampai tanggal">
    <div class="flex gap-2"><button class="btn-primary flex-1">Filter</button><a href="{{ route('reports.movements') }}" class="btn-secondary">Reset</a></div>
</form>

<div class="card overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50"><tr><th class="th">Tanggal</th><th class="th">Barang</th><th class="th">Kategori</th><th class="th">Jenis</th><th class="th">Referensi</th><th class="th">Batch</th><th class="th text-right">Qty</th><th class="th text-right">Harga sat.</th><th class="th text-right">Nilai</th><th class="th text-right">Saldo</th><th class="th">Petugas</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($movements as $m)
                <tr class="hover:bg-slate-50">
                    <td class="td whitespace-nowrap">{{ $m->created_at->format('d M Y H:i') }}</td>
                    <td class="td"><a href="{{ route('inventory.card', $m->item) }}" class="font-medium hover:text-emerald-700">{{ $m->item->name }}</a></td>
                    <td class="td">{{ $m->item->category }}</td>
                    <td class="td"><span class="badge {{ $m->typeClasses() }}">{{ $m->typeLabel() }}</span></td>
                    <td class="td">@if ($m->ticket)<a href="{{ route('tickets.show', $m->ticket) }}" class="text-emerald-700 hover:underline">{{ $m->ticket->code }}</a>@else {{ $m->reference ?? '—' }} @endif
                        @if ($m->type === 'reprice' && $m->notes)<div class="text-xs text-slate-500">{{ $m->notes }}</div>@endif</td>
                    <td class="td">{{ $m->batch?->batch_no ?? '—' }}</td>
                    <td class="td text-right font-semibold {{ $m->qty < 0 ? 'text-sky-700' : 'text-emerald-700' }}">{{ $m->qty > 0 ? '+' : '' }}{{ number_format($m->qty) }}</td>
                    <td class="td text-right">{{ \App\Support\Money::num($m->unit_price) }}</td>
                    <td class="td text-right">{{ \App\Support\Money::num($m->value()) }}</td>
                    <td class="td text-right">{{ number_format($m->balance_after) }}</td>
                    <td class="td">{{ $m->user?->name ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="11" class="px-4 py-10 text-center text-sm text-slate-500">Tidak ada mutasi.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $movements->links() }}</div>
@endsection
