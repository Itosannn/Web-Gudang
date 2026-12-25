@extends('layouts.app')
@section('title', 'Penerimaan Barang')
@section('heading', 'Penerimaan Barang (Barang Masuk)')

@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <x-back-button :href="route('inventory.index')" label="Kembali ke Stok Barang" />
    <a href="{{ route('reports.movements', ['type' => 'in']) }}" class="btn-secondary btn-sm">Lihat Mutasi Barang Masuk</a>
</div>

@php
    $itemList = $items->map(fn ($i) => ['id' => $i->id, 'code' => $i->code, 'name' => $i->name, 'uom' => $i->uom, 'stock' => (int) $i->stock])->values();
    $oldLines = old('lines');
    $initial = $oldLines ?: ($selected ? [['mode' => 'existing', 'item_id' => (int) $selected, 'qty' => 1]] : []);
@endphp

<form method="POST" action="{{ route('inventory.receipts.store') }}" class="space-y-4"
      x-data="receiptEditor(@js($itemList), @js(array_values($initial)))">
    @csrf

    <div class="card grid gap-4 p-5 sm:grid-cols-2">
        <div><label class="label" for="reference">No. dokumen / supplier</label>
            <input id="reference" name="reference" value="{{ old('reference') }}" class="input" placeholder="mis. SBBK-001 / PBF Sehat"></div>
        <div><label class="label" for="notes">Catatan</label>
            <input id="notes" name="notes" value="{{ old('notes') }}" class="input" placeholder="opsional"></div>
    </div>

    <div class="card">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-4">
            <div><h3 class="font-semibold">Barang yang diterima</h3>
                <p class="text-xs text-slate-500">Tambahkan beberapa barang sekaligus. Pilih barang yang sudah ada, atau pilih “Barang baru” untuk menambahkannya ke daftar barang.</p></div>
            <div class="flex gap-2">
                <button type="button" class="btn-secondary btn-sm" @click="add('existing')">+ Barang yang ada</button>
                <button type="button" class="btn-primary btn-sm" @click="add('new')">+ Barang baru</button>
            </div>
        </div>

        <div class="divide-y divide-slate-100">
            <template x-for="(row, idx) in rows" :key="row.key">
                <div class="space-y-3 px-5 py-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-semibold text-slate-500" x-text="'#' + (idx + 1)"></span>
                            <input type="hidden" :name="`lines[${idx}][mode]`" :value="row.mode">
                            <span class="badge" :class="row.mode === 'new' ? 'bg-emerald-100 text-emerald-700 ring-emerald-200' : 'bg-slate-100 text-slate-600 ring-slate-200'"
                                  x-text="row.mode === 'new' ? 'Barang baru' : 'Barang yang ada'"></span>
                            <button type="button" class="text-xs text-emerald-700 hover:underline" @click="row.mode = (row.mode === 'new' ? 'existing' : 'new')"
                                    x-text="row.mode === 'new' ? 'ganti ke barang yang ada' : 'ganti ke barang baru'"></button>
                        </div>
                        <button type="button" class="btn-secondary btn-sm text-red-600" @click="remove(idx)" x-show="rows.length > 1">Hapus</button>
                    </div>

                    {{-- barang yang sudah ada --}}
                    <div x-show="row.mode === 'existing'" class="grid gap-3 sm:grid-cols-12">
                        <div class="sm:col-span-12">
                            <label class="label">Barang</label>
                            <select :name="`lines[${idx}][item_id]`" x-model="row.item_id" :disabled="row.mode !== 'existing'" class="input">
                                <option value="">— pilih barang —</option>
                                <template x-for="o in items" :key="o.id">
                                    <option :value="o.id" x-text="`${o.name} (${o.code})`" :selected="String(o.id) === String(row.item_id)"></option>
                                </template>
                            </select>
                            <p class="mt-1 text-xs text-slate-500" x-show="info(row)" x-text="info(row)"></p>
                        </div>
                    </div>

                    {{-- barang baru --}}
                    <div x-show="row.mode === 'new'" x-cloak class="grid gap-3 sm:grid-cols-12">
                        <div class="sm:col-span-5"><label class="label">Nama barang baru</label>
                            <input type="text" :name="`lines[${idx}][name]`" x-model="row.name" :disabled="row.mode !== 'new'" class="input" placeholder="mis. Ibuprofen 400 mg"></div>
                        <div class="sm:col-span-3"><label class="label">Kode (opsional)</label>
                            <input type="text" :name="`lines[${idx}][code]`" x-model="row.code" :disabled="row.mode !== 'new'" class="input" placeholder="otomatis bila kosong"></div>
                        <div class="sm:col-span-2"><label class="label">Kategori</label>
                            <input type="text" list="cats" :name="`lines[${idx}][category]`" x-model="row.category" :disabled="row.mode !== 'new'" class="input" placeholder="Obat"></div>
                        <div class="sm:col-span-1"><label class="label">Satuan</label>
                            <input type="text" :name="`lines[${idx}][uom]`" x-model="row.uom" :disabled="row.mode !== 'new'" class="input" placeholder="pcs"></div>
                        <div class="sm:col-span-1"><label class="label">Min</label>
                            <input type="number" min="0" :name="`lines[${idx}][min_stock]`" x-model="row.min_stock" :disabled="row.mode !== 'new'" class="input" placeholder="0"></div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-12">
                        <div class="sm:col-span-2"><label class="label">Jumlah diterima</label>
                            <input type="number" min="1" :name="`lines[${idx}][qty]`" x-model="row.qty" class="input" required></div>
                        <div class="sm:col-span-3"><label class="label">Harga satuan (Rp)</label>
                            <input type="number" min="0" step="any" :name="`lines[${idx}][unit_price]`" x-model="row.unit_price" class="input" placeholder="0"></div>
                        <div class="sm:col-span-3"><label class="label">No. batch</label>
                            <input type="text" :name="`lines[${idx}][batch_no]`" x-model="row.batch_no" class="input" placeholder="otomatis bila kosong"></div>
                        <div class="sm:col-span-2"><label class="label">Tgl. kedaluwarsa</label>
                            <input type="date" :name="`lines[${idx}][expiry_date]`" x-model="row.expiry_date" class="input"></div>
                        <div class="sm:col-span-2 sm:text-right"><div class="label">Subtotal</div>
                            <div class="py-2 text-sm font-semibold text-emerald-700" x-text="rp(subtotal(row))"></div></div>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <datalist id="cats">@foreach ($categories as $c)<option value="{{ $c }}">@endforeach</datalist>

    <div class="card flex items-center justify-between p-4">
        <span class="text-sm text-slate-500">Total nilai penerimaan</span>
        <span class="text-xl font-bold text-emerald-700" x-text="rp(total())"></span>
    </div>

    <div class="flex justify-end gap-2">
        <a href="{{ route('inventory.index') }}" class="btn-secondary">Batal</a>
        <button class="btn-primary">Simpan Penerimaan</button>
    </div>
