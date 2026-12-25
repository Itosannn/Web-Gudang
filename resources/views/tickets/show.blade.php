@extends('layouts.app')
@section('title', 'Tiket '.$ticket->code)
@section('heading', 'Detail Tiket')

@section('content')
@php
    $user = auth()->user();
    $canProcess = $user->isGudang() && $ticket->isPending();
    // gudang & manajemen selalu melihat batch/harga; poli hanya bila fitur Versi 2 aktif
    $showBatch = ! $user->isPoli() || \App\Support\Features::POLI_PICK_BATCH;
    $batchLabel = function ($line) {
        if (! $line->batch) { return '<span class="text-slate-400">Otomatis (FEFO)</span>'; }
        return e($line->batch->batch_no).' <span class="text-xs text-slate-500">· ED '.e($line->batch->expiry_date?->format('d/m/Y') ?? 'tanpa ED').' · '.e(\App\Support\Money::rp($line->batch->unit_price)).'</span>';
    };
@endphp

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    {{-- Tombol kembali dinamis: gudang/manajemen -> antrean, poli -> tiket saya --}}
    <x-back-button :href="$user->ticketsHomeUrl()" :label="$user->isPoli() ? 'Kembali ke Tiket Saya' : 'Kembali ke Antrean Tiket'" />
    <x-status-badge :status="$ticket->status" />
</div>

<div class="card mb-6 p-5">
    <div class="text-lg font-semibold">{{ $ticket->code }}</div>
    <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
        <div><dt class="text-slate-500">Unit</dt><dd class="font-medium">{{ $ticket->unit->name }}</dd></div>
        <div><dt class="text-slate-500">{{ $ticket->type === 'langsung' ? 'Dicatat oleh' : 'Pemohon' }}</dt><dd class="font-medium">{{ $ticket->requester->name }}</dd></div>
        <div><dt class="text-slate-500">Tanggal dibuat</dt><dd class="font-medium">{{ $ticket->created_at->format('d M Y H:i') }}</dd></div>
        <div><dt class="text-slate-500">Jenis</dt><dd class="font-medium">{{ $ticket->type === 'langsung' ? 'Permintaan langsung (walk-in)' : 'Permintaan via tiket' }}</dd></div>
        @if ($ticket->processed_at)
            <div><dt class="text-slate-500">Diproses oleh</dt><dd class="font-medium">{{ $ticket->processor?->name ?? '-' }}</dd></div>
            <div><dt class="text-slate-500">Waktu diproses</dt><dd class="font-medium">{{ $ticket->processed_at->format('d M Y H:i') }}</dd></div>
        @endif
    </dl>
    @if ($issuedValue !== null && ! $ticket->isPending() && $ticket->status !== 'Ditolak')
        <div class="mt-4 rounded-lg bg-emerald-50 p-3 text-sm"><span class="font-medium">Nilai barang keluar:</span> {{ \App\Support\Money::rp($issuedValue) }}</div>
    @endif
    @if ($ticket->notes)
        <div class="mt-4 rounded-lg bg-slate-50 p-3 text-sm"><span class="font-medium">Catatan pemohon:</span> {{ $ticket->notes }}</div>
    @endif
    @if ($ticket->status === 'Ditolak' && $ticket->reject_reason)
        <div class="mt-3 rounded-lg bg-red-50 p-3 text-sm text-red-800"><span class="font-medium">Alasan penolakan:</span> {{ $ticket->reject_reason }}</div>
    @endif
</div>

@if ($canProcess)
<form method="POST" action="{{ route('tickets.process', $ticket) }}">
    @csrf
    <div class="card overflow-x-auto">
        <div class="border-b border-slate-200 px-5 py-4"><h3 class="font-semibold">Barang yang diminta</h3>
            <p class="text-xs text-slate-500">Atur jumlah yang disetujui. Stok dikeluarkan otomatis dengan metode FEFO (kedaluwarsa terdekat lebih dulu).</p></div>
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50"><tr><th class="th">Barang</th><th class="th">Batch / harga</th><th class="th">Diminta</th><th class="th">Stok tersedia</th><th class="th w-40">Disetujui</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($ticket->lines as $line)
                    @php $avail = $available[$line->id] ?? 0; $max = min($line->requested_qty, $avail); @endphp
                    <tr>
                        <td class="td"><div class="font-medium">{{ $line->item->name }}</div><div class="text-xs text-slate-500">{{ $line->item->code }}</div></td>
                        <td class="td">{!! $batchLabel($line) !!}</td>
                        <td class="td">{{ number_format($line->requested_qty) }} {{ $line->item->uom }}</td>
                        <td class="td"><span class="{{ $avail < $line->requested_qty ? 'font-semibold text-amber-600' : '' }}">{{ number_format($avail) }} {{ $line->item->uom }}</span></td>
                        <td class="td"><input type="number" min="0" max="{{ $max }}" name="lines[{{ $line->id }}][approved]" value="{{ old("lines.{$line->id}.approved", $max) }}" class="input"></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card mt-4 p-5">
        <label class="label" for="reject_reason">Alasan penolakan (isi bila menolak)</label>
        <textarea id="reject_reason" name="reject_reason" rows="2" class="input" placeholder="Contoh: stok tidak tersedia">{{ old('reject_reason') }}</textarea>
        <div class="mt-4 flex flex-wrap justify-end gap-2">
            <button name="action" value="reject" class="btn-danger" onclick="return confirm('Tolak tiket ini?')">Tolak Tiket</button>
            <button name="action" value="approve" class="btn-primary" onclick="return confirm('Setujui dan keluarkan stok sesuai jumlah di atas?')">Setujui & Keluarkan Barang</button>
        </div>
    </div>
</form>
@else
<div class="card overflow-x-auto">
    <div class="border-b border-slate-200 px-5 py-4"><h3 class="font-semibold">Rincian barang</h3></div>
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50"><tr><th class="th">Barang</th>@if ($showBatch)<th class="th">Batch / harga</th>@endif<th class="th">Diminta</th><th class="th">Disetujui</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
            @foreach ($ticket->lines as $line)
                <tr>
                    <td class="td"><div class="font-medium">{{ $line->item->name }}</div><div class="text-xs text-slate-500">{{ $line->item->code }}</div></td>
                    @if ($showBatch)<td class="td">{!! $batchLabel($line) !!}</td>@endif
                    <td class="td">{{ number_format($line->requested_qty) }} {{ $line->item->uom }}</td>
                    <td class="td">
                        @if ($ticket->isPending()) <span class="text-slate-400">Menunggu</span>
                        @else <span class="{{ (int) $line->approved_qty < $line->requested_qty ? 'font-semibold text-amber-600' : 'font-semibold text-emerald-700' }}">{{ number_format((int) $line->approved_qty) }} {{ $line->item->uom }}</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif
@endsection
