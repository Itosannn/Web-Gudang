<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Services\SimplePdf;
use App\Services\SimpleXlsx;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    private function categories()
    {
        return Item::select('category')->distinct()->orderBy('category')->pluck('category');
    }

    // =====================================================================
    //  MONITORING STOK
    // =====================================================================

    /** Query dasar monitoring (halaman & ekspor): filter q, category, status. */
    private function monitoringQuery(Request $request)
    {
        $soon = today()->addDays(90)->toDateString();

        return Item::withAvailable()
            ->withStockValue()
            ->withMin(['batches as nearest_expiry' => fn ($q) => $q->where('qty', '>', 0)->whereNotNull('expiry_date')], 'expiry_date')
            ->withSum(['batches as expired_qty' => fn ($q) => $q->where('expiry_date', '<', today()->toDateString())], 'qty')
            ->search($request->q)
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->category))
            ->when($request->status === 'empty', fn ($q) => $q->where('stock', '<=', 0))
            ->when($request->status === 'low', fn ($q) => $q->where('stock', '>', 0)->whereColumn('stock', '<=', 'min_stock'))
            ->when($request->status === 'expiring', fn ($q) => $q->whereHas('batches', fn ($b) => $b->where('qty', '>', 0)->whereBetween('expiry_date', [today()->toDateString(), $soon])))
            ->when($request->status === 'expired', fn ($q) => $q->whereHas('batches', fn ($b) => $b->where('qty', '>', 0)->where('expiry_date', '<', today()->toDateString())));
    }

    public function monitoring(Request $request)
    {
        $soon = today()->addDays(90)->toDateString();

        $items = $this->monitoringQuery($request)
            ->orderByRaw('(stock <= min_stock) desc')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $summary = [
            'total' => Item::count(),
            'empty' => Item::where('stock', '<=', 0)->count(),
            'low' => Item::where('stock', '>', 0)->whereColumn('stock', '<=', 'min_stock')->count(),
            'expiring' => Batch::where('qty', '>', 0)->whereBetween('expiry_date', [today()->toDateString(), $soon])->count(),
            'expired' => Batch::where('qty', '>', 0)->where('expiry_date', '<', today()->toDateString())->count(),
        ];

        // total nilai persediaan sesuai filter yang aktif
        $filteredValue = (float) $this->monitoringQuery($request)->get()->sum('stock_value');

        return view('reports.monitoring', [
            'items' => $items,
            'summary' => $summary,
            'filteredValue' => $filteredValue,
            'categories' => $this->categories(),
        ]);
    }

    public function monitoringExport(Request $request)
    {
        $request->validate(['format' => 'required|in:pdf,xlsx,csv']);

        $items = $this->monitoringQuery($request)->orderBy('category')->orderBy('name')->get();

        $statusLabels = ['low' => 'Menipis', 'empty' => 'Habis', 'expiring' => 'Segera kedaluwarsa (<90 hari)', 'expired' => 'Ada batch kedaluwarsa'];
        $scope = [];
        if ($request->filled('category')) {
            $scope[] = 'Kategori: '.$request->category;
        }
        if ($request->filled('status') && isset($statusLabels[$request->status])) {
            $scope[] = 'Kondisi: '.$statusLabels[$request->status];
        }
        if ($request->filled('q')) {
            $scope[] = 'Pencarian: "'.$request->q.'"';
        }

        $rows = [];
        foreach ($items as $n => $i) {
            $value = (float) $i->stock_value;
            $rows[] = [
                $n + 1, $i->code, $i->name, $i->category, $i->uom,
                (int) $i->stock, (int) $i->available_stock, (int) $i->min_stock,
                $i->stock > 0 ? round($value / $i->stock, 2) : 0, $value,
                $i->statusLabel(),
                $i->nearest_expiry ? Carbon::parse($i->nearest_expiry)->format('d/m/Y') : '-',
                (int) $i->expired_qty,
            ];
        }
        $totalValue = (float) $items->sum('stock_value');

        return $this->exportFile($request->format, [
            'title' => 'Laporan Monitoring Stok'.($request->filled('category') ? ' - '.$request->category : ''),
            'base' => 'monitoring-stok'.($request->filled('category') ? '-'.\Illuminate\Support\Str::slug($request->category) : ''),
            'sheet' => 'Monitoring Stok',
            'scope' => $scope ? implode('; ', $scope) : 'Semua barang',
            'summary' => 'Jumlah jenis barang: '.count($rows).'   |   Total nilai stok: '.Money::rp($totalValue),
            'header' => ['No', 'Kode', 'Nama Barang', 'Kategori', 'Satuan', 'Stok', 'Tersedia', 'Stok Min', 'Harga Rata2', 'Nilai Stok', 'Status', 'ED Terdekat', 'Qty Exp'],
            'widths' => [24, 52, 170, 56, 42, 44, 50, 38, 62, 78, 44, 60, 50],
            'xlsx_widths' => [6, 12, 36, 14, 10, 10, 10, 10, 14, 16, 11, 13, 10],
            'aligns' => ['R', 'L', 'L', 'L', 'L', 'R', 'R', 'R', 'R', 'R', 'L', 'L', 'R'],
            'money' => [8, 9],
            'rows' => $rows,
            'total' => ['', '', 'TOTAL NILAI STOK', '', '', '', '', '', '', $totalValue, '', '', ''],
        ]);
    }

    // =====================================================================
    //  MUTASI BARANG
    // =====================================================================

    private function movementsQuery(Request $request)
    {
        return StockMovement::with(['item', 'batch', 'user', 'ticket'])
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->when($request->filled('item_id'), fn ($q) => $q->where('item_id', $request->item_id))
            ->when($request->filled('category'), fn ($q) => $q->whereHas('item', fn ($i) => $i->where('category', $request->category)))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->to));
    }

    public function movements(Request $request)
    {
        return view('reports.movements', [
            'movements' => $this->movementsQuery($request)->latest('id')->paginate(20)->withQueryString(),
            'items' => Item::orderBy('name')->get(['id', 'code', 'name']),
            'categories' => $this->categories(),
        ]);
    }

    public function movementsExport(Request $request)
    {
        $request->validate(['format' => 'required|in:pdf,xlsx,csv']);

        $moves = $this->movementsQuery($request)->orderBy('id')->get();

        $typeNames = ['in' => 'Masuk', 'out' => 'Keluar', 'adjust' => 'Opname', 'dispose' => 'Dibuang', 'reprice' => 'Ubah Harga'];
        $scope = [];
        if ($request->filled('category')) {
            $scope[] = 'Kategori: '.$request->category;
        }
        if ($request->filled('type') && isset($typeNames[$request->type])) {
            $scope[] = 'Jenis: '.$typeNames[$request->type];
        }
        if ($request->filled('item_id') && ($it = Item::find($request->item_id))) {
            $scope[] = 'Barang: '.$it->name;
        }
        if ($request->filled('from') || $request->filled('to')) {
            $scope[] = 'Periode: '.($request->from ?: '...').' s/d '.($request->to ?: '...');
        }

        $rows = [];
        foreach ($moves as $n => $m) {
            $rows[] = [
                $n + 1, $m->created_at->format('d/m/Y H:i'), $m->item->name, $m->item->category, $m->typeLabel(),
                $m->ticket?->code ?? ($m->reference ?? '-'), $m->batch?->batch_no ?? '-',
                $m->qty, (float) $m->unit_price, $m->value(), $m->balance_after, $m->user?->name ?? '-',
            ];
        }

        $sum = fn (string $type) => abs((float) $moves->where('type', $type)->sum(fn ($m) => $m->value()));
        $net = (float) $moves->where('type', 'adjust')->sum(fn ($m) => $m->value());

        return $this->exportFile($request->format, [
            'title' => 'Laporan Mutasi Barang'.($request->filled('category') ? ' - '.$request->category : ''),
            'base' => 'mutasi-barang'.($request->filled('category') ? '-'.\Illuminate\Support\Str::slug($request->category) : ''),
            'sheet' => 'Mutasi Barang',
            'scope' => $scope ? implode('; ', $scope) : 'Semua mutasi',
            'summary' => 'Masuk: '.Money::rp($sum('in')).'  |  Keluar: '.Money::rp($sum('out')).'  |  Dibuang: '.Money::rp($sum('dispose')).'  |  Selisih opname: '.Money::rp($net),
            'header' => ['No', 'Tanggal', 'Barang', 'Kategori', 'Jenis', 'Referensi', 'Batch', 'Qty', 'Harga Sat.', 'Nilai', 'Saldo', 'Petugas'],
            'widths' => [24, 78, 150, 54, 44, 84, 54, 36, 58, 66, 36, 80],
            'xlsx_widths' => [6, 17, 36, 14, 10, 20, 14, 8, 14, 16, 9, 18],
            'aligns' => ['R', 'L', 'L', 'L', 'L', 'L', 'L', 'R', 'R', 'R', 'R', 'L'],
            'money' => [8, 9],
            'rows' => $rows,
            'total' => null,
        ]);
    }

    // =====================================================================
    //  LAPORAN KEUANGAN (nilai persediaan & arus nilai barang)
    // =====================================================================

    private function financeData(Request $request): array
    {
        $from = $request->filled('from') ? Carbon::parse($request->from)->startOfDay() : now()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->to)->endOfDay() : now()->endOfDay();
        $category = $request->input('category');

        $items = Item::when($category, fn ($q) => $q->where('category', $category))
            ->orderBy('category')->orderBy('name')->get();
        $ids = $items->pluck('id');

        $stock = Batch::whereIn('item_id', $ids)->where('qty', '>', 0)->groupBy('item_id')
            ->selectRaw('item_id, SUM(qty * unit_price) as v')->get()->keyBy('item_id');

        $moves = StockMovement::whereIn('item_id', $ids)->whereBetween('created_at', [$from, $to])->groupBy('item_id')
            ->selectRaw("item_id,
                SUM(CASE WHEN type = 'in' THEN qty ELSE 0 END) as in_qty,
                SUM(CASE WHEN type = 'in' THEN qty * unit_price ELSE 0 END) as in_val,
                SUM(CASE WHEN type = 'out' THEN -qty ELSE 0 END) as out_qty,
                SUM(CASE WHEN type = 'out' THEN -qty * unit_price ELSE 0 END) as out_val,
                SUM(CASE WHEN type = 'dispose' THEN -qty ELSE 0 END) as disp_qty,
                SUM(CASE WHEN type = 'dispose' THEN -qty * unit_price ELSE 0 END) as disp_val,
                SUM(CASE WHEN type = 'adjust' THEN qty * unit_price ELSE 0 END) as adj_val")
            ->get()->keyBy('item_id');

        $rows = $items->map(function ($i) use ($stock, $moves) {
            $s = $stock->get($i->id);
            $m = $moves->get($i->id);

            return [
                'item' => $i,
                'stock' => (int) $i->stock,
                'stock_value' => (float) ($s->v ?? 0),
                'in_qty' => (int) ($m->in_qty ?? 0), 'in_val' => (float) ($m->in_val ?? 0),
                'out_qty' => (int) ($m->out_qty ?? 0), 'out_val' => (float) ($m->out_val ?? 0),
                'disp_qty' => (int) ($m->disp_qty ?? 0), 'disp_val' => (float) ($m->disp_val ?? 0),
                'adj_val' => (float) ($m->adj_val ?? 0),
            ];
        });

        $totals = [
            'stock_value' => (float) $rows->sum('stock_value'),
            'in_val' => (float) $rows->sum('in_val'),
            'out_val' => (float) $rows->sum('out_val'),
            'disp_val' => (float) $rows->sum('disp_val'),
            'adj_val' => (float) $rows->sum('adj_val'),
        ];

        $byCategory = $rows->groupBy(fn ($r) => $r['item']->category)->map(fn ($g) => [
            'items' => $g->count(),
            'stock_value' => (float) $g->sum('stock_value'),
            'in_val' => (float) $g->sum('in_val'),
            'out_val' => (float) $g->sum('out_val'),
            'disp_val' => (float) $g->sum('disp_val'),
            'adj_val' => (float) $g->sum('adj_val'),
        ]);

        return compact('rows', 'totals', 'byCategory', 'from', 'to', 'category');
    }

    public function finance(Request $request)
    {
        return view('reports.finance', $this->financeData($request) + ['categories' => $this->categories()]);
    }

    public function financeExport(Request $request)
    {
        $request->validate(['format' => 'required|in:pdf,xlsx,csv']);

        $d = $this->financeData($request);

        $rows = [];
        foreach ($d['rows'] as $n => $r) {
            $rows[] = [
                $n + 1, $r['item']->code, $r['item']->name, $r['item']->category,
                $r['stock'], $r['stock_value'],
                $r['in_qty'], $r['in_val'], $r['out_qty'], $r['out_val'], $r['disp_qty'], $r['disp_val'], $r['adj_val'],
            ];
        }
        $t = $d['totals'];

        return $this->exportFile($request->format, [
            'title' => 'Laporan Keuangan Persediaan'.($d['category'] ? ' - '.$d['category'] : ''),
            'base' => 'laporan-keuangan'.($d['category'] ? '-'.\Illuminate\Support\Str::slug($d['category']) : ''),
            'sheet' => 'Laporan Keuangan',
            'scope' => ($d['category'] ? 'Kategori: '.$d['category'] : 'Semua kategori').'; Periode: '.$d['from']->format('d/m/Y').' s/d '.$d['to']->format('d/m/Y'),
            'summary' => 'Nilai persediaan: '.Money::rp($t['stock_value']).'  |  Masuk: '.Money::rp($t['in_val']).'  |  Keluar: '.Money::rp($t['out_val']).'  |  Dibuang: '.Money::rp($t['disp_val']),
            'header' => ['No', 'Kode', 'Nama Barang', 'Kategori', 'Stok Akhir', 'Nilai Persed.', 'Masuk Qty', 'Masuk Nilai', 'Keluar Qty', 'Keluar Nilai', 'Buang Qty', 'Buang Nilai', 'Opname Nilai'],
            'widths' => [22, 50, 140, 52, 44, 70, 38, 66, 38, 66, 38, 66, 60],
            'xlsx_widths' => [6, 12, 36, 14, 11, 17, 10, 17, 10, 17, 10, 17, 16],
            'aligns' => ['R', 'L', 'L', 'L', 'R', 'R', 'R', 'R', 'R', 'R', 'R', 'R', 'R'],
            'money' => [5, 7, 9, 11, 12],
            'rows' => $rows,
            'total' => ['', '', 'TOTAL', '', '', $t['stock_value'], '', $t['in_val'], '', $t['out_val'], '', $t['disp_val'], $t['adj_val']],
            'note' => 'Nilai dalam Rupiah (Rp). Nilai persediaan = stok saat ini x harga batch; masuk/keluar/dibuang/opname dihitung dari mutasi pada periode.',
        ]);
    }

    // =====================================================================
    //  PEMAKAIAN PER UNIT
    // =====================================================================

    public function usage(Request $request)
    {
        $from = $request->filled('from') ? Carbon::parse($request->from)->startOfDay() : now()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->to)->endOfDay() : now()->endOfDay();
        $unitId = $request->input('unit_id');

        $rows = StockMovement::query()
            ->join('tickets', 'tickets.id', '=', 'stock_movements.ticket_id')
            ->join('units', 'units.id', '=', 'tickets.unit_id')
            ->join('items', 'items.id', '=', 'stock_movements.item_id')
            ->where('stock_movements.type', StockMovement::TYPE_OUT)
            ->whereBetween('stock_movements.created_at', [$from, $to])
            ->when($unitId, fn ($q) => $q->where('tickets.unit_id', $unitId))
            ->groupBy('units.id', 'units.name', 'items.id', 'items.code', 'items.name', 'items.uom')
            ->selectRaw('units.name as unit_name, items.code as item_code, items.name as item_name, items.uom as uom, SUM(-stock_movements.qty) as total_out, SUM(-stock_movements.qty * stock_movements.unit_price) as total_value')
            ->orderBy('units.name')
            ->orderByDesc('total_out')
            ->get();

        return view('reports.usage', [
            'byUnit' => $rows->groupBy('unit_name'),
            'grandTotal' => (int) $rows->sum('total_out'),
            'grandValue' => (float) $rows->sum('total_value'),
            'units' => Unit::orderBy('name')->get(),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
        ]);
    }

    // =====================================================================
    //  Pembuat file unduhan (PDF / Excel / CSV) — dipakai semua laporan
    // =====================================================================

    /**
     * @param  array{title:string,base:string,sheet:string,scope:string,summary:string,header:array,widths:array,xlsx_widths:array,aligns:array,money:array,rows:array,total:?array,note?:string}  $c
     */
    private function exportFile(string $format, array $c)
    {
        $now = now();
        $stamp = $now->translatedFormat('d F Y H:i:s').' WIB';
        $user = auth()->user()->name;
        $base = $c['base'].'-'.$now->format('Ymd-His');
        $money = $c['money'];

        if ($format === 'csv') {
            $fh = fopen('php://temp', 'r+');
            fwrite($fh, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            $put = fn (array $r) => fputcsv($fh, $r, ';', '"', '\\');
            $put([$c['title']]);
            $put(['Waktu unduh', $stamp]);
            $put(['Diunduh oleh', $user]);
            $put(['Cakupan', $c['scope']]);
            $put(['Ringkasan', $c['summary']]);
            $put([]);
            $put($c['header']);
            foreach (array_merge($c['rows'], $c['total'] ? [$c['total']] : []) as $row) {
                $put(array_map(fn ($v) => is_int($v) || is_float($v) ? Money::csv($v) : $v, $row));
            }
            rewind($fh);
            $content = stream_get_contents($fh);
            fclose($fh);

            return $this->download($content, $base.'.csv', 'text/csv; charset=UTF-8');
        }

        if ($format === 'xlsx') {
            $out = [
                ['cells' => [$c['title']], 'style' => SimpleXlsx::STYLE_BOLD],
                ['cells' => ['Waktu unduh', $stamp]],
                ['cells' => ['Diunduh oleh', $user]],
                ['cells' => ['Cakupan', $c['scope']]],
                ['cells' => ['Ringkasan', $c['summary']]],
                ['cells' => []],
                ['cells' => $c['header'], 'style' => SimpleXlsx::STYLE_HEADER],
            ];
            $styles = [];
            foreach ($c['header'] as $i => $_) {
                $styles[$i] = in_array($i, $money, true) ? SimpleXlsx::STYLE_MONEY : SimpleXlsx::STYLE_CELL;
            }
            foreach ($c['rows'] as $row) {
                $out[] = ['cells' => $row, 'styles' => $styles];
            }
            if ($c['total']) {
                $tStyles = [];
                foreach ($c['header'] as $i => $_) {
                    $tStyles[$i] = in_array($i, $money, true) ? SimpleXlsx::STYLE_TOTAL_MONEY : SimpleXlsx::STYLE_TOTAL;
                }
                $out[] = ['cells' => $c['total'], 'styles' => $tStyles];
            }
            if (! empty($c['note'])) {
                $out[] = ['cells' => []];
                $out[] = ['cells' => [$c['note']]];
            }

            return $this->download(
                SimpleXlsx::build($c['sheet'], $out, $c['xlsx_widths']),
                $base.'.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            );
        }

        // ---- PDF ----
        $fmt = fn ($v) => is_int($v) || is_float($v) ? Money::num($v) : (string) $v;
        $columns = [];
        foreach ($c['header'] as $i => $label) {
            $columns[] = ['label' => $label, 'w' => $c['widths'][$i], 'align' => $c['aligns'][$i] ?? 'L'];
        }
        $meta = [
            'Puskesmas Halmahera - SIM Gudang',
            'Waktu unduh: '.$stamp.'   |   Diunduh oleh: '.$user,
            'Cakupan: '.$c['scope'],
            $c['summary'],
            'Seluruh nilai dalam Rupiah (Rp)',
        ];

        return $this->download(
            SimplePdf::table(
                $c['title'], $meta, $columns,
                array_map(fn ($r) => array_map($fmt, $r), $c['rows']),
                $c['total'] ? array_map($fmt, $c['total']) : null
            ),
            $base.'.pdf',
            'application/pdf'
        );
    }

    private function download(string $content, string $filename, string $mime)
    {
        return response($content, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Content-Length' => (string) strlen($content),
            'Cache-Control' => 'no-store',
        ]);
    }
}