</form>

<div class="card mt-6 overflow-x-auto">
    <div class="border-b border-slate-200 px-5 py-4"><h3 class="font-semibold">Riwayat penerimaan</h3></div>
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50"><tr><th class="th">Tanggal</th><th class="th">Barang</th><th class="th">Batch</th><th class="th">ED</th><th class="th text-right">Qty</th><th class="th text-right">Harga sat.</th><th class="th text-right">Nilai</th><th class="th">Referensi</th><th class="th">Petugas</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($history as $m)
                <tr>
                    <td class="td whitespace-nowrap">{{ $m->created_at->format('d M Y H:i') }}</td>
                    <td class="td"><a href="{{ route('inventory.card', $m->item) }}" class="font-medium hover:text-emerald-700">{{ $m->item->name }}</a></td>
                    <td class="td">{{ $m->batch?->batch_no ?? '—' }}</td>
                    <td class="td">{{ $m->batch?->expiry_date?->format('d M Y') ?? '—' }}</td>
                    <td class="td text-right font-semibold text-emerald-700">+{{ number_format($m->qty) }}</td>
                    <td class="td text-right">{{ \App\Support\Money::num($m->unit_price) }}</td>
                    <td class="td text-right">{{ \App\Support\Money::num($m->value()) }}</td>
                    <td class="td">{{ $m->reference ?? '—' }}</td>
                    <td class="td">{{ $m->user?->name ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="px-4 py-10 text-center text-sm text-slate-500">Belum ada penerimaan.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="border-t border-slate-100 p-4">{{ $history->links() }}</div>
</div>
@endsection

@push('scripts')
<script>
    function receiptEditor(items, initial) {
        let k = 0;
        const blank = (mode) => ({ key: ++k, mode: mode || 'existing', item_id: '', name: '', code: '', category: '', uom: '', min_stock: '', qty: 1, unit_price: '', batch_no: '', expiry_date: '' });
        const rows = (initial && initial.length ? initial : [null]).map(r => Object.assign(blank(r && r.mode), r || {}));
        return {
            items,
            rows,
            add(mode) { this.rows.push(blank(mode)); },
            remove(i) { this.rows.splice(i, 1); },
            subtotal(row) { return (Number(row.qty) || 0) * (Number(row.unit_price) || 0); },
            total() { return this.rows.reduce((a, r) => a + this.subtotal(r), 0); },
            rp(v) { return 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(v); },
            info(row) {
                const o = this.items.find(x => String(x.id) === String(row.item_id));
                return o ? `Stok saat ini: ${o.stock} ${o.uom}` : '';
            },
        };
    }
</script>
@endpush
