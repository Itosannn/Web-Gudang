<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · SIM Gudang Puskesmas Halmahera</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    <style>[x-cloak]{display:none !important}</style>
@verbatim
    <style type="text/tailwindcss">
        @layer components {
            .card { @apply bg-white rounded-xl border border-slate-200 shadow-sm; }
            .btn { @apply inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-offset-1; }
            .btn-primary { @apply btn bg-emerald-600 text-white hover:bg-emerald-700 focus:ring-emerald-500; }
            .btn-secondary { @apply btn bg-white text-slate-700 border border-slate-300 hover:bg-slate-50 focus:ring-slate-300; }
            .btn-danger { @apply btn bg-red-600 text-white hover:bg-red-700 focus:ring-red-500; }
            .btn-sm { @apply px-3 py-1.5 text-xs; }
            .input { @apply block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500 disabled:bg-slate-100; }
            .label { @apply mb-1 block text-sm font-medium text-slate-700; }
            .th { @apply px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 whitespace-nowrap; }
            .td { @apply px-4 py-3 text-sm text-slate-700; }
            .badge { @apply inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset; }
        }
    </style>
@endverbatim
</head>
@php
    $u = auth()->user();
    $is = fn (...$p) => request()->routeIs(...$p);

    $nav = [];
    if ($u->isPoli()) {
        $nav[] = ['Dashboard', route('dashboard'), $is('dashboard')];
        $nav[] = ['Katalog Barang', route('tickets.catalog'), $is('tickets.catalog')];
        $nav[] = ['Buat Permintaan', route('tickets.create'), $is('tickets.create')];
        $nav[] = ['Pengajuan Saya', route('my-tickets'), $is('my-tickets', 'tickets.show', 'tickets.success'), null];
    } elseif ($u->isGudang()) {
        $pending = \App\Models\Ticket::where('status', 'Menunggu')->count();
        $expiredCount = \App\Models\Batch::where('qty', '>', 0)->where('expiry_date', '<', today())->count();
        $nav[] = ['Dashboard', route('dashboard'), $is('dashboard')];
        $nav[] = ['Antrean Tiket', route('tickets.index'), $is('tickets.index', 'tickets.show'), $pending];
        $nav[] = ['Permintaan Langsung', route('tickets.walkin'), $is('tickets.walkin')];
        $nav[] = ['@Persediaan'];
        $nav[] = ['Stok Barang', route('inventory.index'), $is('inventory.*') && ! $is('inventory.receipts*', 'inventory.expired*')];
        $nav[] = ['Penerimaan Barang', route('inventory.receipts'), $is('inventory.receipts*')];
        $nav[] = ['Barang Kedaluwarsa', route('inventory.expired'), $is('inventory.expired*'), $expiredCount];
        $nav[] = ['Stok Opname', route('opname.index'), $is('opname.*')];
        $nav[] = ['@Laporan'];
        $nav[] = ['Monitoring Stok', route('reports.monitoring'), $is('reports.monitoring')];
        $nav[] = ['Mutasi Barang', route('reports.movements'), $is('reports.movements')];
        $nav[] = ['Pemakaian Unit', route('reports.usage'), $is('reports.usage')];
        $nav[] = ['Laporan Keuangan', route('reports.finance'), $is('reports.finance*')];
    } else {
        $nav[] = ['Dashboard', route('dashboard'), $is('dashboard')];
        $nav[] = ['Semua Tiket', route('tickets.index'), $is('tickets.index', 'tickets.show')];
        $nav[] = ['Stok Barang', route('inventory.index'), $is('inventory.*') && ! $is('inventory.expired*')];
        $nav[] = ['Barang Kedaluwarsa', route('inventory.expired'), $is('inventory.expired*')];
        $nav[] = ['@Laporan'];
        $nav[] = ['Monitoring Stok', route('reports.monitoring'), $is('reports.monitoring')];
        $nav[] = ['Mutasi Barang', route('reports.movements'), $is('reports.movements')];
        $nav[] = ['Pemakaian Unit', route('reports.usage'), $is('reports.usage')];
        $nav[] = ['Laporan Keuangan', route('reports.finance'), $is('reports.finance*')];
        $nav[] = ['@Administrasi'];
        $nav[] = ['Pengguna', route('management.users'), $is('management.users*')];
        $nav[] = ['Unit / Poli', route('management.units'), $is('management.units*')];
    }
@endphp
<body class="h-full font-sans text-slate-800 antialiased" x-data="{ sidebar: false }">

    <div x-show="sidebar" x-cloak class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden" @click="sidebar = false"></div>

    <aside class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-slate-900 text-slate-300 transition-transform duration-200 lg:translate-x-0"
           :class="sidebar ? 'translate-x-0' : '-translate-x-full'">
        <div class="flex h-16 items-center gap-3 border-b border-slate-800 px-5">
            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-500 text-lg font-bold text-white">+</div>
            <div class="leading-tight">
                <div class="text-sm font-semibold text-white">SIM Gudang</div>
                <div class="text-xs text-slate-400">Puskesmas Halmahera</div>
            </div>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
            @foreach ($nav as $m)
                @if (str_starts_with($m[0], '@'))
                    <div class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ substr($m[0], 1) }}</div>
                @else
                    <a href="{{ $m[1] }}"
                       class="flex items-center justify-between rounded-lg border-l-4 px-3 py-2 text-sm font-medium transition
                              {{ $m[2] ? 'border-emerald-400 bg-slate-800 text-white' : 'border-transparent hover:bg-slate-800/60 hover:text-white' }}"
                       @if ($m[2]) aria-current="page" @endif>
                        <span>{{ $m[0] }}</span>
                        @if (! empty($m[3]))
                            <span class="rounded-full bg-amber-400 px-2 py-0.5 text-xs font-semibold text-slate-900">{{ $m[3] }}</span>
                        @endif
                    </a>
                @endif
            @endforeach
        </nav>

        <div class="border-t border-slate-800 p-4">
            <div class="truncate text-sm font-medium text-white">{{ $u->name }}</div>
            <div class="truncate text-xs text-slate-400">{{ $u->roleLabel() }}@if ($u->unit) · {{ $u->unit->name }}@endif</div>
            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button class="w-full rounded-lg bg-slate-800 px-3 py-2 text-sm font-medium text-slate-200 hover:bg-slate-700">Keluar</button>
            </form>
        </div>
    </aside>

    <div class="lg:pl-64">
        <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-6">
            <button class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" @click="sidebar = true" aria-label="Buka menu">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <h1 class="truncate text-lg font-semibold text-slate-800">@yield('heading', 'Dashboard')</h1>
            <div class="ml-auto hidden text-right text-xs text-slate-500 sm:block">{{ now()->translatedFormat('l, d F Y') }}</div>
        </header>

        <main class="mx-auto max-w-7xl p-4 sm:p-6">
            @if (session('success'))
                <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" x-data="{ show: true }" x-show="show">
                    <div class="flex items-start justify-between gap-3"><span>{{ session('success') }}</span>
                        <button @click="show = false" class="text-emerald-600 hover:text-emerald-800">&times;</button></div>
                </div>
            @endif
            @if ($errors->any())
                <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <div class="mb-1 font-semibold">Terdapat kesalahan:</div>
                    <ul class="list-disc space-y-0.5 pl-5">
                        @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>
</html>
