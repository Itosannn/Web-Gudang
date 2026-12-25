@extends('layouts.app')
@php $editing = $user->exists; @endphp
@section('title', $editing ? 'Edit Pengguna' : 'Tambah Pengguna')
@section('heading', $editing ? 'Edit Pengguna' : 'Tambah Pengguna')

@section('content')
<div class="mb-4"><x-back-button :href="route('management.users')" label="Kembali ke Daftar Pengguna" /></div>

<form method="POST" action="{{ $editing ? route('management.users.update', $user) : route('management.users.store') }}" class="mx-auto max-w-2xl" x-data="{ role: '{{ old('role', $user->role) }}' }">
    @csrf
    @if ($editing) @method('PUT') @endif
    <div class="card grid gap-4 p-5 sm:grid-cols-2">
        <div><label class="label" for="name">Nama</label><input id="name" name="name" value="{{ old('name', $user->name) }}" class="input" required></div>
        <div><label class="label" for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" class="input" required></div>
        <div><label class="label" for="role">Role</label>
            <select id="role" name="role" x-model="role" class="input" required>
                @foreach (\App\Models\User::ROLES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
            </select></div>
        <div x-show="role === 'poli'" x-cloak><label class="label" for="unit_id">Unit / Poli</label>
            <select id="unit_id" name="unit_id" class="input" :disabled="role !== 'poli'">
                <option value="">— pilih unit —</option>
                @foreach ($units as $u)<option value="{{ $u->id }}" @selected(old('unit_id', $user->unit_id) == $u->id)>{{ $u->name }}</option>@endforeach
            </select></div>
        <div><label class="label" for="password">Password {{ $editing ? '(kosongkan bila tidak diubah)' : '' }}</label>
            <input id="password" type="password" name="password" class="input" autocomplete="new-password" {{ $editing ? '' : 'required' }}></div>
        <div><label class="label" for="password_confirmation">Konfirmasi password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" class="input" autocomplete="new-password"></div>
        <div class="sm:col-span-2">
            <input type="hidden" name="is_active" value="0">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" class="rounded border-slate-300 text-emerald-600" @checked(old('is_active', $user->is_active ?? true))> Akun aktif</label>
        </div>
    </div>
    <div class="mt-4 flex justify-end gap-2">
        <a href="{{ route('management.users') }}" class="btn-secondary">Batal</a>
        <button class="btn-primary">{{ $editing ? 'Simpan Perubahan' : 'Simpan Pengguna' }}</button>
    </div>
</form>
@endsection
