<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ManagementController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - SIM Gudang Puskesmas Halmahera
|--------------------------------------------------------------------------
| Role: gudang (Petugas Gudang), poli (Staf Poli/Unit), manajemen (Admin)
*/

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {

    // ---- Semua role yang sudah login ----------------------------------
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/my-tickets', [TicketController::class, 'myTickets'])->name('my-tickets');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->whereNumber('ticket')->name('tickets.show');
    Route::get('/tickets/{ticket}/success', [TicketController::class, 'success'])->whereNumber('ticket')->name('tickets.success');

    // ---- Poli: katalog -> buat tiket ----------------------------------
    Route::middleware('role:poli')->group(function () {
        Route::get('/tickets/catalog', [TicketController::class, 'catalog'])->name('tickets.catalog');
        Route::get('/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
        Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
    });

    // ---- Gudang saja: proses tiket, kelola stok -----------------------
    Route::middleware('role:gudang')->group(function () {
        Route::post('/tickets/{ticket}/process', [TicketController::class, 'process'])->whereNumber('ticket')->name('tickets.process');
        Route::get('/tickets/walkin', [TicketController::class, 'walkin'])->name('tickets.walkin');
        Route::post('/tickets/walkin', [TicketController::class, 'walkinStore'])->name('tickets.walkin.store');

        Route::get('/inventory/create', [InventoryController::class, 'create'])->name('inventory.create');
        Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
        Route::get('/inventory/receipts', [InventoryController::class, 'receipts'])->name('inventory.receipts');
        Route::post('/inventory/receipts', [InventoryController::class, 'receiptsStore'])->name('inventory.receipts.store');
        Route::get('/inventory/{item}/edit', [InventoryController::class, 'edit'])->whereNumber('item')->name('inventory.edit');
        Route::put('/inventory/{item}', [InventoryController::class, 'update'])->whereNumber('item')->name('inventory.update');

        Route::post('/inventory/batches/{batch}/dispose', [InventoryController::class, 'disposeBatch'])->whereNumber('batch')->name('inventory.batches.dispose');
        Route::post('/inventory/expired/dispose-all', [InventoryController::class, 'disposeAllExpired'])->name('inventory.expired.dispose-all');

        Route::get('/opname', [InventoryController::class, 'opname'])->name('opname.index');
        Route::post('/opname', [InventoryController::class, 'opnameStore'])->name('opname.store');
    });

    // ---- Gudang & Manajemen: antrean tiket, stok (baca), laporan ------
    Route::middleware('role:gudang,manajemen')->group(function () {
        Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');

        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('/inventory/expired', [InventoryController::class, 'expired'])->name('inventory.expired');
        Route::get('/inventory/{item}', [InventoryController::class, 'show'])->whereNumber('item')->name('inventory.show');
        Route::get('/inventory/{item}/card', [InventoryController::class, 'card'])->whereNumber('item')->name('inventory.card');

        Route::get('/reports/monitoring', [ReportController::class, 'monitoring'])->name('reports.monitoring');
        Route::get('/reports/monitoring/export', [ReportController::class, 'monitoringExport'])->name('reports.monitoring.export');
        Route::get('/reports/movements', [ReportController::class, 'movements'])->name('reports.movements');
        Route::get('/reports/movements/export', [ReportController::class, 'movementsExport'])->name('reports.movements.export');
        Route::get('/reports/finance', [ReportController::class, 'finance'])->name('reports.finance');
        Route::get('/reports/finance/export', [ReportController::class, 'financeExport'])->name('reports.finance.export');
        Route::get('/reports/usage', [ReportController::class, 'usage'])->name('reports.usage');
    });

    // ---- Manajemen saja: pengguna & unit ------------------------------
    Route::middleware('role:manajemen')->prefix('management')->group(function () {
        Route::get('/users', [ManagementController::class, 'users'])->name('management.users');
        Route::get('/users/create', [ManagementController::class, 'userCreate'])->name('management.users.create');
        Route::post('/users', [ManagementController::class, 'userStore'])->name('management.users.store');
        Route::get('/users/{user}/edit', [ManagementController::class, 'userEdit'])->whereNumber('user')->name('management.users.edit');
        Route::put('/users/{user}', [ManagementController::class, 'userUpdate'])->whereNumber('user')->name('management.users.update');
        Route::post('/users/{user}/toggle', [ManagementController::class, 'userToggle'])->whereNumber('user')->name('management.users.toggle');

        Route::get('/units', [ManagementController::class, 'units'])->name('management.units');
        Route::get('/units/create', [ManagementController::class, 'unitCreate'])->name('management.units.create');
        Route::post('/units', [ManagementController::class, 'unitStore'])->name('management.units.store');
        Route::get('/units/{unit}/edit', [ManagementController::class, 'unitEdit'])->whereNumber('unit')->name('management.units.edit');
        Route::put('/units/{unit}', [ManagementController::class, 'unitUpdate'])->whereNumber('unit')->name('management.units.update');
        Route::delete('/units/{unit}', [ManagementController::class, 'unitDestroy'])->whereNumber('unit')->name('management.units.destroy');
    });
});
