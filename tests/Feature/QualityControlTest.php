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
use App\Models\User;
use App\Models\Yarn;
use App\Models\YarnBatch;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->admin = User::where('username', 'admin')->first();

    // Supervisor User
    $supervisorRole = Role::firstOrCreate(
        ['role_name' => 'SUPERVISOR'],
        ['description' => 'Supervisor Produksi & QC']
    );

    $this->supervisor = User::firstOrCreate(
        ['username' => 'supervisor_qc_test'],
        [
            'name' => 'Supervisor QC',
            'role_id' => $supervisorRole->id,
            'password' => bcrypt('password123'),
            'status' => 'ACTIVE',
        ]
    );

    // Operator User (Unauthorized for QC)
    $operatorRole = Role::firstOrCreate(
        ['role_name' => 'OPERATOR'],
        ['description' => 'Operator']
    );

    $this->operator = User::firstOrCreate(
        ['username' => 'operator_qc_test'],
        [
            'name' => 'Operator Mesin',
            'role_id' => $operatorRole->id,
            'password' => bcrypt('password123'),
            'status' => 'ACTIVE',
        ]
    );

    // Master Data
    $this->customer = Customer::firstOrCreate(
        ['customer_code' => 'CST-QC-01'],
        [
            'customer_name' => 'PT Tekstil Jaya QC',
            'status' => 'ACTIVE',
            'phone' => '08123456789',
            'address' => 'Bandung'
        ]
    );

    $this->grammage = Grammage::firstOrCreate(
        ['grammage_code' => 'GRM-QC-180'],
        [
            'value_gram' => 180.00,
            'description' => 'Single Knit 180 gr',
            'status' => 'ACTIVE'
        ]
    );

    $this->yarn = Yarn::firstOrCreate(
        ['yarn_code' => 'YRN-QC-C30S'],
        [
            'yarn_name' => 'Cotton Combed 30s',
            'brand' => 'Indorama',
            'yarn_type' => 'Combed',
            'unit' => 'KG',
            'status' => 'ACTIVE'
        ]
    );

    $this->machine = Machine::firstOrCreate(
        ['machine_code' => 'M01-QC'],
        [
            'machine_name' => 'Mayer Circular QC',
            'brand' => 'Mayer',
            'capacity_kg_day' => 400.00,
            'status' => 'ACTIVE',
            'location' => 'Line 1'
        ]
    );

    $this->shift = Shift::firstOrCreate(
        ['shift_code' => 'S1-QC'],
        [
            'shift_name' => 'Shift Pagi QC',
            'start_time' => '06:00:00',
            'end_time' => '14:00:00'
        ]
    );

    $this->employee = Employee::firstOrCreate(
        ['employee_code' => 'EMP-QC-OP'],
        [
            'employee_name' => 'Rahmat Operator',
            'position' => 'Operator',
            'department' => 'Produksi',
            'status' => 'ACTIVE',
        ]
    );

    // Order & Order Item
    $this->order = Order::create([
        'order_number' => Order::generateOrderNumber(),
        'customer_id' => $this->customer->id,
        'order_date' => now()->toDateString(),
        'deadline' => now()->addDays(5)->toDateString(),
        'status' => Order::STATUS_IN_PRODUCTION,
        'created_by' => $this->admin->id,
    ]);

    $this->orderItem = OrderItem::create([
        'order_id' => $this->order->id,
        'item_number' => 1,
        'grammage_id' => $this->grammage->id,
        'yarn_id' => $this->yarn->id,
        'target_kg' => 600.00,
        'tariff_per_kg' => 4500.00,
        'status' => 'IN_PRODUCTION',
    ]);

    $this->plan = ProductionPlan::create([
        'plan_number' => ProductionPlan::generatePlanNumber(),
        'order_id' => $this->order->id,
        'order_item_id' => $this->orderItem->id,
        'machine_id' => $this->machine->id,
        'shift_id' => $this->shift->id,
        'operator_id' => $this->employee->id,
        'planned_date' => now()->toDateString(),
        'planned_weight_kg' => 300.00,
        'status' => ProductionPlan::STATUS_IN_PROGRESS,
        'created_by' => $this->admin->id,
    ]);

    // Production Roll yang siap diinspeksi (Pending QC)
    $this->roll = ProductionRoll::create([
        'roll_number' => ProductionRoll::generateRollNumber(),
        'production_plan_id' => $this->plan->id,
        'order_id' => $this->order->id,
        'order_item_id' => $this->orderItem->id,
        'machine_id' => $this->machine->id,
        'shift_id' => $this->shift->id,
        'operator_id' => $this->employee->id,
        'production_datetime' => now(),
        'weight_kg' => 25.50,
        'status' => ProductionRoll::STATUS_PRODUCED,
        'created_by' => $this->admin->id,
    ]);
});

