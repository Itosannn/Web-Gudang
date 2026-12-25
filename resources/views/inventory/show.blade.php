@extends('layouts.app')
@section('title', $item->name)
@section('heading', 'Detail Barang')

@section('content')
@php $canManage = auth()->user()->isGudang(); $rp = fn ($v) => \App\Support\Money::rp($v); @endphp
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <x-back-button :href="route('inventory.index')" label="Kembali ke Stok Barang" />
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('inventory.card', $item) }}" class="btn-secondary btn-sm">Kartu Stok</a>
        @if ($canManage)
            <a href="{{ route('inventory.receipts', ['item_id' => $item->id]) }}" class="btn-secondary btn-sm">Terima Barang</a>
            <a href="{{ route('inventory.edit', $item) }}" class="btn-primary btn-sm">Edit</a>
        @endif
    </div>
</div>

<div class="card mb-6 p-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div><h2 class="text-xl font-semibold">{{ $item->name }}</h2><div class="text-sm text-slate-500">{{ $item->code }} · {{ $item->category }}</div></div>
        <span class="badge {{ $item->statusClasses() }}">{{ $item->statusLabel() }}</span>
    </div>
    <dl class="mt-4 grid grid-cols-2 gap-4 text-sm lg:grid-cols-5">
        <div><dt class="text-slate-500">Total stok</dt><dd class="text-2xl font-bold">{{ number_format($item->stock) }} <span class="text-sm font-normal">{{ $item->uom }}</span></dd></div>
        <div><dt class="text-slate-500">Tersedia (non-ED)</dt><dd class="text-2xl font-bold text-emerald-700">{{ number_format($available) }}</dd></div>
        <div><dt class="text-slate-500">Stok minimum</dt><dd class="text-2xl font-bold">{{ number_format($item->min_stock) }}</dd></div>
        <div><dt class="text-slate-500">Satuan</dt><dd class="text-2xl font-bold">{{ $item->uom }}</dd></div>
        <div><dt class="text-slate-500">Nilai persediaan</dt><dd class="text-xl font-bold text-emerald-700">{{ $rp($stockValue) }}</dd></div>
    </dl>
    @if ($item->description)<p class="mt-4 text-sm text-slate-600">{{ $item->description }}</p>@endif
</div>

<div class="grid gap-6 xl:grid-cols-2">
    <div class="card overflow-x-auto">
        <div class="border-b border-slate-200 px-5 py-4"><h3 class="font-semibold">Batch</h3></div>
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50"><tr><th class="th">No. batch</th><th class="th">Kedaluwarsa</th><th class="th text-right">Qty</th><th class="th text-right">Harga sat.</th><th class="th text-right">Nilai</th><th class="th">Kondisi</th>@if ($canManage)<th class="th"></th>@endif</tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($batches as $b)
                    <tr>
                        <td class="td font-medium">{{ $b->batch_no }}</td>
                        <td class="td">{{ $b->expiry_date?->format('d M Y') ?? '—' }}</td>
                        <td class="td text-right">{{ number_format($b->qty) }}</td>
                        <td class="td text-right">{{ \App\Support\Money::num($b->unit_price) }}</td>
                        <td class="td text-right">{{ \App\Support\Money::num($b->stockValue()) }}</td>
                        <td class="td">
                            @if ($b->qty <= 0) <span class="text-slate-400">Kosong</span>
                            @elseif ($b->isExpired()) <span class="badge bg-red-100 text-red-700 ring-red-200">Kedaluwarsa</span>
                            @elseif ($b->isNearExpiry()) <span class="badge bg-orange-100 text-orange-700 ring-orange-200">&lt; 90 hari</span>
                            @else <span class="badge bg-emerald-100 text-emerald-700 ring-emerald-200">Baik</span> @endif
                        </td>
                        @if ($canManage)
                            <td class="td text-right">
                                @if ($b->qty > 0 && $b->isExpired())
                                    <form method="POST" action="{{ route('inventory.batches.dispose', $b) }}" onsubmit="return confirm('Buang {{ $b->qty }} {{ $item->uom }} batch {{ $b->batch_no }} yang sudah kedaluwarsa? Stok akan berkurang dan tercatat di mutasi.')">
                                        @csrf
                                        <button title="Buang batch kedaluwarsa" aria-label="Buang batch kedaluwarsa" class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-red-200 text-red-600 hover:bg-red-50">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada batch.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card overflow-x-auto">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4"><h3 class="font-semibold">Mutasi terakhir</h3>
            <a href="{{ route('inventory.card', $item) }}" class="text-sm text-emerald-600 hover:underline">Kartu stok lengkap</a></div>
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50"><tr><th class="th">Tanggal</th><th class="th">Jenis</th><th class="th text-right">Qty</th><th class="th text-right">Nilai</th><th class="th text-right">Saldo</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($movements as $m)
                    <tr>
                        <td class="td whitespace-nowrap">{{ $m->created_at->format('d M Y H:i') }}</td>
                        <td class="td"><span class="badge {{ $m->typeClasses() }}">{{ $m->typeLabel() }}</span></td>
                        <td class="td text-right font-medium">{{ $m->qty > 0 ? '+' : '' }}{{ $m->qty }}</td>
                        <td class="td text-right">{{ \App\Support\Money::num($m->value()) }}</td>
                        <td class="td text-right">{{ number_format($m->balance_after) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada mutasi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
