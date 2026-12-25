<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Item;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InventoryController extends Controller
{
    public function __construct(private StockService $stock)
    {
    }

    public function index(Request $request)
    {
        $items = Item::withAvailable()->withStockValue()
            ->search($request->q)
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->category))
            ->when($request->status === 'empty', fn ($q) => $q->where('stock', '<=', 0))
            ->when($request->status === 'low', fn ($q) => $q->where('stock', '>', 0)->whereColumn('stock', '<=', 'min_stock'))
            ->when($request->status === 'ok', fn ($q) => $q->whereColumn('stock', '>', 'min_stock'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('inventory.index', [
            'items' => $items,
            'categories' => $this->categories(),
        ]);
    }

    public function create()
    {
        return view('inventory.form', ['item' => new Item(['min_stock' => 0]), 'categories' => $this->categories()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:40|unique:items,code',
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:80',
            'uom' => 'required|string|max:30',
            'min_stock' => 'required|integer|min:0',
            'description' => 'nullable|string|max:1000',
            'initial_stock' => 'nullable|integer|min:0',
            'unit_price' => 'nullable|numeric|min:0',
            'batch_no' => 'nullable|string|max:60',
            'expiry_date' => 'nullable|date|after:today',
        ]);

        $item = DB::transaction(function () use ($data) {
            $item = Item::create([
                'code' => $data['code'],
                'name' => $data['name'],
                'category' => $data['category'],
                'uom' => $data['uom'],
                'min_stock' => $data['min_stock'],
                'description' => $data['description'] ?? null,
                'stock' => 0,
            ]);

            if (! empty($data['initial_stock'])) {
                $this->stock->receive(
                    $item->id, (int) $data['initial_stock'], $data['batch_no'] ?? null,
                    $data['expiry_date'] ?? null, auth()->id(), 'Stok awal', 'STOK-AWAL', (float) ($data['unit_price'] ?? 0)
                );
            }

            return $item;
        });

        return redirect()->route('inventory.show', $item)->with('success', 'Barang berhasil ditambahkan.');
    }

    public function edit(Item $item)
    {
        return view('inventory.form', [
            'item' => $item,
            'categories' => $this->categories(),
            'batches' => $item->batches()->where('qty', '>', 0)->orderByRaw('expiry_date is null')->orderBy('expiry_date')->orderBy('id')->get(),
        ]);
    }

    public function update(Request $request, Item $item)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', Rule::unique('items', 'code')->ignore($item->id)],
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:80',
            'uom' => 'required|string|max:30',
            'min_stock' => 'required|integer|min:0',
            'description' => 'nullable|string|max:1000',
            'batches' => 'nullable|array',
            'batches.*.unit_price' => 'required|numeric|min:0',
        ], [
            'batches.*.unit_price.required' => 'Harga satuan batch wajib diisi.',
            'batches.*.unit_price.numeric' => 'Harga satuan batch harus berupa angka.',
            'batches.*.unit_price.min' => 'Harga satuan batch tidak boleh negatif.',
        ]);

        $repriced = 0;
        DB::transaction(function () use ($data, $item, &$repriced) {
            $item->update(collect($data)->except('batches')->all());

            foreach ($data['batches'] ?? [] as $batchId => $row) {
                if ($this->stock->updateBatchPrice((int) $batchId, $item->id, (float) $row['unit_price'], auth()->id())) {
                    $repriced++;
                }
            }
        });

        $msg = 'Data barang diperbarui.'.($repriced ? " Harga {$repriced} batch diubah dan dicatat di kartu stok." : '');

        return redirect()->route('inventory.show', $item)->with('success', $msg);
    }

    public function show(Item $item)
    {
        $available = $this->stock->available($item->id);

        return view('inventory.show', [
            'item' => $item,
            'available' => $available,
            'stockValue' => (float) Batch::where('item_id', $item->id)->where('qty', '>', 0)->sum(DB::raw('qty * unit_price')),
            'batches' => $item->batches()->orderByRaw('expiry_date is null')->orderBy('expiry_date')->get(),
            'movements' => $item->movements()->with(['user', 'ticket'])->latest('id')->limit(8)->get(),
        ]);
    }

    /** Kartu stok: seluruh mutasi satu barang beserta saldo berjalan. */
    public function card(Request $request, Item $item)
    {
        $movements = $item->movements()
            ->with(['user', 'batch', 'ticket'])
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->to))
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        return view('inventory.card', compact('item', 'movements'));
    }

    // ---- Penerimaan barang -------------------------------------------------

    public function receipts(Request $request)
    {
        return view('inventory.receipts', [
            'items' => Item::orderBy('name')->get(['id', 'code', 'name', 'uom', 'stock']),
            'categories' => $this->categories(),
            'selected' => $request->query('item_id'),
            'history' => StockMovement::with(['item', 'batch', 'user'])
                ->where('type', StockMovement::TYPE_IN)
                ->latest('id')
                ->paginate(10),
        ]);
    }

    /**
     * Barang masuk: satu dokumen penerimaan bisa memuat banyak baris.
     * Tiap baris = barang yang sudah ada (mode "existing") ATAU barang baru (mode "new")
     * yang otomatis dibuat di master barang.
     */
    public function receiptsStore(Request $request)
    {
        $request->merge(['lines' => array_values((array) $request->input('lines', []))]);

        $data = $request->validate([
            'reference' => 'nullable|string|max:80',
            'notes' => 'nullable|string|max:500',
            'lines' => 'required|array|min:1',
            'lines.*.mode' => 'required|in:existing,new',
            'lines.*.item_id' => 'required_if:lines.*.mode,existing|nullable|integer|exists:items,id',
            'lines.*.name' => 'required_if:lines.*.mode,new|nullable|string|max:255',
            'lines.*.code' => 'nullable|string|max:40|unique:items,code',
            'lines.*.category' => 'nullable|string|max:80',
            'lines.*.uom' => 'nullable|string|max:30',
            'lines.*.min_stock' => 'nullable|integer|min:0',
            'lines.*.qty' => 'required|integer|min:1',
            'lines.*.unit_price' => 'nullable|numeric|min:0',
            'lines.*.batch_no' => 'nullable|string|max:60',
            'lines.*.expiry_date' => 'nullable|date|after:today',
        ], [
            'lines.required' => 'Tambahkan minimal satu barang.',
            'lines.min' => 'Tambahkan minimal satu barang.',
            'lines.*.item_id.required_if' => 'Pilih barang pada baris penerimaan.',
            'lines.*.name.required_if' => 'Nama barang baru wajib diisi.',
            'lines.*.code.unique' => 'Kode barang baru sudah dipakai barang lain.',
        ]);

        $created = 0;
        $received = 0;

        DB::transaction(function () use ($data, &$created, &$received) {
            $newByName = [];   // nama (lowercase) => item_id, agar baris baru ber-nama sama tidak dobel
            $usedCodes = [];

            foreach ($data['lines'] as $line) {
                if ($line['mode'] === 'new') {
                    $name = trim($line['name']);
                    $key = mb_strtolower($name);

                    if (! isset($newByName[$key])) {
                        if (Item::whereRaw('lower(name) = ?', [$key])->exists()) {
                            throw ValidationException::withMessages([
                                'lines' => "Barang \"{$name}\" sudah ada di daftar. Pilih dari barang yang sudah ada.",
                            ]);
                        }

                        $code = trim((string) ($line['code'] ?? ''));
                        if ($code !== '' && in_array($code, $usedCodes, true)) {
                            throw ValidationException::withMessages(['lines' => "Kode {$code} dipakai lebih dari satu barang baru."]);
                        }
                        if ($code === '') {
                            $n = ((int) Item::max('id')) + 1;
                            do {
                                $code = 'BRG-'.str_pad((string) $n++, 4, '0', STR_PAD_LEFT);
                            } while (Item::where('code', $code)->exists() || in_array($code, $usedCodes, true));
                        }
                        $usedCodes[] = $code;

                        $item = Item::create([
                            'code' => $code,
                            'name' => $name,
                            'category' => trim((string) ($line['category'] ?? '')) ?: 'Umum',
                            'uom' => trim((string) ($line['uom'] ?? '')) ?: 'pcs',
                            'min_stock' => (int) ($line['min_stock'] ?? 0),
                            'stock' => 0,
                        ]);
                        $newByName[$key] = $item->id;
                        $created++;
                    }
                    $itemId = $newByName[$key];
                } else {
                    $itemId = (int) $line['item_id'];
                }

                $this->stock->receive(
                    $itemId, (int) $line['qty'], $line['batch_no'] ?? null, $line['expiry_date'] ?? null,
                    auth()->id(), $data['notes'] ?? null, ($data['reference'] ?? null) ?: 'PENERIMAAN',
                    (float) ($line['unit_price'] ?? 0)
                );
                $received++;
            }
        });

        $msg = "Penerimaan dicatat: {$received} baris barang masuk";
        if ($created) {
            $msg .= " ({$created} barang baru ditambahkan ke daftar barang)";
        }

        return redirect()->route('inventory.receipts')->with('success', $msg.'.');
    }

    // ---- Barang kedaluwarsa: daftar & pembuangan -------------------------------

    public function expired()
    {
        $batches = Batch::with('item')
            ->where('qty', '>', 0)
            ->where('expiry_date', '<', today()->toDateString())
            ->orderBy('expiry_date')
            ->get();

        return view('inventory.expired', [
            'batches' => $batches,
            'totalQty' => (int) $batches->sum('qty'),
            'totalValue' => (float) $batches->sum(fn ($b) => $b->stockValue()),
            'disposedHistory' => StockMovement::with(['item', 'batch', 'user'])
                ->where('type', StockMovement::TYPE_DISPOSE)->latest('id')->limit(10)->get(),
        ]);
    }

    /** Buang satu batch kedaluwarsa (tombol silang). */
    public function disposeBatch(Request $request, Batch $batch)
    {
        $request->validate(['notes' => 'nullable|string|max:500']);

        try {
            $qty = $this->stock->dispose($batch->id, auth()->id(), $request->input('notes'));
        } catch (\DomainException $e) {
            return back()->withErrors(['batch' => $e->getMessage()]);
        }

        return back()->with('success', "Batch {$batch->batch_no} dibuang ({$qty} unit) dan tercatat di mutasi barang.");
    }

    /** Buang semua batch kedaluwarsa sekaligus. */
    public function disposeAllExpired(Request $request)
    {
        $request->validate(['notes' => 'nullable|string|max:500']);

        $ids = Batch::where('qty', '>', 0)->where('expiry_date', '<', today()->toDateString())->pluck('id');
        if ($ids->isEmpty()) {
            return back()->withErrors(['batch' => 'Tidak ada batch kedaluwarsa yang perlu dibuang.']);
        }

        $total = 0;
        DB::transaction(function () use ($ids, $request, &$total) {
            foreach ($ids as $id) {
                $total += $this->stock->dispose((int) $id, auth()->id(), $request->input('notes'));
            }
        });

        return back()->with('success', "{$ids->count()} batch kedaluwarsa dibuang (total {$total} unit) dan tercatat di mutasi barang.");
    }

    // ---- Stok opname --------------------------------------------------------

    public function opname(Request $request)
    {
        $items = Item::whereHas('batches', fn ($q) => $q->where('qty', '>', 0))
            ->with(['batches' => fn ($q) => $q->where('qty', '>', 0)->orderByRaw('expiry_date is null')->orderBy('expiry_date')])
            ->search($request->q)
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('opname.index', [
            'items' => $items,
            'history' => StockMovement::with(['item', 'batch', 'user'])
                ->where('type', StockMovement::TYPE_ADJUST)->latest('id')->limit(8)->get(),
        ]);
    }

    public function opnameStore(Request $request)
    {
        $data = $request->validate([
            'physical' => 'required|array|min:1',
            'physical.*' => 'required|integer|min:0',
            'notes' => 'nullable|string|max:500',
        ], [
            'physical.*.required' => 'Jumlah fisik wajib diisi untuk setiap batch.',
            'physical.*.integer' => 'Jumlah fisik harus berupa angka bulat.',
            'physical.*.min' => 'Jumlah fisik tidak boleh negatif.',
        ]);

        $reference = 'OPNAME-'.now()->format('Ymd');
        $changed = 0;

        DB::transaction(function () use ($data, $reference, &$changed) {
            foreach ($data['physical'] as $batchId => $physical) {
                if (! Batch::whereKey($batchId)->exists()) {
                    continue;
                }
                if ($this->stock->adjustBatch((int) $batchId, (int) $physical, auth()->id(), $data['notes'] ?? null, $reference) !== 0) {
                    $changed++;
                }
            }
        });

        return redirect()->route('opname.index')->with(
            'success',
            $changed ? "Stok opname disimpan. {$changed} batch dikoreksi." : 'Stok opname disimpan. Tidak ada selisih.'
        );
    }

    private function categories()
    {
        return Item::select('category')->distinct()->orderBy('category')->pluck('category');
    }
}
