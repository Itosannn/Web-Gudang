<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\Ticket;
use App\Models\Unit;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        if ($user->isPoli()) {
            $mine = Ticket::where('requester_id', $user->id);
            $counts = [];
            foreach (Ticket::STATUSES as $s) {
                $counts[$s] = (clone $mine)->where('status', $s)->count();
            }

            return view('dashboard', [
                'counts' => $counts,
                'recent' => Ticket::with('unit')->where('requester_id', $user->id)->latest()->limit(6)->get(),
            ]);
        }

        // gudang & manajemen
        $stats = [
            'items' => Item::count(),
            'empty' => Item::where('stock', '<=', 0)->count(),
            'low' => Item::where('stock', '>', 0)->whereColumn('stock', '<=', 'min_stock')->count(),
            'expiring' => Batch::where('qty', '>', 0)->whereBetween('expiry_date', [today(), today()->addDays(90)])->count(),
            'expired' => Batch::where('qty', '>', 0)->where('expiry_date', '<', today())->count(),
            'pending' => Ticket::where('status', Ticket::STATUS_PENDING)->count(),
            'value' => (float) Batch::where('qty', '>', 0)->sum(\Illuminate\Support\Facades\DB::raw('qty * unit_price')),
        ];

        $data = [
            'stats' => $stats,
            'pendingTickets' => Ticket::with(['unit', 'requester'])->where('status', Ticket::STATUS_PENDING)->oldest()->limit(6)->get(),
            'lowItems' => Item::whereColumn('stock', '<=', 'min_stock')->orderBy('stock')->limit(6)->get(),
        ];

        if ($user->isManajemen()) {
            $byStatus = [];
            foreach (Ticket::STATUSES as $s) {
                $byStatus[$s] = Ticket::where('status', $s)->count();
            }
            $data += [
                'byStatus' => $byStatus,
                'userCount' => User::count(),
                'unitCount' => Unit::count(),
                'recentMovements' => StockMovement::with(['item', 'user'])->latest('id')->limit(6)->get(),
            ];
        } else {
            $data['doneToday'] = Ticket::whereDate('processed_at', today())->count();
        }

        return view('dashboard', $data);
    }
}
