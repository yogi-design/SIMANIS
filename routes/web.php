<?php

use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - SIMANIS
|--------------------------------------------------------------------------
*/

// Rute Publik / Tamu (Hanya dapat diakses jika belum login)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.post');
});

// Root: Otomatis redirect sesuai role pengguna yang login
Route::get('/', function () {
    if (! Auth::check()) {
        return redirect()->route('login');
    }

    return redirect(Auth::user()->getDashboardRedirectUrl());
})->name('home');

// Rute Terautentikasi (Wajib Login & Status ACTIVE)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Dashboard Manajerial: OWNER, SUPERVISOR, ADMIN, SUPERADMIN
    Route::middleware('role:OWNER,SUPERVISOR,ADMIN,SUPERADMIN')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/monitor/production', [\App\Http\Controllers\MonitorController::class, 'production'])->name('monitor.production');
        Route::get('/monitor/machines', [\App\Http\Controllers\MonitorController::class, 'machines'])->name('monitor.machines');

        // Master Data Management: Customer, Employee, Machine, Shift, Grammage, Yarn, Tariff
        Route::prefix('master')->name('master.')->group(function () {
            Route::patch('customers/{customer}/toggle-status', [\App\Http\Controllers\Master\CustomerController::class, 'toggleStatus'])->name('customers.toggle-status');
            Route::resource('customers', \App\Http\Controllers\Master\CustomerController::class)->except(['create', 'edit']);
            Route::resource('employees', \App\Http\Controllers\Master\EmployeeController::class)->except(['create', 'show', 'edit']);
            Route::patch('machines/{machine}/toggle-status', [\App\Http\Controllers\Master\MachineController::class, 'toggleStatus'])->name('machines.toggle-status');
            Route::resource('machines', \App\Http\Controllers\Master\MachineController::class)->except(['create', 'edit']);
            Route::resource('shifts', \App\Http\Controllers\Master\ShiftController::class)->except(['create', 'show', 'edit']);
            Route::resource('grammages', \App\Http\Controllers\Master\GrammageController::class)->except(['create', 'show', 'edit']);
            Route::resource('yarns', \App\Http\Controllers\Master\YarnController::class)->except(['create', 'show', 'edit']);
            Route::resource('tariffs', \App\Http\Controllers\Master\TariffController::class)->except(['create', 'show', 'edit']);
        });

        // Operations - Order Management
        Route::get('orders/lookup-tariff', [\App\Http\Controllers\OrderController::class, 'lookupTariff'])->name('orders.lookup-tariff');
        Route::post('orders/{order}/confirm', [\App\Http\Controllers\OrderController::class, 'confirm'])->name('orders.confirm');
        Route::post('orders/{order}/approve', [\App\Http\Controllers\OrderController::class, 'approve'])->name('orders.approve');
        Route::patch('orders/{order}/status', [\App\Http\Controllers\OrderController::class, 'updateStatus'])->name('orders.update-status');
        Route::resource('orders', \App\Http\Controllers\OrderController::class);

        // Operations - Production Planning
        Route::get('production-plans/check-conflict', [\App\Http\Controllers\ProductionPlanController::class, 'checkConflict'])->name('production-plans.check-conflict');
        Route::get('production-plans/orders/{order}/items', [\App\Http\Controllers\ProductionPlanController::class, 'getOrderItems'])->name('production-plans.order-items');
        Route::patch('production-plans/{production_plan}/status', [\App\Http\Controllers\ProductionPlanController::class, 'updateStatus'])->name('production-plans.update-status');
        Route::resource('production-plans', \App\Http\Controllers\ProductionPlanController::class);

        // Operations - Quality Control
        Route::get('quality-controls/rolls/{production_roll}/details', [\App\Http\Controllers\QualityControlController::class, 'getRollDetails'])->name('quality-controls.roll-details');
        Route::resource('quality-controls', \App\Http\Controllers\QualityControlController::class);

        // Operations - Delivery / Surat Jalan
        Route::get('deliveries/customers/{customer}/orders', [\App\Http\Controllers\DeliveryController::class, 'getCustomerOrders'])->name('deliveries.customer-orders');
        Route::get('deliveries/orders/{order}/eligible-rolls', [\App\Http\Controllers\DeliveryController::class, 'getOrderEligibleRolls'])->name('deliveries.order-rolls');
        Route::patch('deliveries/{delivery}/status', [\App\Http\Controllers\DeliveryController::class, 'updateStatus'])->name('deliveries.update-status');
        Route::resource('deliveries', \App\Http\Controllers\DeliveryController::class);

        // Finance - Contract Bon / Kontrabon
        Route::get('contract-bons/billable-rolls', [\App\Http\Controllers\ContractBonController::class, 'getBillableRolls'])->name('contract-bons.billable-rolls');
        Route::patch('contract-bons/{contract_bon}/status', [\App\Http\Controllers\ContractBonController::class, 'updateStatus'])->name('contract-bons.update-status');
        Route::resource('contract-bons', \App\Http\Controllers\ContractBonController::class);

        // Operations - Machine Maintenance, Downtime & Issues
        Route::get('maintenance', [\App\Http\Controllers\MachineMaintenanceController::class, 'index'])->name('maintenance.index');
        Route::post('maintenance/schedules', [\App\Http\Controllers\MachineMaintenanceController::class, 'storeMaintenance'])->name('maintenance.store');
        Route::patch('maintenance/{maintenance}/status', [\App\Http\Controllers\MachineMaintenanceController::class, 'updateMaintenanceStatus'])->name('maintenance.update-status');
        Route::post('maintenance/downtimes', [\App\Http\Controllers\MachineMaintenanceController::class, 'storeDowntime'])->name('maintenance.downtimes.store');
        Route::patch('maintenance/downtimes/{downtime}/resolve', [\App\Http\Controllers\MachineMaintenanceController::class, 'resolveDowntime'])->name('maintenance.downtimes.resolve');
        Route::post('maintenance/issues', [\App\Http\Controllers\MachineMaintenanceController::class, 'storeIssue'])->name('maintenance.issues.store');
        Route::patch('maintenance/issues/{issue}/resolve', [\App\Http\Controllers\MachineMaintenanceController::class, 'resolveIssue'])->name('maintenance.issues.resolve');
        Route::patch('maintenance/machines/{machine}/status', [\App\Http\Controllers\MachineMaintenanceController::class, 'updateMachineStatus'])->name('maintenance.machines.update-status');

        // Material / Yarn Management
        Route::prefix('material')->name('material.')->group(function () {
            Route::get('balance', [\App\Http\Controllers\Material\YarnBatchController::class, 'balance'])->name('balance');
            Route::get('customers/{customer}/orders', [\App\Http\Controllers\Material\YarnBatchController::class, 'getCustomerOrders'])->name('customer-orders');
            Route::get('orders/{order}/items', [\App\Http\Controllers\Material\YarnBatchController::class, 'getOrderItems'])->name('order-items');
            Route::resource('batches', \App\Http\Controllers\Material\YarnBatchController::class)->except(['edit', 'update']);
            Route::get('movements', [\App\Http\Controllers\Material\YarnMovementController::class, 'index'])->name('movements.index');
            Route::post('movements', [\App\Http\Controllers\Material\YarnMovementController::class, 'store'])->name('movements.store');
        });

        // Koreksi Berat Roll (Perubahan Kritis: weight_kg)
        Route::patch('production-rolls/{production_roll}/update-weight', [\App\Http\Controllers\ProductionRollController::class, 'updateWeight'])->name('production-rolls.update-weight');

        // Security & Audit Logs (Riwayat Aktivitas & Perubahan Data Kritis)
        Route::get('audit-logs', [\App\Http\Controllers\AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::get('audit-logs/{audit_log}', [\App\Http\Controllers\AuditLogController::class, 'show'])->name('audit-logs.show');

        // System Administration (Users, Roles, Backup)
        Route::prefix('system')->name('system.')->middleware('role:OWNER,ADMIN,SUPERADMIN')->group(function () {
            Route::get('users', [\App\Http\Controllers\System\UserController::class, 'index'])->name('users.index');
            Route::post('users', [\App\Http\Controllers\System\UserController::class, 'store'])->name('users.store');
            Route::put('users/{user}', [\App\Http\Controllers\System\UserController::class, 'update'])->name('users.update');
            Route::patch('users/{user}/toggle-status', [\App\Http\Controllers\System\UserController::class, 'toggleStatus'])->name('users.toggle-status');

            Route::get('roles', [\App\Http\Controllers\System\RoleController::class, 'index'])->name('roles.index');
            Route::put('roles/{role}', [\App\Http\Controllers\System\RoleController::class, 'update'])->name('roles.update');

            Route::get('backup', [\App\Http\Controllers\System\BackupController::class, 'index'])->name('backup.index');
            Route::post('backup', [\App\Http\Controllers\System\BackupController::class, 'create'])->name('backup.create');
            Route::get('backup/{filename}/download', [\App\Http\Controllers\System\BackupController::class, 'download'])->name('backup.download');
            Route::delete('backup/{filename}', [\App\Http\Controllers\System\BackupController::class, 'destroy'])->name('backup.destroy');
        });
    });

    // Dashboard Khusus Lantai Produksi: OPERATOR
    Route::middleware('role:OPERATOR')->group(function () {
        Route::get('/operator/dashboard', [\App\Http\Controllers\DashboardController::class, 'operator'])->name('operator.dashboard');
        Route::get('/operator/roll-input', [\App\Http\Controllers\ProductionRollController::class, 'create'])->name('operator.roll-input');
    });

    // Operations - Production Rolls (Dapat diakses oleh OPERATOR, SUPERVISOR, ADMIN, SUPERADMIN, OWNER)
    Route::middleware('role:SUPERADMIN,ADMIN,SUPERVISOR,OPERATOR,OWNER')->group(function () {
        Route::get('production-rolls/plans/{production_plan}/stats', [\App\Http\Controllers\ProductionRollController::class, 'getPlanStats'])->name('production-rolls.plan-stats');
        Route::get('production-rolls/create', [\App\Http\Controllers\ProductionRollController::class, 'create'])->name('production-rolls.create');
        Route::post('production-rolls', [\App\Http\Controllers\ProductionRollController::class, 'store'])->name('production-rolls.store');
        Route::get('production-rolls', [\App\Http\Controllers\ProductionRollController::class, 'index'])->name('production-rolls.index');
        Route::get('production-rolls/{production_roll}', [\App\Http\Controllers\ProductionRollController::class, 'show'])->name('production-rolls.show');
    });

    // Rute Eksklusif OWNER (Owner-Only)
    Route::middleware('role:OWNER')->group(function () {
        Route::get('/owner/reports', [\App\Http\Controllers\DashboardController::class, 'ownerReports'])->name('owner.reports');
    });
});
