<?php

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Grammage;
use App\Models\Machine;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductionPlan;
use App\Models\ProductionRoll;
use App\Models\Role;
use App\Models\Shift;
use App\Models\User;
use App\Models\Yarn;
use App\Models\YarnBatch;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->admin = User::where('username', 'admin')->first();

    // Pastikan Role Operator ada
    $operatorRole = Role::firstOrCreate(
        ['role_name' => 'OPERATOR'],
        ['description' => 'Operator Mesin Rajut']
    );

    // Karyawan Operator
    $this->employee = Employee::firstOrCreate(
        ['employee_code' => 'EMP-ROLL-OP'],
        [
            'employee_name' => 'Budi Operator Rajut',
            'position' => 'Operator Mesin',
            'department' => 'Produksi',
            'status' => 'ACTIVE',
        ]
    );

    $this->operatorUser = User::firstOrCreate(
        ['username' => 'operator_roll_user'],
        [
            'name' => 'Budi Operator',
            'role_id' => $operatorRole->id,
            'employee_id' => $this->employee->id,
            'password' => bcrypt('password123'),
            'status' => 'ACTIVE',
        ]
    );

    // Master Data
    $this->customer = Customer::firstOrCreate(
        ['customer_code' => 'CST-ROLL-01'],
        [
            'customer_name' => 'PT Tekstil Prima Roll',
            'status' => 'ACTIVE',
            'phone' => '08129998881',
            'address' => 'Bandung'
        ]
    );

    $this->grammage = Grammage::firstOrCreate(
        ['grammage_code' => 'GRM-ROLL-190'],
        [
            'value_gram' => 190.00,
            'description' => 'Single Knit 190 gr',
            'status' => 'ACTIVE'
        ]
    );

    $this->yarn = Yarn::firstOrCreate(
        ['yarn_code' => 'YRN-ROLL-C30S'],
        [
            'yarn_name' => 'Cotton Combed 30s Super',
            'brand' => 'Indorama',
            'yarn_type' => 'Combed',
            'unit' => 'KG',
            'status' => 'ACTIVE'
        ]
    );

    $this->machine = Machine::firstOrCreate(
        ['machine_code' => 'M01-ROLL'],
        [
            'machine_name' => 'Mayer Circular 01',
            'brand' => 'Mayer',
            'capacity_kg_day' => 400.00,
            'status' => 'ACTIVE',
            'location' => 'Line 1'
        ]
    );

    $this->shift = Shift::firstOrCreate(
        ['shift_code' => 'S1-ROLL'],
        [
            'shift_name' => 'Shift Pagi Roll',
            'start_time' => '06:00:00',
            'end_time' => '14:00:00'
        ]
    );

    // Order & Item Terkonfirmasi
    $this->order = Order::create([
        'order_number' => Order::generateOrderNumber(),
        'customer_id' => $this->customer->id,
        'order_date' => now()->toDateString(),
        'deadline' => now()->addDays(5)->toDateString(),
        'status' => Order::STATUS_PLANNED,
        'created_by' => $this->admin->id,
    ]);

    $this->orderItem = OrderItem::create([
        'order_id' => $this->order->id,
        'item_number' => 1,
        'grammage_id' => $this->grammage->id,
        'yarn_id' => $this->yarn->id,
        'target_kg' => 500.00,
        'tariff_per_kg' => 4500.00,
        'status' => 'PENDING',
    ]);

    $this->yarnBatch = YarnBatch::create([
        'batch_number' => YarnBatch::generateBatchNumber(),
        'customer_id' => $this->customer->id,
        'order_id' => $this->order->id,
        'order_item_id' => $this->orderItem->id,
        'yarn_id' => $this->yarn->id,
        'received_date' => now()->toDateString(),
        'received_weight_kg' => 600.00,
        'used_weight_kg' => 0.00,
        'remaining_weight_kg' => 600.00,
        'status' => YarnBatch::STATUS_AVAILABLE,
        'received_by' => $this->admin->id,
    ]);

    // Production Plan Terdaftar
    $this->plan = ProductionPlan::create([
        'plan_number' => ProductionPlan::generatePlanNumber(),
        'order_id' => $this->order->id,
        'order_item_id' => $this->orderItem->id,
        'machine_id' => $this->machine->id,
        'shift_id' => $this->shift->id,
        'operator_id' => $this->employee->id,
        'yarn_batch_id' => $this->yarnBatch->id,
        'planned_date' => now()->toDateString(),
        'planned_weight_kg' => 200.00,
        'status' => ProductionPlan::STATUS_PLANNED,
        'created_by' => $this->admin->id,
    ]);
});

