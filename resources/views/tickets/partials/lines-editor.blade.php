{{-- Editor baris barang (Alpine). Variabel: $itemOptions, $initial (array of [item_id, batch_id, qty]), $showBatch (bool) --}}
<div x-data="linesEditor(@js($itemOptions), @js(array_values($initial)), @js((bool) $showBatch))" class="card">
    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
        <div><h3 class="font-semibold">Daftar barang</h3>
            @if ($showBatch)<p class="text-xs text-slate-500">Pilih batch tertentu (lihat harga & kedaluwarsa) atau biarkan “Otomatis” agar batch kedaluwarsa terdekat dikeluarkan lebih dulu. Barang yang sama dapat ditambah lagi dengan batch lain.</p>@endif</div>
        <button type="button" class="btn-secondary btn-sm" @click="add()">+ Tambah barang</button>
    </div>
    <div class="divide-y divide-slate-100">
        <template x-for="(row, idx) in rows" :key="row.key">
            <div class="grid gap-3 px-5 py-4 sm:grid-cols-12 sm:items-start">
                <div :class="showBatch ? 'sm:col-span-4' : 'sm:col-span-7'">
                    <label class="label">Barang</label>
                    <select :name="`lines[${idx}][item_id]`" x-model="row.item_id" @change="row.batch_id = ''" class="input">
                        <option value="">— pilih barang —</option>
                        <template x-for="o in options" :key="o.id">
                            <option :value="o.id" x-text="`${o.name} (${o.code})`" :selected="String(o.id) === String(row.item_id)"></option>
                        </template>
                    </select>
                </div>

                <div class="sm:col-span-5" x-show="showBatch" x-cloak>
                    <label class="label">Batch &amp; harga</label>
                    <select :name="`lines[${idx}][batch_id]`" x-model="row.batch_id" :disabled="!showBatch" class="input">
                        <option value="">Otomatis (kedaluwarsa terdekat dulu)</option>
                        <template x-for="b in batches(row)" :key="b.id">
                            <option :value="b.id" x-text="`${b.batch_no} · ED ${b.expiry} · ${b.price_fmt} · sisa ${b.qty}`" :selected="String(b.id) === String(row.batch_id)"></option>
                        </template>
                    </select>
                    <p class="mt-1 text-xs text-slate-500" x-text="info(row)"></p>
                </div>
                <div class="sm:col-span-12 -mt-2 text-xs text-slate-500" x-show="!showBatch && info(row)" x-text="info(row)"></div>

                <div class="sm:col-span-2">
                    <label class="label">Jumlah</label>
                    <input type="number" min="1" :max="max(row)" :name="`lines[${idx}][qty]`" x-model.number="row.qty" class="input">
                </div>
                <div class="sm:col-span-1 sm:pt-6 sm:text-right">
                    <button type="button" class="btn-secondary btn-sm text-red-600" @click="remove(idx)" x-show="rows.length > 1" title="Hapus baris">✕</button>
                </div>
            </div>
        </template>
    </div>
</div>

@push('scripts')
<script>
    function linesEditor(options, initial, showBatch) {
        let k = 0;
        const mk = (r) => ({ key: ++k, item_id: r ? r.item_id : '', batch_id: r && r.batch_id ? r.batch_id : '', qty: r ? r.qty : 1 });
        return {
            options, showBatch,
            rows: (initial && initial.length ? initial : [null]).map(mk),
            item(row) { return this.options.find(o => String(o.id) === String(row.item_id)); },
            batches(row) { const o = this.item(row); return o ? o.batches : []; },
            batch(row) { return this.batches(row).find(b => String(b.id) === String(row.batch_id)); },
            max(row) { const b = this.batch(row); if (b) return b.qty; const o = this.item(row); return o ? o.available : null; },
            info(row) {
                const o = this.item(row); if (!o) return '';
                const b = this.batch(row);
                if (b) return `Harga satuan ${b.price_fmt} · kedaluwarsa ${b.expiry} · sisa ${b.qty} ${o.uom}`;
                return this.showBatch ? `Otomatis (FEFO). Tersedia total: ${o.available} ${o.uom}` : `Tersedia: ${o.available} ${o.uom}`;
            },
            add() { this.rows.push(mk(null)); },
            remove(i) { this.rows.splice(i, 1); },
        };
    }
</script>
@endpush
