@extends('layouts.app')
@php $editing = $item->exists; @endphp
@section('title', $editing ? 'Edit Barang' : 'Tambah Barang')
@section('heading', $editing ? 'Edit Barang' : 'Tambah Barang')

@section('content')
<div class="mb-4"><x-back-button :href="$editing ? route('inventory.show', $item) : route('inventory.index')" :label="$editing ? 'Kembali ke Detail Barang' : 'Kembali ke Stok Barang'" /></div>

<form method="POST" action="{{ $editing ? route('inventory.update', $item) : route('inventory.store') }}" class="mx-auto max-w-3xl space-y-4">
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="card grid gap-4 p-5 sm:grid-cols-2">
        <div><label class="label" for="code">Kode barang</label>
            <input id="code" name="code" value="{{ old('code', $item->code) }}" class="input" required></div>
        <div><label class="label" for="name">Nama barang</label>
            <input id="name" name="name" value="{{ old('name', $item->name) }}" class="input" required></div>
        <div><label class="label" for="category">Kategori</label>
            <input id="category" name="category" list="cats" value="{{ old('category', $item->category) }}" class="input" required>
            <datalist id="cats">@foreach ($categories as $c)<option value="{{ $c }}">@endforeach</datalist></div>
        <div><label class="label" for="uom">Satuan</label>
            <input id="uom" name="uom" value="{{ old('uom', $item->uom) }}" class="input" placeholder="tablet, pcs, box…" required></div>
        <div><label class="label" for="min_stock">Stok minimum</label>
            <input id="min_stock" type="number" min="0" name="min_stock" value="{{ old('min_stock', $item->min_stock) }}" class="input" required></div>
        <div class="sm:col-span-2"><label class="label" for="description">Keterangan</label>
            <textarea id="description" name="description" rows="2" class="input">{{ old('description', $item->description) }}</textarea></div>
    </div>

    @unless ($editing)
        <div class="card grid gap-4 p-5 sm:grid-cols-4">
            <div class="sm:col-span-4"><h3 class="font-semibold">Stok awal (opsional)</h3>
                <p class="text-xs text-slate-500">Bila diisi, dicatat sebagai penerimaan awal pada batch baru.</p></div>
            <div><label class="label" for="initial_stock">Jumlah</label>
                <input id="initial_stock" type="number" min="0" name="initial_stock" value="{{ old('initial_stock') }}" class="input"></div>
            <div><label class="label" for="unit_price">Harga satuan (Rp)</label>
                <input id="unit_price" type="number" min="0" step="any" name="unit_price" value="{{ old('unit_price') }}" class="input" placeholder="0"></div>
            <div><label class="label" for="batch_no">No. batch</label>
                <input id="batch_no" name="batch_no" value="{{ old('batch_no') }}" class="input" placeholder="otomatis bila kosong"></div>
            <div><label class="label" for="expiry_date">Tgl. kedaluwarsa</label>
                <input id="expiry_date" type="date" name="expiry_date" value="{{ old('expiry_date') }}" class="input"></div>
        </div>
    @else
        <div class="card overflow-x-auto" x-data="{ prices: @js($batches->mapWithKeys(fn ($b) => [$b->id => old('batches.'.$b->id.'.unit_price', (float) $b->unit_price)])->all()), qty: @js($batches->mapWithKeys(fn ($b) => [$b->id => (int) $b->qty])->all()),
            rp(v) { return 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(v || 0); } }">
            <div class="border-b border-slate-200 px-5 py-4">
                <h3 class="font-semibold">Harga satuan per batch</h3>
                <p class="text-xs text-slate-500">Ubah harga bila ada koreksi. Nilai persediaan dan pengeluaran berikutnya memakai harga baru; riwayat mutasi lama tidak berubah. Setiap perubahan dicatat di kartu stok sebagai “Ubah Harga”.</p>
            </div>
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50"><tr><th class="th">No. batch</th><th class="th">Kedaluwarsa</th><th class="th text-right">Qty</th><th class="th w-56">Harga satuan (Rp)</th><th class="th text-right">Nilai batch</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($batches as $b)
                        <tr>
                            <td class="td font-medium">{{ $b->batch_no }}</td>
                            <td class="td">{{ $b->expiry_date?->format('d M Y') ?? '—' }} @if ($b->isExpired())<span class="badge bg-red-100 text-red-700 ring-red-200">Kedaluwarsa</span>@endif</td>
                            <td class="td text-right">{{ number_format($b->qty) }}</td>
                            <td class="td"><input type="number" min="0" step="any" name="batches[{{ $b->id }}][unit_price]" x-model.number="prices[{{ $b->id }}]" class="input"></td>
                            <td class="td text-right font-medium" x-text="rp(prices[{{ $b->id }}] * qty[{{ $b->id }}])"></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-sm text-slate-500">Belum ada batch dengan stok. Harga diisi saat Penerimaan Barang.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="text-xs text-slate-500">Jumlah stok tidak diubah dari sini. Gunakan Penerimaan Barang atau Stok Opname agar tercatat di kartu stok.</p>
    @endunless

    <div class="flex justify-end gap-2">
        <a href="{{ $editing ? route('inventory.show', $item) : route('inventory.index') }}" class="btn-secondary">Batal</a>
        <button class="btn-primary">{{ $editing ? 'Simpan Perubahan' : 'Simpan Barang' }}</button>
    </div>
</form>
@endsection
