@extends('layouts.app')
@section('title', 'Barang Kedaluwarsa')
@section('heading', 'Barang Kedaluwarsa')

@section('content')
@php $canManage = auth()->user()->isGudang(); @endphp
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <x-back-button :href="route('inventory.index')" label="Kembali ke Stok Barang" />
    <a href="{{ route('reports.movements', ['type' => 'dispose']) }}" class="btn-secondary btn-sm">Lihat Mutasi Barang Dibuang</a>
</div>

<div class="mb-4 grid gap-3 sm:grid-cols-3">
    <div class="card p-4"><div class="text-xs text-slate-500">Batch kedaluwarsa</div><div class="mt-1 text-2xl font-bold text-red-600">{{ $batches->count() }}</div></div>
    <div class="card p-4"><div class="text-xs text-slate-500">Total unit</div><div class="mt-1 text-2xl font-bold">{{ number_format($totalQty) }}</div></div>
    <div class="card p-4"><div class="text-xs text-slate-500">Nilai yang akan dihapus dari persediaan</div><div class="mt-1 text-2xl font-bold text-red-600">{{ \App\Support\Money::rp($totalValue) }}</div></div>
</div>

<div class="card overflow-x-auto">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
        <div><h3 class="font-semibold">Batch yang sudah kedaluwarsa</h3>
            <p class="text-xs text-slate-500">Klik tanda silang (✕) untuk membuang batch: stok dan nilai persediaan berkurang dan tercatat di Mutasi Barang sebagai “Dibuang”.</p></div>
        @if ($canManage && $batches->count())
            <form method="POST" action="{{ route('inventory.expired.dispose-all') }}" onsubmit="return confirm('Buang SEMUA batch kedaluwarsa ({{ $batches->count() }} batch)? Tindakan ini tercatat di mutasi dan tidak dapat dibatalkan.')">
                @csrf <button class="btn-danger btn-sm">Buang Semua</button>
            </form>
        @endif
    </div>
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50"><tr><th class="th">Barang</th><th class="th">Kategori</th><th class="th">No. batch</th><th class="th">Kedaluwarsa</th><th class="th text-right">Qty</th><th class="th text-right">Harga sat.</th><th class="th text-right">Nilai</th>@if ($canManage)<th class="th text-center">Buang</th>@endif</tr></thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($batches as $b)
                <tr class="hover:bg-slate-50">
                    <td class="td"><a href="{{ route('inventory.show', $b->item) }}" class="font-medium hover:text-emerald-700">{{ $b->item->name }}</a><div class="text-xs text-slate-500">{{ $b->item->code }}</div></td>
                    <td class="td">{{ $b->item->category }}</td>
                    <td class="td">{{ $b->batch_no }}</td>
                    <td class="td font-semibold text-red-600">{{ $b->expiry_date->format('d M Y') }} <span class="text-xs font-normal text-slate-500">({{ $b->expiry_date->diffForHumans() }})</span></td>
                    <td class="td text-right">{{ number_format($b->qty) }} {{ $b->item->uom }}</td>
                    <td class="td text-right">{{ \App\Support\Money::num($b->unit_price) }}</td>
                    <td class="td text-right">{{ \App\Support\Money::num($b->stockValue()) }}</td>
                    @if ($canManage)
                        <td class="td text-center">
                            <form method="POST" action="{{ route('inventory.batches.dispose', $b) }}" onsubmit="return confirm('Buang {{ $b->qty }} {{ $b->item->uom }} {{ addslashes($b->item->name) }} (batch {{ $b->batch_no }})?')">
                                @csrf
                                <button title="Buang batch ini" aria-label="Buang batch ini" class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-red-200 text-red-600 hover:bg-red-50">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                                </button>
                            </form>
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="8" class="px-4 py-10 text-center text-sm text-slate-500">Tidak ada batch kedaluwarsa. 🎉</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="card mt-6 overflow-x-auto">
    <div class="border-b border-slate-200 px-5 py-4"><h3 class="font-semibold">Riwayat pembuangan terakhir</h3></div>
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50"><tr><th class="th">Tanggal</th><th class="th">Barang</th><th class="th">Batch</th><th class="th text-right">Qty</th><th class="th text-right">Nilai</th><th class="th">Petugas</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($disposedHistory as $m)
                <tr>
                    <td class="td whitespace-nowrap">{{ $m->created_at->format('d M Y H:i') }}</td>
                    <td class="td">{{ $m->item->name }}</td>
                    <td class="td">{{ $m->batch?->batch_no ?? '—' }}</td>
                    <td class="td text-right text-rose-700">{{ number_format($m->qty) }}</td>
                    <td class="td text-right">{{ \App\Support\Money::num(abs($m->value())) }}</td>
                    <td class="td">{{ $m->user?->name ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada barang yang dibuang.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
