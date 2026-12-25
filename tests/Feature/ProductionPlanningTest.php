<?php

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Grammage;
use App\Models\Machine;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductionPlan;
use App\Models\Role;
use App\Models\Shift;
use App\Models\User;
use App\Models\Yarn;
use App\Models\YarnBatch;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->admin = User::where('username', 'admin')->first();

    // Pastikan Role Supervisor ada
    $supervisorRole = Role::firstOrCreate(
        ['role_name' => 'SUPERVISOR'],
        ['description' => 'Supervisor Produksi']
    );

    $this->supervisor = User::firstOrCreate(
        ['username' => 'supervisor_test'],
        [
            'name' => 'Supervisor Test',
            'role_id' => $supervisorRole->id,
            'password' => bcrypt('password123'),
            'status' => 'ACTIVE',
        ]
    );

    // Operator User
    $operatorRole = Role::firstOrCreate(
        ['role_name' => 'OPERATOR'],
        ['description' => 'Operator Lantai Mesin']
    );

    $this->operatorUser = User::firstOrCreate(
        ['username' => 'operator_test'],
        [
            'name' => 'Operator Test',
            'role_id' => $operatorRole->id,
            'password' => bcrypt('password123'),
            'status' => 'ACTIVE',
        ]
    );

    // Master Data Pendukung
    $this->customer = Customer::firstOrCreate(
        ['customer_code' => 'CST-PLN-01'],
        [
            'customer_name' => 'PT Tekstil Jaya Nusantara',
            'status' => 'ACTIVE',
            'phone' => '08123456789',
            'address' => 'Bandung, Jawa Barat'
        ]
    );

    $this->grammage = Grammage::firstOrCreate(
        ['grammage_code' => 'GRM-PLN-180'],
        [
            'value_gram' => 180.00,
            'description' => 'Kain Single Knit 180 gr',
            'status' => 'ACTIVE'
        ]
    );

    $this->yarn = Yarn::firstOrCreate(
        ['yarn_code' => 'YRN-PLN-C30'],
        [
            'yarn_name' => 'Cotton Combed 30s Super',
            'brand' => 'Indorama',
            'yarn_type' => 'Combed',
            'unit' => 'KG',
            'status' => 'ACTIVE'
        ]
    );

    $this->machine1 = Machine::firstOrCreate(
        ['machine_code' => 'M01-TEST'],
        [
            'machine_name' => 'Mayer & Cie 01',
            'brand' => 'Mayer & Cie',
            'capacity_kg_day' => 450.00,
            'status' => 'ACTIVE',
            'location' => 'Line Rajut A'
        ]
    );

    $this->machine2 = Machine::firstOrCreate(
        ['machine_code' => 'M02-TEST'],
        [
            'machine_name' => 'Terrot 02',
            'brand' => 'Terrot',
            'capacity_kg_day' => 500.00,
            'status' => 'ACTIVE',
            'location' => 'Line Rajut A'
        ]
    );

    $this->shift1 = Shift::firstOrCreate(
        ['shift_code' => 'S1-TEST'],
        [
            'shift_name' => 'Shift Pagi (1)',
            'start_time' => '06:00:00',
            'end_time' => '14:00:00'
        ]
    );

    $this->shift2 = Shift::firstOrCreate(
        ['shift_code' => 'S2-TEST'],
        [
            'shift_name' => 'Shift Siang (2)',
            'start_time' => '14:00:00',
            'end_time' => '22:00:00'
        ]
    );

    $this->employeeOperator = Employee::firstOrCreate(
        ['employee_code' => 'EMP-OP-TEST'],
        [
            'employee_name' => 'Ahmad Operator',
            'position' => 'Operator Mesin Rajut',
            'department' => 'Produksi',
            'status' => 'ACTIVE',
        ]
    );

    // Order & Order Item Terkonfirmasi
    $this->order = Order::create([
        'order_number' => Order::generateOrderNumber(),
        'customer_id' => $this->customer->id,
        'order_date' => now()->toDateString(),
        'deadline' => now()->addDays(7)->toDateString(),
        'status' => Order::STATUS_CONFIRMED,
        'created_by' => $this->admin->id,
        'approved_by' => $this->admin->id,
        'approved_at' => now(),
    ]);

    $this->orderItem = OrderItem::create([
        'order_id' => $this->order->id,
        'item_number' => 1,
        'grammage_id' => $this->grammage->id,
        'yarn_id' => $this->yarn->id,
        'target_kg' => 1000.00,
        'tariff_per_kg' => 4000.00,
        'status' => 'PENDING',
    ]);

    // Yarn Batch
    $this->yarnBatch = YarnBatch::create([
        'batch_number' => YarnBatch::generateBatchNumber(),
        'customer_id' => $this->customer->id,
        'order_id' => $this->order->id,
        'order_item_id' => $this->orderItem->id,
        'yarn_id' => $this->yarn->id,
        'received_date' => now()->toDateString(),
        'received_weight_kg' => 1200.00,
        'used_weight_kg' => 0.00,
        'remaining_weight_kg' => 1200.00,
        'status' => YarnBatch::STATUS_AVAILABLE,
        'received_by' => $this->admin->id,
    ]);
});

