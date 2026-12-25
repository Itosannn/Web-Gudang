@extends('layouts.app')
@php $editing = $unit->exists; @endphp
@section('title', $editing ? 'Edit Unit' : 'Tambah Unit')
@section('heading', $editing ? 'Edit Unit' : 'Tambah Unit')

@section('content')
<div class="mb-4"><x-back-button :href="route('management.units')" label="Kembali ke Daftar Unit" /></div>

<form method="POST" action="{{ $editing ? route('management.units.update', $unit) : route('management.units.store') }}" class="mx-auto max-w-xl">
    @csrf
    @if ($editing) @method('PUT') @endif
    <div class="card space-y-4 p-5">
        <div><label class="label" for="name">Nama unit</label><input id="name" name="name" value="{{ old('name', $unit->name) }}" class="input" required></div>
        <div><label class="label" for="code">Kode (opsional)</label><input id="code" name="code" value="{{ old('code', $unit->code) }}" class="input"></div>
    </div>
    <div class="mt-4 flex justify-end gap-2">
        <a href="{{ route('management.units') }}" class="btn-secondary">Batal</a>
        <button class="btn-primary">{{ $editing ? 'Simpan Perubahan' : 'Simpan Unit' }}</button>
    </div>
</form>
@endsection
