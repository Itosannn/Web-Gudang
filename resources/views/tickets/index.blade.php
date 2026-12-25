@extends('layouts.app')
@section('title', $mode === 'mine' ? 'Pengajuan Saya' : 'Antrean Tiket')
@section('heading', $mode === 'mine' ? 'Pengajuan Saya' : (auth()->user()->isGudang() ? 'Antrean Tiket Gudang' : 'Semua Tiket Permintaan'))

@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <x-back-button :href="route('dashboard')" label="Dashboard" />
    @if ($mode === 'mine')
        <div class="flex gap-2">
            <a href="{{ route('tickets.catalog') }}" class="btn-secondary btn-sm">Katalog</a>
            <a href="{{ route('tickets.create') }}" class="btn-primary btn-sm">+ Permintaan Baru</a>
        </div>
    @elseif (auth()->user()->isGudang())
        <a href="{{ route('tickets.walkin') }}" class="btn-primary btn-sm">+ Permintaan Langsung</a>
    @endif
</div>

<form method="GET" class="card mb-4 grid gap-3 p-4 sm:grid-cols-4">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari kode tiket…" class="input">
    <select name="status" class="input">
        <option value="">Semua status</option>
        @foreach (\App\Models\Ticket::STATUSES as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>@endforeach
    </select>
    @if ($mode === 'queue')
        <select name="unit_id" class="input">
            <option value="">Semua unit</option>
            @foreach ($units as $u)<option value="{{ $u->id }}" @selected(request('unit_id') == $u->id)>{{ $u->name }}</option>@endforeach
        </select>
    @else
        <div></div>
    @endif
    <div class="flex gap-2"><button class="btn-primary flex-1">Filter</button><a href="{{ url()->current() }}" class="btn-secondary">Reset</a></div>
</form>

<div class="card overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50"><tr>
            <th class="th">Kode</th><th class="th">Unit</th><th class="th">Pemohon</th><th class="th">Tanggal</th><th class="th">Jenis</th><th class="th">Status</th><th class="th"></th>
        </tr></thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($tickets as $t)
                <tr class="hover:bg-slate-50">
                    <td class="td font-medium">{{ $t->code }}</td>
                    <td class="td">{{ $t->unit->name }}</td>
                    <td class="td">{{ $t->requester->name }}</td>
                    <td class="td whitespace-nowrap">{{ $t->created_at->format('d M Y H:i') }}</td>
                    <td class="td">{{ $t->type === 'langsung' ? 'Langsung' : 'Permintaan' }}</td>
                    <td class="td"><x-status-badge :status="$t->status" /></td>
                    <td class="td text-right"><a href="{{ route('tickets.show', $t) }}" class="btn-secondary btn-sm">{{ $mode === 'queue' && $t->isPending() && auth()->user()->isGudang() ? 'Proses' : 'Detail' }}</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500">Tidak ada tiket.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $tickets->links() }}</div>
@endsection
