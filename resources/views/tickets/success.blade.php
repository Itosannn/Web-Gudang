@extends('layouts.app')
@section('title', 'Permintaan Terkirim')
@section('heading', 'Permintaan Terkirim')

@section('content')
<div class="mx-auto max-w-xl">
    <div class="card p-8 text-center">
        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-2xl text-emerald-600">✓</div>
        <h2 class="text-xl font-semibold">Permintaan berhasil dikirim</h2>
        <p class="mt-1 text-sm text-slate-500">Tiket Anda masuk antrean gudang dan menunggu persetujuan.</p>
        <div class="mt-5 rounded-lg bg-slate-50 p-4 text-left text-sm">
            <div class="flex justify-between"><span class="text-slate-500">Kode tiket</span><span class="font-semibold">{{ $ticket->code }}</span></div>
            <div class="mt-1 flex justify-between"><span class="text-slate-500">Unit</span><span>{{ $ticket->unit->name }}</span></div>
            <div class="mt-3 border-t border-slate-200 pt-3">
                @foreach ($ticket->lines as $l)
                    <div class="flex justify-between py-0.5"><span>{{ $l->item->name }}@if ($l->batch && \App\Support\Features::POLI_PICK_BATCH) <span class="text-xs text-slate-500">· batch {{ $l->batch->batch_no }} · {{ \App\Support\Money::rp($l->batch->unit_price) }}</span>@endif</span><span class="font-medium">{{ $l->requested_qty }} {{ $l->item->uom }}</span></div>
                @endforeach
            </div>
        </div>
        <div class="mt-6 flex flex-col gap-2 sm:flex-row sm:justify-center">
            <a href="{{ route('tickets.show', $ticket) }}" class="btn-primary">Lihat Detail Tiket</a>
            <a href="{{ route('my-tickets') }}" class="btn-secondary">Tiket Saya</a>
            <a href="{{ route('tickets.catalog') }}" class="btn-secondary">Buat Lagi</a>
        </div>
    </div>
</div>
@endsection