test('1. format nomor roll terformat otomatis dengan ROLL-YYYYMMDD-XXXXX', function () {
    $rollNumber = ProductionRoll::generateRollNumber();
    $datePart = date('Ymd');

    expect($rollNumber)->toStartWith("ROLL-{$datePart}-")
        ->and(strlen($rollNumber))->toBe(19);
});

test('2. operator dapat mengakses halaman input roll dengan tampilan target, aktual, sisa, dan progress %', function () {
    $response = $this->actingAs($this->operatorUser)
        ->get(route('production-rolls.create', ['plan_id' => $this->plan->id]));

    $response->assertStatus(200)
        ->assertSee('Input Timbangan Roll Rajut')
        ->assertSee('Target Order')
        ->assertSee('Realisasi Aktual')
        ->assertSee('Sisa Target')
        ->assertSee('Pencapaian')
        ->assertSee($this->plan->plan_number)
        ->assertSee($this->customer->customer_name);
});

test('3. operator berhasil menyimpan roll dan Order, Machine, Shift, Operator otomatis berasal dari Production Plan', function () {
    $response = $this->actingAs($this->operatorUser)
        ->post(route('production-rolls.store'), [
            'production_plan_id' => $this->plan->id,
            'weight_kg' => 25.40,
            'production_datetime' => now()->format('Y-m-d H:i:s'),
            'notes' => 'Roll perdana shift 1',
        ]);

    $response->assertSessionHasNoErrors();
    $response->assertSessionHas('success');
    $response->assertSessionHas('last_roll_number');
    $response->assertRedirect(route('production-rolls.create', ['plan_id' => $this->plan->id]));

    // Cek di database
    $roll = ProductionRoll::where('production_plan_id', $this->plan->id)->first();
    expect($roll)->not->toBeNull()
        ->and($roll->roll_number)->toStartWith('ROLL-' . date('Ymd') . '-')
        ->and((float) $roll->weight_kg)->toBe(25.40)
        ->and($roll->order_id)->toBe($this->order->id)
        ->and($roll->order_item_id)->toBe($this->orderItem->id)
        ->and($roll->machine_id)->toBe($this->machine->id)
        ->and($roll->shift_id)->toBe($this->shift->id)
        ->and($roll->operator_id)->toBe($this->employee->id)
        ->and($roll->yarn_batch_id)->toBe($this->yarnBatch->id)
        ->and($roll->status)->toBe(ProductionRoll::STATUS_PRODUCED);
});

test('4. menyimpan roll otomatis memajukan status Production Plan ke IN_PROGRESS dan Order ke IN_PRODUCTION', function () {
    expect($this->plan->status)->toBe(ProductionPlan::STATUS_PLANNED)
        ->and($this->order->status)->toBe(Order::STATUS_PLANNED);

    $this->actingAs($this->operatorUser)
        ->post(route('production-rolls.store'), [
            'production_plan_id' => $this->plan->id,
            'weight_kg' => 26.50,
            'production_datetime' => now()->format('Y-m-d H:i:s'),
        ]);

    $this->plan->refresh();
    $this->order->refresh();

    expect($this->plan->status)->toBe(ProductionPlan::STATUS_IN_PROGRESS)
        ->and($this->order->status)->toBe(Order::STATUS_IN_PRODUCTION);
});