test('1. format nomor rencana produksi otomatis PLN-YYYY-XXXXX', function () {
    $planNumber = ProductionPlan::generatePlanNumber();
    $year = date('Y');

    expect($planNumber)->toStartWith("PLN-{$year}-")
        ->and(strlen($planNumber))->toBe(14);
});

test('2. supervisor dapat melihat halaman index jadwal produksi', function () {
    $response = $this->actingAs($this->supervisor)
        ->get(route('production-plans.index'));

    $response->assertStatus(200)
        ->assertSee('Production Planning')
        ->assertSee('Total Rencana Produksi')
        ->assertSee('Terjadwal (Planned)')
        ->assertSee('Hari Ini')
        ->assertSee('Besok');
});

test('3. supervisor dapat membuat rencana produksi dan order CONFIRMED otomatis menjadi PLANNED', function () {
    $targetDate = now()->addDay()->toDateString();

    $response = $this->actingAs($this->supervisor)
        ->post(route('production-plans.store'), [
            'order_id' => $this->order->id,
            'order_item_id' => $this->orderItem->id,
            'machine_id' => $this->machine1->id,
            'shift_id' => $this->shift1->id,
            'operator_id' => $this->employeeOperator->id,
            'yarn_batch_id' => $this->yarnBatch->id,
            'planned_date' => $targetDate,
            'planned_weight_kg' => 300.00,
            'notes' => 'Instruksi rajut kain pesanan pertama',
        ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect();

    $plan = ProductionPlan::where('order_id', $this->order->id)->first();
    expect($plan)->not->toBeNull()
        ->and($plan->status)->toBe(ProductionPlan::STATUS_PLANNED)
        ->and((float) $plan->planned_weight_kg)->toBe(300.00)
        ->and($plan->machine_id)->toBe($this->machine1->id)
        ->and($plan->shift_id)->toBe($this->shift1->id)
        ->and($plan->operator_id)->toBe($this->employeeOperator->id)
        ->and($plan->yarn_batch_id)->toBe($this->yarnBatch->id);

    // Cek bahwa status order otomatis diperbarui ke PLANNED
    $this->order->refresh();
    expect($this->order->status)->toBe(Order::STATUS_PLANNED);
});

test('4. validasi anti-bentrok: satu mesin tidak boleh dijadwalkan pada waktu/shift yang sama', function () {
    $targetDate = now()->addDays(2)->toDateString();

    // Buat planning pertama pada Machine 1 + Shift 1
    ProductionPlan::create([
        'plan_number' => ProductionPlan::generatePlanNumber(),
        'order_id' => $this->order->id,
        'order_item_id' => $this->orderItem->id,
        'machine_id' => $this->machine1->id,
        'shift_id' => $this->shift1->id,
        'planned_date' => $targetDate,
        'planned_weight_kg' => 250.00,
        'status' => ProductionPlan::STATUS_PLANNED,
        'created_by' => $this->supervisor->id,
    ]);

    // Percobaan membuat planning kedua dengan Machine 1 + Shift 1 pada tanggal yang sama
    $response = $this->actingAs($this->supervisor)
        ->from(route('production-plans.create'))
        ->post(route('production-plans.store'), [
            'order_id' => $this->order->id,
            'order_item_id' => $this->orderItem->id,
            'machine_id' => $this->machine1->id,
            'shift_id' => $this->shift1->id,
            'planned_date' => $targetDate,
            'planned_weight_kg' => 200.00,
        ]);

    $response->assertRedirect(route('production-plans.create'));
    $response->assertSessionHas('error');

    // Pastikan tidak ada duplikasi planning untuk mesin & shift tersebut
    $totalPlans = ProductionPlan::where('planned_date', $targetDate)
        ->where('machine_id', $this->machine1->id)
        ->where('shift_id', $this->shift1->id)
        ->count();

    expect($totalPlans)->toBe(1);
});

test('5. mesin yang sama DAPAT dijadwalkan pada shift yang BERBEDA di hari yang sama', function () {
    $targetDate = now()->addDays(3)->toDateString();

    // Shift 1 di Machine 1
    ProductionPlan::create([
        'plan_number' => ProductionPlan::generatePlanNumber(),
        'order_id' => $this->order->id,
        'order_item_id' => $this->orderItem->id,
        'machine_id' => $this->machine1->id,
        'shift_id' => $this->shift1->id,
        'planned_date' => $targetDate,
        'planned_weight_kg' => 200.00,
        'status' => ProductionPlan::STATUS_PLANNED,
        'created_by' => $this->supervisor->id,
    ]);

    // Shift 2 di Machine 1 pada tanggal yang sama HARUS DIPERBOLEHKAN
    $response = $this->actingAs($this->supervisor)
        ->post(route('production-plans.store'), [
            'order_id' => $this->order->id,
            'order_item_id' => $this->orderItem->id,
            'machine_id' => $this->machine1->id,
            'shift_id' => $this->shift2->id,
            'planned_date' => $targetDate,
            'planned_weight_kg' => 250.00,
        ]);

    $response->assertSessionHasNoErrors();
    $response->assertSessionMissing('error');

    $count = ProductionPlan::where('planned_date', $targetDate)
        ->where('machine_id', $this->machine1->id)
        ->count();

    expect($count)->toBe(2);
});

test('6. endpoint check-conflict mendeteksi bentrok jadwal secara real-time', function () {
    $targetDate = now()->addDays(4)->toDateString();

    $plan = ProductionPlan::create([
        'plan_number' => ProductionPlan::generatePlanNumber(),
        'order_id' => $this->order->id,
        'order_item_id' => $this->orderItem->id,
        'machine_id' => $this->machine1->id,
        'shift_id' => $this->shift1->id,
        'planned_date' => $targetDate,
        'planned_weight_kg' => 200.00,
        'status' => ProductionPlan::STATUS_PLANNED,
        'created_by' => $this->supervisor->id,
    ]);

    // Cek bentrok (harus true)
    $responseConflict = $this->actingAs($this->supervisor)
        ->getJson(route('production-plans.check-conflict', [
            'date' => $targetDate,
            'machine_id' => $this->machine1->id,
            'shift_id' => $this->shift1->id,
        ]));

    $responseConflict->assertOk()
        ->assertJson([
            'conflict' => true,
            'plan_number' => $plan->plan_number,
        ]);

    // Cek tanpa bentrok pada shift berbeda (harus false)
    $responseNoConflict = $this->actingAs($this->supervisor)
        ->getJson(route('production-plans.check-conflict', [
            'date' => $targetDate,
            'machine_id' => $this->machine1->id,
            'shift_id' => $this->shift2->id,
        ]));

    $responseNoConflict->assertOk()
        ->assertJson(['conflict' => false]);
});

test('7. filter per tanggal pada daftar rencana produksi berfungsi dengan benar', function () {
    $today = now()->toDateString();
    $tomorrow = now()->addDay()->toDateString();

    $planToday = ProductionPlan::create([
        'plan_number' => ProductionPlan::generatePlanNumber(),
        'order_id' => $this->order->id,
        'order_item_id' => $this->orderItem->id,
        'machine_id' => $this->machine1->id,
        'shift_id' => $this->shift1->id,
        'planned_date' => $today,
        'planned_weight_kg' => 150.00,
        'status' => ProductionPlan::STATUS_PLANNED,
        'created_by' => $this->supervisor->id,
    ]);

    $planTomorrow = ProductionPlan::create([
        'plan_number' => ProductionPlan::generatePlanNumber(),
        'order_id' => $this->order->id,
        'order_item_id' => $this->orderItem->id,
        'machine_id' => $this->machine2->id,
        'shift_id' => $this->shift1->id,
        'planned_date' => $tomorrow,
        'planned_weight_kg' => 250.00,
        'status' => ProductionPlan::STATUS_PLANNED,
        'created_by' => $this->supervisor->id,
    ]);

    // Filter tanggal hari ini
    $responseToday = $this->actingAs($this->supervisor)
        ->get(route('production-plans.index', ['date' => $today]));

    $responseToday->assertOk()
        ->assertSee($planToday->plan_number)
        ->assertDontSee($planTomorrow->plan_number);

    // Filter tanggal besok
    $responseTomorrow = $this->actingAs($this->supervisor)
        ->get(route('production-plans.index', ['date' => $tomorrow]));

    $responseTomorrow->assertOk()
        ->assertSee($planTomorrow->plan_number)
        ->assertDontSee($planToday->plan_number);
});

test('8. supervisor dapat mengubah planning sebelum produksi dimulai', function () {
    $plan = ProductionPlan::create([
        'plan_number' => ProductionPlan::generatePlanNumber(),
        'order_id' => $this->order->id,
        'order_item_id' => $this->orderItem->id,
        'machine_id' => $this->machine1->id,
        'shift_id' => $this->shift1->id,
        'planned_date' => now()->addDays(5)->toDateString(),
        'planned_weight_kg' => 200.00,
        'status' => ProductionPlan::STATUS_PLANNED,
        'created_by' => $this->supervisor->id,
    ]);

    expect($plan->canBeEdited())->toBeTrue();

    // Halaman form edit
    $responseEdit = $this->actingAs($this->supervisor)
        ->get(route('production-plans.edit', $plan));

    $responseEdit->assertOk()
        ->assertSee('Ubah Rencana Produksi')
        ->assertSee($plan->plan_number);

    // Update target berat dan alokasikan ke machine2
    $responseUpdate = $this->actingAs($this->supervisor)
        ->put(route('production-plans.update', $plan), [
            'order_id' => $this->order->id,
            'order_item_id' => $this->orderItem->id,
            'machine_id' => $this->machine2->id,
            'shift_id' => $this->shift2->id,
            'planned_date' => now()->addDays(5)->toDateString(),
            'planned_weight_kg' => 380.00,
            'notes' => 'Diubah ke mesin 2 shift sore',
        ]);

    $responseUpdate->assertRedirect(route('production-plans.show', $plan));

    $plan->refresh();
    expect((float) $plan->planned_weight_kg)->toBe(380.00)
        ->and($plan->machine_id)->toBe($this->machine2->id)
        ->and($plan->shift_id)->toBe($this->shift2->id)
        ->and($plan->notes)->toBe('Diubah ke mesin 2 shift sore');
});

test('9. update planning mengecualikan ID planning sendiri sehingga tidak salah mendeteksi bentrok dirinya sendiri', function () {
    $targetDate = now()->addDays(6)->toDateString();

    $plan = ProductionPlan::create([
        'plan_number' => ProductionPlan::generatePlanNumber(),
        'order_id' => $this->order->id,
        'order_item_id' => $this->orderItem->id,
        'machine_id' => $this->machine1->id,
        'shift_id' => $this->shift1->id,
        'planned_date' => $targetDate,
        'planned_weight_kg' => 200.00,
        'status' => ProductionPlan::STATUS_PLANNED,
        'created_by' => $this->supervisor->id,
    ]);

    // Update bobot tanpa mengubah mesin & shift (tidak boleh dianggap bentrok dengan dirinya sendiri)
    $response = $this->actingAs($this->supervisor)
        ->put(route('production-plans.update', $plan), [
            'order_id' => $this->order->id,
            'order_item_id' => $this->orderItem->id,
            'machine_id' => $this->machine1->id,
            'shift_id' => $this->shift1->id,
            'planned_date' => $targetDate,
            'planned_weight_kg' => 320.00,
        ]);

    $response->assertSessionHasNoErrors();
    $response->assertSessionMissing('error');

    $plan->refresh();
    expect((float) $plan->planned_weight_kg)->toBe(320.00);
});

test('10. supervisor dapat memajukan tahapan status rencana produksi (PLANNED -> IN_PROGRESS -> COMPLETED)', function () {
    $plan = ProductionPlan::create([
        'plan_number' => ProductionPlan::generatePlanNumber(),
        'order_id' => $this->order->id,
        'order_item_id' => $this->orderItem->id,
        'machine_id' => $this->machine1->id,
        'shift_id' => $this->shift1->id,
        'planned_date' => now()->toDateString(),
        'planned_weight_kg' => 100.00,
        'status' => ProductionPlan::STATUS_PLANNED,
        'created_by' => $this->supervisor->id,
    ]);

    // Transisi ke IN_PROGRESS
    $responseProgress = $this->actingAs($this->supervisor)
        ->from(route('production-plans.show', $plan))
        ->patch(route('production-plans.update-status', $plan), [
            'status' => ProductionPlan::STATUS_IN_PROGRESS,
        ]);

    $responseProgress->assertRedirect(route('production-plans.show', $plan));
    $plan->refresh();
    expect($plan->status)->toBe(ProductionPlan::STATUS_IN_PROGRESS);

    // Transisi ke COMPLETED
    $responseComplete = $this->actingAs($this->supervisor)
        ->from(route('production-plans.show', $plan))
        ->patch(route('production-plans.update-status', $plan), [
            'status' => ProductionPlan::STATUS_COMPLETED,
        ]);

    $responseComplete->assertRedirect(route('production-plans.show', $plan));
    $plan->refresh();
    expect($plan->status)->toBe(ProductionPlan::STATUS_COMPLETED);
});

test('11. role OPERATOR tidak diizinkan membuat atau mengubah production plan', function () {
    // Operator mencoba membuka create plan
    $responseCreate = $this->actingAs($this->operatorUser)
        ->get(route('production-plans.create'));

    $responseCreate->assertStatus(403);

    // Operator mencoba membuat plan
    $responseStore = $this->actingAs($this->operatorUser)
        ->post(route('production-plans.store'), [
            'order_id' => $this->order->id,
            'order_item_id' => $this->orderItem->id,
            'machine_id' => $this->machine1->id,
            'shift_id' => $this->shift1->id,
            'planned_date' => now()->toDateString(),
            'planned_weight_kg' => 100.00,
        ]);

    $responseStore->assertStatus(403);
});
