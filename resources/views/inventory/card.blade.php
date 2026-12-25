@extends('layouts.app')
@section('title', 'Kartu Stok '.$item->name)
@section('heading', 'Kartu Stok')

@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <x-back-button :href="route('inventory.show', $item)" label="Kembali ke Detail Barang" />
    <button type="button" onclick="window.print()" class="btn-secondary btn-sm">Cetak</button>
</div>

<div class="card mb-4 flex flex-wrap items-center justify-between gap-3 p-5">
    <div><h2 class="text-lg font-semibold">{{ $item->name }}</h2><div class="text-sm text-slate-500">{{ $item->code }} · satuan {{ $item->uom }}</div></div>
    <div class="text-right"><div class="text-xs text-slate-500">Saldo saat ini</div><div class="text-2xl font-bold">{{ number_format($item->stock) }}</div></div>
</div>

<form method="GET" class="card mb-4 grid gap-3 p-4 sm:grid-cols-4 print:hidden">
    <div><label class="label">Dari tanggal</label><input type="date" name="from" value="{{ request('from') }}" class="input"></div>
    <div><label class="label">Sampai tanggal</label><input type="date" name="to" value="{{ request('to') }}" class="input"></div>
    <div class="flex items-end gap-2 sm:col-span-2"><button class="btn-primary">Terapkan</button><a href="{{ route('inventory.card', $item) }}" class="btn-secondary">Reset</a></div>
</form>

<div class="card overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50"><tr>
            <th class="th">Tanggal</th><th class="th">Jenis</th><th class="th">Referensi</th><th class="th">Batch</th>
            <th class="th text-right">Masuk</th><th class="th text-right">Keluar</th><th class="th text-right">Saldo</th><th class="th text-right">Harga sat.</th><th class="th text-right">Nilai</th><th class="th">Petugas</th>
        </tr></thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($movements as $m)
                <tr class="hover:bg-slate-50">
                    <td class="td whitespace-nowrap">{{ $m->created_at->format('d M Y H:i') }}</td>
                    <td class="td"><span class="badge {{ $m->typeClasses() }}">{{ $m->typeLabel() }}</span></td>
                    <td class="td">
                        @if ($m->ticket)
                            <a href="{{ route('tickets.show', $m->ticket) }}" class="text-emerald-700 hover:underline">{{ $m->reference ?? $m->ticket->code }}</a>
                        @else {{ $m->reference ?? '—' }} @endif
                        @if ($m->type === 'reprice' && $m->notes)<div class="text-xs text-slate-500">{{ $m->notes }}</div>@endif
                    </td>
                    <td class="td">{{ $m->batch?->batch_no ?? '—' }}</td>
                    <td class="td text-right text-emerald-700">{{ $m->qty > 0 ? number_format($m->qty) : '' }}</td>
                    <td class="td text-right text-sky-700">{{ $m->qty < 0 ? number_format(abs($m->qty)) : '' }}</td>
                    <td class="td text-right font-semibold">{{ number_format($m->balance_after) }}</td>
                    <td class="td text-right">{{ \App\Support\Money::num($m->unit_price) }}</td>
                    <td class="td text-right">{{ \App\Support\Money::num($m->value()) }}</td>
                    <td class="td">{{ $m->user?->name ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="10" class="px-4 py-10 text-center text-sm text-slate-500">Belum ada mutasi pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4 print:hidden">{{ $movements->links() }}</div>
@endsection
