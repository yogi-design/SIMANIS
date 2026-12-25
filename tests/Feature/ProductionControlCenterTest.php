<?php

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Grammage;
use App\Models\Machine;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductionPlan;
use App\Models\ProductionRoll;
use App\Models\QualityControl;
use App\Models\Role;
use App\Models\Shift;
use App\Models\Tariff;
use App\Models\User;
use App\Models\Yarn;
use App\Models\YarnBatch;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(DatabaseTransactions::class);

test('phase 12 control center displays all 12 core kpi metrics, 8 analytical sections, and filter options', function () {
    $admin = User::where('username', 'admin')->first();

    $response = $this->actingAs($admin)->get('/dashboard');

    $response->assertStatus(200);

    // 12 Core KPI Metrics
    $response->assertSee('Active Orders');
    $response->assertSee('Production Today');
    $response->assertSee('Production This Month');
    $response->assertSee('Total Target');
    $response->assertSee('Target Achievement');
    $response->assertSee('Remaining Target');
    $response->assertSee('Running Machines');
    $response->assertSee('Machines Down');
    $response->assertSee('Pending QC');
    $response->assertSee('Ready to Ship');
    $response->assertSee('Material Balance');
    $response->assertSee('Contract Bon This Month');

    // 8 Analytical Sections
    $response->assertSee('PRODUCTION BY CUSTOMER');
    $response->assertSee('PRODUCTION BY MACHINE');
    $response->assertSee('PRODUCTION BY SHIFT');
    $response->assertSee('ORDER PROGRESS');
    $response->assertSee('MACHINE STATUS');
    $response->assertSee('QC STATUS');
    $response->assertSee('DELIVERY STATUS');
    $response->assertSee('CONTRACT BON SUMMARY');

    // Period Filters
    $response->assertSee('Today');
    $response->assertSee('This Week');
    $response->assertSee('This Month');
    $response->assertSee('Custom Date Range');
});

test('phase 12 control center handles period filters correctly', function () {
    $admin = User::where('username', 'admin')->first();

    // 1. Filter: Today
    $responseToday = $this->actingAs($admin)->get('/dashboard?filter=today');
    $responseToday->assertStatus(200);
    $responseToday->assertSee('Hari Ini');

    // 2. Filter: This Week
    $responseWeek = $this->actingAs($admin)->get('/dashboard?filter=this_week');
    $responseWeek->assertStatus(200);
    $responseWeek->assertSee('Minggu Ini');

    // 3. Filter: This Month
    $responseMonth = $this->actingAs($admin)->get('/dashboard?filter=this_month');
    $responseMonth->assertStatus(200);
    $responseMonth->assertSee('Bulan Ini');

    // 4. Filter: Custom Date Range
    $responseCustom = $this->actingAs($admin)->get('/dashboard?filter=custom&start_date=2026-10-01&end_date=2026-10-15');
    $responseCustom->assertStatus(200);
    $responseCustom->assertSee('2026-10-01');
    $responseCustom->assertSee('2026-10-15');
});

