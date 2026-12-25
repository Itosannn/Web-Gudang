@extends('layouts.app')
@section('title', 'Buat Permintaan Barang')
@section('heading', 'Buat Permintaan Barang')

@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <x-back-button :href="route('tickets.catalog')" label="Kembali ke Katalog" />
    <a href="{{ route('my-tickets') }}" class="btn-secondary btn-sm">Tiket Saya</a>
</div>

@if (empty($itemOptions))
    <div class="card p-8 text-center text-sm text-slate-500">Saat ini tidak ada barang dengan stok tersedia.</div>
@else
<form method="POST" action="{{ route('tickets.store') }}" class="space-y-4">
    @csrf
    @php $initial = old('lines', $prefill); @endphp
    @include('tickets.partials.lines-editor', ['itemOptions' => $itemOptions, 'initial' => $initial, 'showBatch' => $showBatch])

    <div class="card space-y-4 p-5">
        @if ($units->isNotEmpty())
            <div>
                <label class="label" for="unit_id">Unit pemohon</label>
                <select id="unit_id" name="unit_id" class="input" required>
                    <option value="">— pilih unit —</option>
                    @foreach ($units as $u)<option value="{{ $u->id }}" @selected(old('unit_id') == $u->id)>{{ $u->name }}</option>@endforeach
                </select>
            </div>
        @else
            <div class="text-sm text-slate-600">Unit pemohon: <span class="font-medium">{{ auth()->user()->unit->name }}</span></div>
        @endif
        <div>
            <label class="label" for="notes">Catatan (opsional)</label>
            <textarea id="notes" name="notes" rows="2" class="input" placeholder="Keperluan / keterangan tambahan">{{ old('notes') }}</textarea>
        </div>
        <div class="flex justify-end gap-2">
            <a href="{{ route('tickets.catalog') }}" class="btn-secondary">Batal</a>
            <button class="btn-primary">Kirim Permintaan</button>
        </div>
    </div>
</form>
@endif
@endsection