test('1. supervisor dapat melihat daftar Quality Control dan tab Pending, Passed, Hold, Rejected, Rework', function () {
    $response = $this->actingAs($this->supervisor)
        ->get(route('quality-controls.index'));

    $response->assertStatus(200)
        ->assertSee('Quality Control')
        ->assertSee('Pending QC')
        ->assertSee('Passed')
        ->assertSee('Hold')
        ->assertSee('Rejected')
        ->assertSee('Rework');
});

test('2. roll yang baru diproduksi otomatis muncul di tab Pending QC', function () {
    $response = $this->actingAs($this->supervisor)
        ->get(route('quality-controls.index', ['tab' => 'pending']));

    $response->assertStatus(200)
        ->assertSee($this->roll->roll_number)
        ->assertSee('MENUNGGU QC')
        ->assertSee('Periksa QC');
});

test('3. inspeksi QC berhasil disimpan dengan keputusan PASS dan memenuhi syarat delivery', function () {
    $response = $this->actingAs($this->supervisor)
        ->post(route('quality-controls.store'), [
            'roll_id' => $this->roll->id,
            'qc_date' => now()->format('Y-m-d H:i:s'),
            'hole_count' => 0,
            'broken_needle_length' => 0.00,
            'result' => QualityControl::RESULT_PASS,
            'notes' => 'Kain sangat bersih tanpa cacat jarum',
        ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect();

    $qc = QualityControl::where('roll_id', $this->roll->id)->first();
    expect($qc)->not->toBeNull()
        ->and($qc->result)->toBe('PASS')
        ->and($qc->hole_count)->toBe(0)
        ->and((float) $qc->broken_needle_length)->toBe(0.00)
        ->and($qc->isEligibleForDelivery())->toBeTrue();

    // Roll status terupdate ke PASSED
    $this->roll->refresh();
    expect($this->roll->status)->toBe(ProductionRoll::STATUS_PASSED)
        ->and($this->roll->isEligibleForDelivery())->toBeTrue();
});

test('4. aturan bisnis: status HOLD, REJECT, dan REWORK TIDAK BOLEH masuk proses delivery normal', function () {
    // 1. Status HOLD
    $qcHold = QualityControl::create([
        'roll_id' => $this->roll->id,
        'qc_date' => now(),
        'result' => QualityControl::RESULT_HOLD,
        'notes' => 'Timbul garis jarum samar',
    ]);
    expect($qcHold->isEligibleForDelivery())->toBeFalse()
        ->and($this->roll->isEligibleForDelivery())->toBeFalse();

    // 2. Status REJECT
    $qcReject = QualityControl::create([
        'roll_id' => $this->roll->id,
        'qc_date' => now(),
        'result' => QualityControl::RESULT_REJECT,
        'hole_count' => 5,
        'notes' => 'Lubang banyak',
    ]);
    expect($qcReject->isEligibleForDelivery())->toBeFalse();

    // 3. Status REWORK
    $qcRework = QualityControl::create([
        'roll_id' => $this->roll->id,
        'qc_date' => now(),
        'result' => QualityControl::RESULT_REWORK,
        'notes' => 'Perlu cabut garis benang',
    ]);
    expect($qcRework->isEligibleForDelivery())->toBeFalse();
});

test('5. QC hanya dapat dilakukan terhadap production roll (validasi roll_id wajib)', function () {
    $response = $this->actingAs($this->supervisor)
        ->post(route('quality-controls.store'), [
            'roll_id' => null,
            'qc_date' => now()->format('Y-m-d H:i:s'),
            'result' => 'PASS',
        ]);

    $response->assertSessionHasErrors('roll_id');
});

test('6. validasi hasil QC: result wajib salah satu dari HOLD, PASS, REJECT, REWORK', function () {
    $response = $this->actingAs($this->supervisor)
        ->post(route('quality-controls.store'), [
            'roll_id' => $this->roll->id,
            'qc_date' => now()->format('Y-m-d H:i:s'),
            'result' => 'INVALID_STATUS',
        ]);

    $response->assertSessionHasErrors('result');
});

test('7. endpoint getRollDetails mengembalikan spesifikasi roll secara akurat untuk preview form', function () {
    $response = $this->actingAs($this->supervisor)
        ->getJson(route('quality-controls.roll-details', $this->roll));

    $response->assertOk()
        ->assertJson([
            'id' => $this->roll->id,
            'roll_number' => $this->roll->roll_number,
            'weight_kg' => 25.50,
            'order_number' => $this->order->order_number,
            'customer_name' => $this->customer->customer_name,
            'machine_code' => $this->machine->machine_code,
        ]);
});

test('8. detail inspeksi QC menampilkan informasi lengkap dan banner status kelayakan delivery', function () {
    $qc = QualityControl::create([
        'roll_id' => $this->roll->id,
        'qc_date' => now(),
        'qc_by' => $this->supervisor->id,
        'hole_count' => 0,
        'broken_needle_length' => 0.00,
        'result' => QualityControl::RESULT_PASS,
        'notes' => 'Pemeriksaan standar grade A',
    ]);

    $response = $this->actingAs($this->supervisor)
        ->get(route('quality-controls.show', $qc));

    $response->assertStatus(200)
        ->assertSee($this->roll->roll_number)
        ->assertSee('PASS')
        ->assertSee('MEMENUHI SYARAT PENGIRIMAN')
        ->assertSee('Pemeriksaan standar grade A');
});

test('9. update inspeksi QC berhasil memperbarui evaluasi dan catatan', function () {
    $qc = QualityControl::create([
        'roll_id' => $this->roll->id,
        'qc_date' => now(),
        'qc_by' => $this->supervisor->id,
        'hole_count' => 2,
        'broken_needle_length' => 3.50,
        'result' => QualityControl::RESULT_HOLD,
        'notes' => 'Menunggu verifikasi teknisi',
    ]);

    // Evaluasi ulang menjadi REWORK
    $response = $this->actingAs($this->supervisor)
        ->put(route('quality-controls.update', $qc), [
            'qc_date' => now()->format('Y-m-d H:i:s'),
            'hole_count' => 2,
            'broken_needle_length' => 3.50,
            'result' => QualityControl::RESULT_REWORK,
            'notes' => 'Diputuskan untuk rework',
        ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect(route('quality-controls.show', $qc));

    $qc->refresh();
    expect($qc->result)->toBe('REWORK')
        ->and($qc->notes)->toBe('Diputuskan untuk rework');
});

test('10. role OPERATOR tidak diizinkan membuat inspeksi QC (403 Forbidden)', function () {
    $response = $this->actingAs($this->operator)
        ->get(route('quality-controls.create'));

    $response->assertStatus(403);

    $responseStore = $this->actingAs($this->operator)
        ->post(route('quality-controls.store'), [
            'roll_id' => $this->roll->id,
            'qc_date' => now()->format('Y-m-d H:i:s'),
            'result' => 'PASS',
        ]);

    $responseStore->assertStatus(403);
});