test('phase 12 control center calculates real database data correctly', function () {
    $admin = User::where('username', 'admin')->first();

    // Setup master data
    $customer = Customer::create([
        'customer_code' => 'CST-P12-TEST',
        'customer_name' => 'PT Maklon Rajut Sejahtera P12',
        'status' => 'ACTIVE',
        'phone' => '0812999888',
    ]);

    $grammage = Grammage::firstOrCreate(
        ['grammage_code' => 'GRM-P12-200'],
        ['value_gram' => 200.0, 'description' => 'Single Knit 200', 'status' => 'ACTIVE']
    );

    $yarn = Yarn::firstOrCreate(
        ['yarn_code' => 'YRN-P12-C24S'],
        ['yarn_name' => 'Cotton Combed 24s P12', 'brand' => 'Indorama', 'yarn_type' => 'Combed', 'unit' => 'KG', 'status' => 'ACTIVE']
    );

    $tariff = Tariff::create([
        'customer_id' => $customer->id,
        'grammage_id' => $grammage->id,
        'tariff_per_kg' => 3500.00,
        'effective_date' => today()->subMonth(),
        'status' => 'ACTIVE',
    ]);

    $machine = Machine::where('machine_code', 'M01')->first();
    $shift = Shift::first();

    // 1. Buat Active Order
    $order = Order::create([
        'order_number' => 'ORD-' . date('Y') . '-99912',
        'customer_id' => $customer->id,
        'order_date' => today(),
        'deadline' => today()->addDays(7),
        'status' => 'IN_PRODUCTION',
        'created_by' => $admin->id,
    ]);

    $orderItem = OrderItem::create([
        'order_id' => $order->id,
        'item_number' => 1,
        'grammage_id' => $grammage->id,
        'yarn_id' => $yarn->id,
        'tariff_id' => $tariff->id,
        'target_kg' => 1000.00,
        'tariff_per_kg' => 3500.00,
        'status' => 'IN_PRODUCTION',
    ]);

    // 2. Buat Material Yarn Batch
    $yarnBatch = YarnBatch::create([
        'batch_number' => 'YB-' . date('Y') . '-99912',
        'yarn_id' => $yarn->id,
        'customer_id' => $customer->id,
        'received_weight_kg' => 1200.00,
        'remaining_weight_kg' => 1100.00,
        'status' => 'ACTIVE',
        'received_date' => today(),
    ]);

    $employee = Employee::firstOrCreate(
        ['employee_code' => 'EMP-P12-OP'],
        [
            'employee_name' => 'Operator P12 Test',
            'position' => 'Operator Mesin',
            'department' => 'Produksi',
            'status' => 'ACTIVE',
        ]
    );

    $plan = ProductionPlan::create([
        'plan_number' => 'PLN-' . date('Ymd') . '-99912',
        'order_id' => $order->id,
        'order_item_id' => $orderItem->id,
        'machine_id' => $machine->id,
        'shift_id' => $shift->id,
        'operator_id' => $employee->id,
        'yarn_batch_id' => $yarnBatch->id,
        'planned_date' => today(),
        'planned_weight_kg' => 200.00,
        'status' => ProductionPlan::STATUS_PLANNED,
        'created_by' => $admin->id,
    ]);

    // 3. Buat Production Roll Hari Ini
    $roll = ProductionRoll::create([
        'roll_number' => 'ROLL-' . date('Ymd') . '-99912',
        'order_id' => $order->id,
        'order_item_id' => $orderItem->id,
        'production_plan_id' => $plan->id,
        'machine_id' => $machine->id,
        'shift_id' => $shift->id,
        'operator_id' => $employee->id,
        'production_datetime' => now(),
        'weight_kg' => 75.50,
        'status' => 'ACTIVE',
    ]);

    // 4. Buat QC PASS
    QualityControl::create([
        'roll_id' => $roll->id,
        'qc_date' => today(),
        'qc_by' => $admin->id,
        'hole_count' => 0,
        'broken_needle_length' => 0.00,
        'result' => 'PASS',
    ]);

    $response = $this->actingAs($admin)->get('/dashboard?filter=today');

    $response->assertStatus(200);

    // Verifikasi data real di-render di halaman
    $response->assertSee('PT Maklon Rajut Sejahtera P12');
    $response->assertSee($order->order_number);
    $response->assertSee('75.5'); // Roll weight
});

test('operator cannot access managerial control center dashboard and gets 403 forbidden', function () {
    $operatorRole = Role::where('role_code', Role::OPERATOR)->first();

    $operatorUser = User::create([
        'role_id' => $operatorRole->id,
        'username' => 'op_control_center_test',
        'password' => Hash::make('password123'),
        'status' => 'ACTIVE',
    ]);

    $response = $this->actingAs($operatorUser)->get('/dashboard');
    $response->assertStatus(403);
});
