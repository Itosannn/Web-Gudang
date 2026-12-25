@extends('layouts.app')
@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@section('content')
@php $user = auth()->user(); @endphp

<div class="mb-6">
    <h2 class="text-xl font-semibold text-slate-800">Selamat datang, {{ $user->name }}</h2>
    <p class="text-sm text-slate-500">{{ $user->roleLabel() }}@if ($user->unit) · {{ $user->unit->name }}@endif</p>
</div>

@if ($user->isPoli())
    {{-- ================= POLI ================= --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ([['Menunggu','amber'],['Selesai','emerald'],['Selesai Sebagian','sky'],['Ditolak','red']] as [$s,$c])
            <a href="{{ route('my-tickets', ['status' => $s]) }}" class="card p-4 transition hover:shadow-md">
                <div class="text-sm text-slate-500">{{ $s }}</div>
                <div class="mt-1 text-3xl font-bold text-{{ $c }}-600">{{ $counts[$s] }}</div>
            </a>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <h3 class="font-semibold">Tiket terbaru saya</h3>
                <a href="{{ route('my-tickets') }}" class="text-sm text-emerald-600 hover:underline">Lihat semua</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($recent as $t)
                    <a href="{{ route('tickets.show', $t) }}" class="flex items-center justify-between px-5 py-3 hover:bg-slate-50">
                        <div><div class="text-sm font-medium">{{ $t->code }}</div><div class="text-xs text-slate-500">{{ $t->created_at->format('d M Y H:i') }}</div></div>
                        <x-status-badge :status="$t->status" />
                    </a>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-slate-500">Belum ada tiket. Mulai dengan membuat permintaan barang.</p>
                @endforelse
            </div>
        </div>
        <div class="card p-5">
            <h3 class="font-semibold">Aksi cepat</h3>
            <div class="mt-4 space-y-2">
                <a href="{{ route('tickets.catalog') }}" class="btn-secondary w-full">Lihat Katalog Barang</a>
                <a href="{{ route('tickets.create') }}" class="btn-primary w-full">Buat Permintaan Baru</a>
            </div>
        </div>
    </div>

@else
    {{-- ================= GUDANG & MANAJEMEN ================= --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <a href="{{ route('reports.finance') }}" class="card col-span-2 bg-emerald-50 p-4 hover:shadow-md"><div class="text-xs text-slate-500">Nilai persediaan saat ini</div><div class="mt-1 text-3xl font-bold text-emerald-700">{{ \App\Support\Money::rp($stats['value']) }}</div></a>
        <a href="{{ route('tickets.index', ['status' => 'Menunggu']) }}" class="card p-4 hover:shadow-md"><div class="text-xs text-slate-500">Tiket menunggu</div><div class="mt-1 text-3xl font-bold text-amber-600">{{ $stats['pending'] }}</div></a>
        <a href="{{ route('inventory.index') }}" class="card p-4 hover:shadow-md"><div class="text-xs text-slate-500">Jenis barang</div><div class="mt-1 text-3xl font-bold text-slate-800">{{ $stats['items'] }}</div></a>
        <a href="{{ route('reports.monitoring', ['status' => 'low']) }}" class="card p-4 hover:shadow-md"><div class="text-xs text-slate-500">Stok menipis</div><div class="mt-1 text-3xl font-bold text-amber-600">{{ $stats['low'] }}</div></a>
        <a href="{{ route('reports.monitoring', ['status' => 'empty']) }}" class="card p-4 hover:shadow-md"><div class="text-xs text-slate-500">Stok habis</div><div class="mt-1 text-3xl font-bold text-red-600">{{ $stats['empty'] }}</div></a>
        <a href="{{ route('reports.monitoring', ['status' => 'expiring']) }}" class="card p-4 hover:shadow-md"><div class="text-xs text-slate-500">Batch &lt; 90 hari ED</div><div class="mt-1 text-3xl font-bold text-orange-600">{{ $stats['expiring'] }}</div></a>
        <a href="{{ route('inventory.expired') }}" class="card p-4 hover:shadow-md"><div class="text-xs text-slate-500">Batch kedaluwarsa</div><div class="mt-1 text-3xl font-bold text-red-600">{{ $stats['expired'] }}</div></a>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="card">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <h3 class="font-semibold">Tiket menunggu diproses</h3>
                <a href="{{ route('tickets.index') }}" class="text-sm text-emerald-600 hover:underline">Antrean</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($pendingTickets as $t)
                    <a href="{{ route('tickets.show', $t) }}" class="flex items-center justify-between px-5 py-3 hover:bg-slate-50">
                        <div><div class="text-sm font-medium">{{ $t->code }}</div>
                            <div class="text-xs text-slate-500">{{ $t->unit->name }} · {{ $t->requester->name }} · {{ $t->created_at->diffForHumans() }}</div></div>
                        <x-status-badge :status="$t->status" />
                    </a>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-slate-500">Tidak ada tiket menunggu.</p>
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <h3 class="font-semibold">Perlu perhatian stok</h3>
                <a href="{{ route('reports.monitoring') }}" class="text-sm text-emerald-600 hover:underline">Monitoring</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($lowItems as $i)
                    <a href="{{ route('inventory.show', $i) }}" class="flex items-center justify-between px-5 py-3 hover:bg-slate-50">
                        <div><div class="text-sm font-medium">{{ $i->name }}</div><div class="text-xs text-slate-500">{{ $i->code }} · min {{ $i->min_stock }} {{ $i->uom }}</div></div>
                        <div class="text-right"><div class="text-sm font-semibold">{{ number_format($i->stock) }} {{ $i->uom }}</div>
                            <span class="badge {{ $i->statusClasses() }}">{{ $i->statusLabel() }}</span></div>
                    </a>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-slate-500">Semua stok dalam kondisi aman.</p>
                @endforelse
            </div>
        </div>
    </div>

    @if ($user->isManajemen())
        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <div class="card p-5">
                <h3 class="font-semibold">Ringkasan tiket</h3>
                <dl class="mt-3 space-y-2 text-sm">
                    @foreach ($byStatus as $s => $n)
                        <div class="flex items-center justify-between"><dt><x-status-badge :status="$s" /></dt><dd class="font-semibold">{{ $n }}</dd></div>
                    @endforeach
                </dl>
                <div class="mt-4 grid grid-cols-2 gap-3 border-t border-slate-100 pt-4 text-center">
                    <a href="{{ route('management.users') }}" class="rounded-lg bg-slate-50 p-3 hover:bg-slate-100"><div class="text-2xl font-bold">{{ $userCount }}</div><div class="text-xs text-slate-500">Pengguna</div></a>
                    <a href="{{ route('management.units') }}" class="rounded-lg bg-slate-50 p-3 hover:bg-slate-100"><div class="text-2xl font-bold">{{ $unitCount }}</div><div class="text-xs text-slate-500">Unit</div></a>
                </div>
            </div>
            <div class="card lg:col-span-2">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <h3 class="font-semibold">Mutasi stok terbaru</h3>
                    <a href="{{ route('reports.movements') }}" class="text-sm text-emerald-600 hover:underline">Semua mutasi</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($recentMovements as $m)
                        <div class="flex items-center justify-between px-5 py-3">
                            <div><div class="text-sm font-medium">{{ $m->item->name }}</div>
                                <div class="text-xs text-slate-500">{{ $m->created_at->format('d M H:i') }} · {{ $m->user?->name ?? '-' }}</div></div>
                            <div class="text-right"><span class="badge {{ $m->typeClasses() }}">{{ $m->typeLabel() }}</span>
                                <div class="mt-0.5 text-sm font-semibold">{{ $m->qty > 0 ? '+' : '' }}{{ $m->qty }}</div></div>
                        </div>
                    @empty
                        <p class="px-5 py-8 text-center text-sm text-slate-500">Belum ada mutasi.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @else
        <div class="mt-6 grid gap-4 sm:grid-cols-3">
            <a href="{{ route('inventory.receipts') }}" class="btn-primary">Catat Penerimaan Barang</a>
            <a href="{{ route('tickets.walkin') }}" class="btn-secondary">Permintaan Langsung</a>
            <a href="{{ route('opname.index') }}" class="btn-secondary">Stok Opname</a>
        </div>
        <p class="mt-3 text-xs text-slate-500">Tiket diselesaikan hari ini: {{ $doneToday }}</p>
    @endif
@endif
@endsection
