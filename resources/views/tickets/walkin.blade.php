@extends('layouts.app')
@section('title', 'Permintaan Langsung')
@section('heading', 'Permintaan Langsung (Walk-in)')

@section('content')
<div class="mb-4"><x-back-button :href="route('tickets.index')" label="Kembali ke Antrean Tiket" /></div>

<div class="mb-4 rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
    Gunakan form ini bila unit mengambil barang langsung di gudang. Pilih barang, <strong>batch beserta harganya</strong>, dan jumlah. Tiket dibuat dan stok langsung dikurangi; bila batch tidak dipilih, dikeluarkan otomatis (kedaluwarsa terdekat dulu).
</div>

@if (empty($itemOptions))
    <div class="card p-8 text-center text-sm text-slate-500">Saat ini tidak ada barang dengan stok tersedia.</div>
@else
<form method="POST" action="{{ route('tickets.walkin.store') }}" class="space-y-4">
    @csrf
    <div class="card p-5">
        <label class="label" for="unit_id">Unit pengambil</label>
        <select id="unit_id" name="unit_id" class="input" required>
            <option value="">— pilih unit —</option>
            @foreach ($units as $u)<option value="{{ $u->id }}" @selected(old('unit_id') == $u->id)>{{ $u->name }}</option>@endforeach
        </select>
    </div>

    @include('tickets.partials.lines-editor', ['itemOptions' => $itemOptions, 'initial' => old('lines', []), 'showBatch' => true])

    <div class="card space-y-4 p-5">
        <div>
            <label class="label" for="notes">Catatan (opsional)</label>
            <textarea id="notes" name="notes" rows="2" class="input">{{ old('notes') }}</textarea>
        </div>
        <div class="flex justify-end gap-2">
            <a href="{{ route('tickets.index') }}" class="btn-secondary">Batal</a>
            <button class="btn-primary" onclick="return confirm('Keluarkan barang dan kurangi stok sekarang?')">Catat & Keluarkan Barang</button>
        </div>
    </div>
</form>
@endif
@endsection
