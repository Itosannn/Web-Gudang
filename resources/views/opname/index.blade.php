@extends('layouts.app')
@section('title', 'Stok Opname')
@section('heading', 'Stok Opname')

@section('content')
<div class="mb-4"><x-back-button :href="route('dashboard')" label="Dashboard" /></div>

<form method="GET" class="card mb-4 flex flex-wrap gap-3 p-4">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama / kode…" class="input max-w-xs">
    <button class="btn-primary">Cari</button><a href="{{ route('opname.index') }}" class="btn-secondary">Reset</a>
</form>

<form method="POST" action="{{ route('opname.store') }}">
    @csrf
    <div class="card overflow-x-auto">
        <div class="border-b border-slate-200 px-5 py-4">
            <h3 class="font-semibold">Hitung fisik per batch</h3>
            <p class="text-xs text-slate-500">Isi jumlah fisik hasil hitung. Selisih otomatis dicatat sebagai mutasi “Opname” dan stok disesuaikan. Hanya halaman yang tampil yang disimpan.</p>
        </div>
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50"><tr><th class="th">Barang</th><th class="th">Batch</th><th class="th">ED</th><th class="th text-right">Sistem</th><th class="th w-36">Fisik</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($items as $item)
                    @foreach ($item->batches as $b)
                        <tr class="hover:bg-slate-50">
                            @if ($loop->first)
                                <td class="td align-top" rowspan="{{ $item->batches->count() }}"><div class="font-medium">{{ $item->name }}</div><div class="text-xs text-slate-500">{{ $item->code }} · {{ $item->uom }}</div></td>
                            @endif
                            <td class="td">{{ $b->batch_no }}</td>
                            <td class="td">{{ $b->expiry_date?->format('d M Y') ?? '—' }}</td>
                            <td class="td text-right">{{ number_format($b->qty) }}</td>
                            <td class="td"><input type="number" min="0" name="physical[{{ $b->id }}]" value="{{ old("physical.{$b->id}", $b->qty) }}" class="input"></td>
                        </tr>
                    @endforeach
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500">Tidak ada batch dengan stok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($items->count())
        <div class="card mt-4 p-5">
            <label class="label" for="notes">Catatan opname (opsional)</label>
            <textarea id="notes" name="notes" rows="2" class="input" placeholder="Mis. opname bulanan Desember">{{ old('notes') }}</textarea>
            <div class="mt-4 flex justify-end"><button class="btn-primary" onclick="return confirm('Simpan hasil opname? Stok akan disesuaikan dengan jumlah fisik.')">Simpan Hasil Opname</button></div>
        </div>
    @endif
</form>
<div class="mt-4">{{ $items->links() }}</div>

<div class="card mt-6 overflow-x-auto">
    <div class="border-b border-slate-200 px-5 py-4"><h3 class="font-semibold">Koreksi opname terakhir</h3></div>
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50"><tr><th class="th">Tanggal</th><th class="th">Barang</th><th class="th">Batch</th><th class="th text-right">Selisih</th><th class="th">Petugas</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($history as $m)
                <tr>
                    <td class="td whitespace-nowrap">{{ $m->created_at->format('d M Y H:i') }}</td>
                    <td class="td">{{ $m->item->name }}</td>
                    <td class="td">{{ $m->batch?->batch_no ?? '—' }}</td>
                    <td class="td text-right font-semibold {{ $m->qty < 0 ? 'text-red-600' : 'text-emerald-700' }}">{{ $m->qty > 0 ? '+' : '' }}{{ $m->qty }}</td>
                    <td class="td">{{ $m->user?->name ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada koreksi opname.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
