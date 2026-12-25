@extends('layouts.app')
@section('title', 'Katalog Barang')
@section('heading', 'Katalog Barang')

@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <x-back-button :href="route('dashboard')" label="Dashboard" />
    <a href="{{ route('my-tickets') }}" class="btn-secondary btn-sm">Tiket Saya</a>
</div>

<form method="GET" class="card mb-4 grid gap-3 p-4 sm:grid-cols-4">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama / kode barang…" class="input sm:col-span-2">
    <select name="category" class="input">
        <option value="">Semua kategori</option>
        @foreach ($categories as $c)<option value="{{ $c }}" @selected(request('category') === $c)>{{ $c }}</option>@endforeach
    </select>
    <div class="flex gap-2"><button class="btn-primary flex-1">Cari</button><a href="{{ route('tickets.catalog') }}" class="btn-secondary">Reset</a></div>
</form>

<form method="GET" action="{{ route('tickets.create') }}" id="catalogForm">
    <div class="card overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50"><tr><th class="th">Barang</th><th class="th">Kategori</th><th class="th">Tersedia</th>@if ($showBatch)<th class="th">Harga</th>@endif<th class="th w-40">{{ $showBatch ? 'Jumlah (otomatis)' : 'Jumlah diminta' }}</th></tr></thead>
            @forelse ($items as $item)
                @php
                    $avail = (int) $item->available_stock;
                    $prices = $showBatch ? $item->batches->pluck('unit_price')->map(fn ($p) => (float) $p) : collect();
                @endphp
                <tbody x-data="{ open: false }" class="divide-y divide-slate-100 border-t border-slate-100">
                    <tr class="hover:bg-slate-50">
                        <td class="td"><div class="font-medium">{{ $item->name }}</div><div class="text-xs text-slate-500">{{ $item->code }}</div>
                            @if ($showBatch && $item->batches->count())
                                <button type="button" class="mt-1 text-xs text-emerald-700 hover:underline" @click="open = !open" x-text="open ? 'Sembunyikan batch' : 'Pilih per batch ({{ $item->batches->count() }})'"></button>
                            @endif</td>
                        <td class="td">{{ $item->category }}</td>
                        <td class="td">@if ($avail > 0) {{ number_format($avail) }} {{ $item->uom }} @else <span class="badge bg-red-100 text-red-700 ring-red-200">Habis</span> @endif</td>
                        @if ($showBatch)
                            <td class="td">@if ($prices->isEmpty()) — @elseif ($prices->min() == $prices->max()) {{ \App\Support\Money::rp($prices->min()) }} @else {{ \App\Support\Money::rp($prices->min()) }} – {{ \App\Support\Money::rp($prices->max()) }} @endif</td>
                        @endif
                        <td class="td">
                            @if ($avail > 0)<input type="number" min="0" max="{{ $avail }}" name="items[{{ $item->id }}]" placeholder="0" class="input">
                            @else <span class="text-xs text-slate-400">—</span> @endif
                        </td>
                    </tr>
                    @if ($showBatch)
                        @foreach ($item->batches as $b)
                            <tr x-show="open" x-cloak class="bg-slate-50/70">
                                <td class="td pl-8 text-xs" colspan="2">Batch <span class="font-medium">{{ $b->batch_no }}</span> · ED {{ $b->expiry_date?->format('d/m/Y') ?? 'tanpa ED' }}</td>
                                <td class="td text-xs">{{ number_format($b->qty) }} {{ $item->uom }}</td>
                                <td class="td text-xs font-medium">{{ \App\Support\Money::rp($b->unit_price) }}</td>
                                <td class="td"><input type="number" min="0" max="{{ $b->qty }}" name="batches[{{ $b->id }}]" placeholder="0" class="input"></td>
                            </tr>
                        @endforeach
                    @endif
                </tbody>
            @empty
                <tbody><tr><td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500">Barang tidak ditemukan.</td></tr></tbody>
            @endforelse
        </table>
    </div>
    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
        <div>{{ $items->links() }}</div>
        <button class="btn-primary">Lanjut: Buat Permintaan →</button>
    </div>
    <p class="mt-2 text-xs text-slate-500">
        @if ($showBatch) Isi jumlah di kolom barang (batch otomatis, kedaluwarsa terdekat dulu) atau buka “Pilih per batch” untuk memilih batch dengan harga tertentu.
        @else Isi jumlah pada barang yang dibutuhkan, lalu lanjut. @endif
        Pada halaman berikutnya Anda masih dapat menambah atau mengubah barang.
    </p>
</form>
@endsection

@push('scripts')
<script>
    // kirim hanya isian yang jumlahnya > 0 agar URL tetap pendek
    document.getElementById('catalogForm').addEventListener('submit', function () {
        this.querySelectorAll('input[type=number]').forEach(function (el) { if (!el.value || Number(el.value) <= 0) el.disabled = true; });
    });
</script>
@endpush
