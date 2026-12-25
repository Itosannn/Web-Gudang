<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Item;
use App\Models\Ticket;
use App\Models\Unit;
use App\Services\StockService;
use App\Support\Features;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TicketController extends Controller
{
    public function __construct(private StockService $stock)
    {
    }

    /** Antrean tiket (gudang & manajemen). */
    public function index(Request $request)
    {
        $tickets = Ticket::with(['unit', 'requester'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('unit_id'), fn ($q) => $q->where('unit_id', $request->unit_id))
            ->when($request->filled('q'), fn ($q) => $q->where('code', 'like', '%'.$request->q.'%'))
            ->orderByRaw("status = 'Menunggu' desc")
            ->latest()
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('tickets.index', [
            'tickets' => $tickets,
            'units' => Unit::orderBy('name')->get(),
            'mode' => 'queue',
        ]);
    }

    /** Tiket milik sendiri. */
    public function myTickets(Request $request)
    {
        $tickets = Ticket::with(['unit', 'requester'])
            ->where('requester_id', auth()->id())
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), fn ($q) => $q->where('code', 'like', '%'.$request->q.'%'))
            ->latest()
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('tickets.index', [
            'tickets' => $tickets,
            'units' => collect(),
            'mode' => 'mine',
        ]);
    }

    public function show(Ticket $ticket)
    {
        $this->authorizeView($ticket);

        $ticket->load(['unit', 'requester', 'processor', 'lines.item', 'lines.batch']);

        // stok yang dapat dikeluarkan per BARIS tiket (batch tertentu atau seluruh barang)
        $available = [];
        if ($ticket->isPending() && auth()->user()->isGudang()) {
            foreach ($ticket->lines as $line) {
                $available[$line->id] = $line->batch_id
                    ? ($line->batch && ! $line->batch->isExpired() ? (int) $line->batch->qty : 0)
                    : $this->stock->available($line->item_id);
            }
        }

        // nilai barang keluar (hanya untuk petugas gudang & manajemen)
        $issuedValue = null;
        if (! auth()->user()->isPoli()) {
            $issuedValue = (float) $ticket->movements()->where('type', 'out')->get()->sum(fn ($m) => -$m->value());
        }

        return view('tickets.show', compact('ticket', 'available', 'issuedValue'));
    }

    public function success(Ticket $ticket)
    {
        $this->authorizeView($ticket);
        $ticket->load(['unit', 'lines.item', 'lines.batch']);

        return view('tickets.success', compact('ticket'));
    }

    /** Katalog barang (Poli). */
    public function catalog(Request $request)
    {
        $items = Item::withAvailable()
            ->when(Features::POLI_PICK_BATCH, fn ($q) => $q->with(['batches' => fn ($b) => $this->usableBatches($b)]))
            ->search($request->q)
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->category))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('tickets.catalog', [
            'items' => $items,
            'categories' => Item::select('category')->distinct()->orderBy('category')->pluck('category'),
            'showBatch' => Features::POLI_PICK_BATCH,
        ]);
    }

    public function create(Request $request)
    {
        $prefill = [];
        foreach ((array) $request->query('items', []) as $itemId => $qty) {
            if ((int) $qty > 0) {
                $prefill[] = ['item_id' => (int) $itemId, 'batch_id' => '', 'qty' => (int) $qty];
            }
        }
        if (Features::POLI_PICK_BATCH) {
            foreach ((array) $request->query('batches', []) as $batchId => $qty) {
                $batch = (int) $qty > 0 ? Batch::find((int) $batchId) : null;
                if ($batch) {
                    $prefill[] = ['item_id' => $batch->item_id, 'batch_id' => $batch->id, 'qty' => (int) $qty];
                }
            }
        }

        return view('tickets.create', [
            'itemOptions' => $this->itemOptions(Features::POLI_PICK_BATCH),
            'prefill' => $prefill,
            'units' => auth()->user()->unit_id ? collect() : Unit::orderBy('name')->get(),
            'showBatch' => Features::POLI_PICK_BATCH,
        ]);
    }

    public function store(Request $request)
    {
        $this->cleanLines($request);
        $request->validate([
            'notes' => 'nullable|string|max:500',
            'unit_id' => auth()->user()->unit_id ? 'nullable' : 'required|exists:units,id',
        ]);
        $lines = $this->validatedLines($request, Features::POLI_PICK_BATCH);

        $user = auth()->user();
        $unitId = $user->unit_id ?? (int) $request->input('unit_id');

        $ticket = DB::transaction(function () use ($lines, $user, $unitId, $request) {
            $ticket = Ticket::create([
                'code' => Ticket::generateCode(),
                'unit_id' => $unitId,
                'requester_id' => $user->id,
                'type' => 'permintaan',
                'status' => Ticket::STATUS_PENDING,
                'notes' => $request->input('notes'),
            ]);

            foreach ($lines as $l) {
                $ticket->lines()->create(['item_id' => $l['item_id'], 'batch_id' => $l['batch_id'], 'requested_qty' => $l['qty']]);
            }

            return $ticket;
        });

        return redirect()->route('tickets.success', $ticket);
    }

    /** Persetujuan / penolakan oleh gudang. */
    public function process(Request $request, Ticket $ticket)
    {
        $data = $request->validate([
            'action' => 'required|in:approve,reject',
            'lines' => 'nullable|array',
            'lines.*.approved' => 'nullable|integer|min:0',
            'reject_reason' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($data, $ticket) {
            $locked = Ticket::lockForUpdate()->findOrFail($ticket->id);

            if (! $locked->isPending()) {
                throw ValidationException::withMessages(['action' => 'Tiket ini sudah diproses sebelumnya.']);
            }

            if ($data['action'] === 'reject') {
                $locked->lines()->update(['approved_qty' => 0]);
                $locked->update([
                    'status' => Ticket::STATUS_REJECTED,
                    'reject_reason' => $data['reject_reason'] ?? null,
                    'processed_by' => auth()->id(),
                    'processed_at' => now(),
                ]);

                return;
            }

            $wanted = collect($data['lines'] ?? [])->map(fn ($l) => (int) ($l['approved'] ?? 0))->all();
            $this->fulfill($locked, $wanted);
        });

        $ticket->refresh();
        $msg = match ($ticket->status) {
            Ticket::STATUS_REJECTED => 'Tiket ditolak.',
            Ticket::STATUS_PARTIAL => 'Tiket disetujui sebagian dan stok sudah dikurangi.',
            default => 'Tiket disetujui dan stok sudah dikurangi.',
        };

        return redirect()->route('tickets.show', $ticket)->with('success', $msg);
    }

    /** Permintaan langsung (walk-in): gudang memilih barang, BATCH (harga) dan jumlah. */
    public function walkin()
    {
        return view('tickets.walkin', [
            'itemOptions' => $this->itemOptions(true),
            'units' => Unit::orderBy('name')->get(),
        ]);
    }

    public function walkinStore(Request $request)
    {
        $this->cleanLines($request);
        $request->validate([
            'unit_id' => 'required|exists:units,id',
            'notes' => 'nullable|string|max:500',
        ]);
        $lines = $this->validatedLines($request, true);

        $ticket = DB::transaction(function () use ($lines, $request) {
            $ticket = Ticket::create([
                'code' => Ticket::generateCode(),
                'unit_id' => (int) $request->input('unit_id'),
                'requester_id' => auth()->id(),
                'type' => 'langsung',
                'status' => Ticket::STATUS_PENDING,
                'notes' => $request->input('notes'),
            ]);

            $wanted = [];
            foreach ($lines as $l) {
                $line = $ticket->lines()->create(['item_id' => $l['item_id'], 'batch_id' => $l['batch_id'], 'requested_qty' => $l['qty']]);
                $wanted[$line->id] = $l['qty'];
            }

            $this->fulfill($ticket, $wanted);

            return $ticket;
        });

        return redirect()->route('tickets.show', $ticket)->with('success', 'Permintaan langsung dicatat dan stok sudah dikurangi.');
    }

    // ------------------------------------------------------------------

    /**
     * Keluarkan stok per baris tiket, lalu set status. Dipanggil di dalam DB::transaction.
     * Baris ber-batch dikeluarkan dari batch itu; baris tanpa batch memakai FEFO.
     */
    private function fulfill(Ticket $ticket, array $wanted): void
    {
        $total = 0;
        $partial = false;

        // baris ber-batch diproses lebih dulu agar tidak "dimakan" baris FEFO barang yang sama
        $lines = $ticket->lines()->orderBy('item_id')->orderByRaw('batch_id is null')->orderBy('batch_id')->get();

        foreach ($lines as $line) {
            $want = max(0, min((int) ($wanted[$line->id] ?? 0), $line->requested_qty));
            $issued = 0;

            if ($want > 0) {
                $issued = $line->batch_id
                    ? $this->stock->issueFromBatch($line->batch_id, $want, auth()->id(), $ticket->id, $ticket->code, 'Permintaan '.$ticket->code)
                    : $this->stock->issue($line->item_id, $want, auth()->id(), $ticket->id, $ticket->code, 'Permintaan '.$ticket->code);
            }

            $line->update(['approved_qty' => $issued]);
            $total += $issued;

            if ($issued < $line->requested_qty) {
                $partial = true;
            }
        }

        if ($total === 0) {
            throw ValidationException::withMessages([
                'lines' => 'Tidak ada barang yang dapat dikeluarkan (jumlah disetujui 0 atau stok tidak tersedia). Gunakan tombol Tolak jika permintaan tidak dapat dipenuhi.',
            ]);
        }

        $ticket->update([
            'status' => $partial ? Ticket::STATUS_PARTIAL : Ticket::STATUS_DONE,
            'processed_by' => auth()->id(),
            'processed_at' => now(),
        ]);
    }

    private function authorizeView(Ticket $ticket): void
    {
        $user = auth()->user();

        if ($user->isPoli() && $ticket->requester_id !== $user->id) {
            abort(403, 'Anda hanya dapat melihat tiket milik Anda sendiri.');
        }
    }

    /** Batch yang boleh dikeluarkan: ada stok & belum kedaluwarsa, urut FEFO. */
    private function usableBatches($query)
    {
        return $query->where('qty', '>', 0)
            ->where(fn ($w) => $w->whereNull('expiry_date')->orWhere('expiry_date', '>=', today()->toDateString()))
            ->orderByRaw('expiry_date is null')->orderBy('expiry_date')->orderBy('id');
    }

    /** Daftar barang (stok tersedia) untuk editor baris; $withBatches=false menyembunyikan batch & harga. */
    private function itemOptions(bool $withBatches): array
    {
        return Item::withAvailable()
            ->with(['batches' => fn ($b) => $this->usableBatches($b)])
            ->orderBy('name')->get()
            ->filter(fn ($i) => (int) $i->available_stock > 0)
            ->map(fn ($i) => [
                'id' => $i->id,
                'code' => $i->code,
                'name' => $i->name,
                'uom' => $i->uom,
                'available' => (int) $i->available_stock,
                'batches' => $withBatches ? $i->batches->map(fn ($b) => [
                    'id' => $b->id,
                    'batch_no' => $b->batch_no,
                    'expiry' => $b->expiry_date?->format('d/m/Y') ?? 'tanpa ED',
                    'qty' => (int) $b->qty,
                    'price' => (float) $b->unit_price,
                    'price_fmt' => Money::rp($b->unit_price),
                ])->values()->all() : [],
            ])->values()->all();
    }

    /** Buang baris kosong (barang belum dipilih) sebelum validasi. */
    private function cleanLines(Request $request): void
    {
        $lines = collect($request->input('lines', []))
            ->filter(fn ($l) => ! empty($l['item_id']))
            ->values()
            ->all();

        $request->merge(['lines' => $lines]);
    }

    /**
     * Validasi baris, gabungkan duplikat (per barang+batch), cek ketersediaan.
     * Return: list of ['item_id' => int, 'batch_id' => ?int, 'qty' => int]
     */
    private function validatedLines(Request $request, bool $allowBatch): array
    {
        $request->validate([
            'lines' => 'required|array|min:1',
            'lines.*.item_id' => 'required|integer|exists:items,id',
            'lines.*.batch_id' => 'nullable|integer|exists:batches,id',
            'lines.*.qty' => 'required|integer|min:1',
        ], [
            'lines.required' => 'Pilih minimal satu barang.',
            'lines.min' => 'Pilih minimal satu barang.',
        ]);

        $merged = [];
        foreach ($request->input('lines') as $l) {
            $itemId = (int) $l['item_id'];
            $batchId = $allowBatch && ! empty($l['batch_id']) ? (int) $l['batch_id'] : null;
            $key = $itemId.':'.($batchId ?? 'auto');
            $merged[$key] ??= ['item_id' => $itemId, 'batch_id' => $batchId, 'qty' => 0];
            $merged[$key]['qty'] += (int) $l['qty'];
        }

        $items = Item::withAvailable()->whereIn('id', array_unique(array_column($merged, 'item_id')))->get()->keyBy('id');
        $batches = Batch::whereIn('id', array_filter(array_column($merged, 'batch_id')))->get()->keyBy('id');

        $errors = [];
        $specific = []; // item_id => qty yang diambil dari batch tertentu

        foreach ($merged as $m) {
            if ($m['batch_id'] === null) {
                continue;
            }
            $item = $items[$m['item_id']];
            $b = $batches[$m['batch_id']];

            if ($b->item_id !== $item->id) {
                $errors[] = "Batch yang dipilih bukan milik barang {$item->name}.";
            } elseif ($b->isExpired()) {
                $errors[] = "Batch {$b->batch_no} ({$item->name}) sudah kedaluwarsa.";
            } elseif ($m['qty'] > $b->qty) {
                $errors[] = "Jumlah {$item->name} batch {$b->batch_no} ({$m['qty']}) melebihi sisa batch ({$b->qty} {$item->uom}).";
            } else {
                $specific[$item->id] = ($specific[$item->id] ?? 0) + $m['qty'];
            }
        }

        foreach ($merged as $m) {
            if ($m['batch_id'] !== null) {
                continue;
            }
            $item = $items[$m['item_id']];
            $avail = (int) $item->available_stock - ($specific[$item->id] ?? 0);
            if ($m['qty'] > $avail) {
                $errors[] = "Jumlah {$item->name} ({$m['qty']}) melebihi stok tersedia ({$avail} {$item->uom}).";
            }
        }

        if ($errors) {
            throw ValidationException::withMessages(['lines' => $errors]);
        }

        return array_values($merged);
    }
}