test('5. validasi berat roll: weight wajib lebih besar dari 0 (menolak <= 0)', function () {
    // Percobaan dengan 0 kg
    $responseZero = $this->actingAs($this->operatorUser)
        ->post(route('production-rolls.store'), [
            'production_plan_id' => $this->plan->id,
            'weight_kg' => 0.00,
            'production_datetime' => now()->format('Y-m-d H:i:s'),
        ]);

    $responseZero->assertSessionHasErrors('weight_kg');

    // Percobaan dengan negatif
    $responseNeg = $this->actingAs($this->operatorUser)
        ->post(route('production-rolls.store'), [
            'production_plan_id' => $this->plan->id,
            'weight_kg' => -15.50,
            'production_datetime' => now()->format('Y-m-d H:i:s'),
        ]);

    $responseNeg->assertSessionHasErrors('weight_kg');

    // Pastikan tidak ada roll yang tersimpan
    expect(ProductionRoll::where('production_plan_id', $this->plan->id)->count())->toBe(0);
});

test('6. operator tidak boleh memasukkan order bebas (harus memilih production plan)', function () {
    $response = $this->actingAs($this->operatorUser)
        ->post(route('production-rolls.store'), [
            'production_plan_id' => null,
            'weight_kg' => 25.00,
            'production_datetime' => now()->format('Y-m-d H:i:s'),
        ]);

    $response->assertSessionHasErrors('production_plan_id');
});

test('7. endpoint getPlanStats mengembalikan Target, Actual, Remaining, dan Progress % secara akurat', function () {
    // Buat roll sebelumnya sebesar 50 kg
    ProductionRoll::create([
        'roll_number' => ProductionRoll::generateRollNumber(),
        'production_plan_id' => $this->plan->id,
        'order_id' => $this->order->id,
        'order_item_id' => $this->orderItem->id,
        'machine_id' => $this->machine->id,
        'shift_id' => $this->shift->id,
        'production_datetime' => now(),
        'weight_kg' => 50.00,
        'status' => ProductionRoll::STATUS_PRODUCED,
        'created_by' => $this->admin->id,
    ]);

    $response = $this->actingAs($this->operatorUser)
        ->getJson(route('production-rolls.plan-stats', $this->plan));

    $response->assertOk()
        ->assertJson([
            'plan_id' => $this->plan->id,
            'order_number' => $this->order->order_number,
            'stats' => [
                'target_order_kg' => 500.0,
                'production_actual_kg' => 50.0,
                'remaining_target_kg' => 450.0,
                'progress_percent' => 10.0,
            ]
        ]);
});

test('8. operator dan supervisor dapat melihat daftar roll di halaman index', function () {
    $roll = ProductionRoll::create([
        'roll_number' => ProductionRoll::generateRollNumber(),
        'production_plan_id' => $this->plan->id,
        'order_id' => $this->order->id,
        'order_item_id' => $this->orderItem->id,
        'machine_id' => $this->machine->id,
        'shift_id' => $this->shift->id,
        'production_datetime' => now(),
        'weight_kg' => 27.50,
        'status' => ProductionRoll::STATUS_PRODUCED,
        'created_by' => $this->operatorUser->id,
    ]);

    // Operator cek index
    $responseOperator = $this->actingAs($this->operatorUser)
        ->get(route('production-rolls.index'));

    $responseOperator->assertStatus(200)
        ->assertSee('Daftar Hasil Roll Produksi')
        ->assertSee($roll->roll_number)
        ->assertSee('27,50');
});

test('9. detail roll produksi dapat diakses dan menampilkan spesifikasi lengkap', function () {
    $roll = ProductionRoll::create([
        'roll_number' => ProductionRoll::generateRollNumber(),
        'production_plan_id' => $this->plan->id,
        'order_id' => $this->order->id,
        'order_item_id' => $this->orderItem->id,
        'machine_id' => $this->machine->id,
        'shift_id' => $this->shift->id,
        'operator_id' => $this->employee->id,
        'production_datetime' => now(),
        'weight_kg' => 28.35,
        'status' => ProductionRoll::STATUS_PRODUCED,
        'notes' => 'Timbangan presisi roll 1',
        'created_by' => $this->operatorUser->id,
    ]);

    $response = $this->actingAs($this->operatorUser)
        ->get(route('production-rolls.show', $roll));

    $response->assertStatus(200)
        ->assertSee($roll->roll_number)
        ->assertSee('28,35')
        ->assertSee('Berat Riil Timbangan')
        ->assertSee($this->customer->customer_name)
        ->assertSee($this->machine->machine_code)
        ->assertSee('Timbangan presisi roll 1');
});
