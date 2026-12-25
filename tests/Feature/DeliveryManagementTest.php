<?php

use App\Models\Customer;
use App\Models\Delivery;
use App\Models\DeliveryDetail;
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

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->admin = User::where('username', 'admin')->first();

    // Supervisor User
    $supervisorRole = Role::firstOrCreate(
        ['role_name' => 'SUPERVISOR'],
        ['description' => 'Supervisor Produksi']
    );

    $this->supervisor = User::firstOrCreate(
        ['username' => 'spv_delivery_test'],
        [
            'name' => 'Supervisor Logistik',
            'role_id' => $supervisorRole->id,
            'password' => bcrypt('password123'),
            'status' => 'ACTIVE',
        ]
    );

    // Operator User (Unauthorized for delivery)
    $operatorRole = Role::firstOrCreate(
        ['role_name' => 'OPERATOR'],
        ['description' => 'Operator Mesin']
    );

    $this->operator = User::firstOrCreate(
        ['username' => 'op_delivery_test'],
        [
            'name' => 'Operator Mesin',
            'role_id' => $operatorRole->id,
            'password' => bcrypt('password123'),
            'status' => 'ACTIVE',
        ]
    );

    // Customer
    $this->customer = Customer::firstOrCreate(
        ['customer_code' => 'CST-DELIV-01'],
        [
            'customer_name' => 'PT Harapan Tekstil Makmur',
            'status' => 'ACTIVE',
            'phone' => '08123456789',
            'address' => 'Jl. Majalaya Raya No. 45'
        ]
    );

    // Customer 2 for boundary testing
    $this->customer2 = Customer::firstOrCreate(
        ['customer_code' => 'CST-DELIV-02'],
        [
            'customer_name' => 'CV Sumber Sandang Berjaya',
            'status' => 'ACTIVE',
            'phone' => '08987654321',
            'address' => 'Jl. Moh Toha No. 88'
        ]
    );

    $this->grammage = Grammage::firstOrCreate(
        ['grammage_code' => 'GRM-DELIV-180'],
        ['value_gram' => 180.00, 'description' => 'Single Knit 180', 'status' => 'ACTIVE']
    );

    $this->yarn = Yarn::firstOrCreate(
        ['yarn_code' => 'YRN-DELIV-C30S'],
        ['yarn_name' => 'Cotton Combed 30s', 'brand' => 'Indorama', 'status' => 'ACTIVE']
    );

    $this->machine = Machine::firstOrCreate(
        ['machine_code' => 'MCH-DELIV-01'],
        [
            'machine_name' => 'Mayer Circular Knitter 01',
            'brand' => 'Mayer & Cie',
            'capacity_kg_day' => 400.00,
            'status' => 'ACTIVE',
            'location' => 'Line 1'
        ]
    );

    $this->shift = Shift::firstOrCreate(
        ['shift_code' => 'S1-DELIV'],
        [
            'shift_name' => 'Shift 1 Pagi Deliv',
            'start_time' => '07:00:00',
            'end_time' => '15:00:00'
        ]
    );

    $this->employee = Employee::firstOrCreate(
        ['employee_code' => 'EMP-DELIV-01'],
        [
            'employee_name' => 'Agus Logistik',
            'position' => 'OPERATOR',
            'department' => 'Produksi',
            'status' => 'ACTIVE'
        ]
    );

    // Order 1
    $this->order = Order::create([
        'order_number' => Order::generateOrderNumber(),
        'customer_id' => $this->customer->id,
        'order_date' => now()->toDateString(),
        'deadline' => now()->addDays(7)->toDateString(),
        'status' => Order::STATUS_IN_PRODUCTION,
        'created_by' => $this->supervisor->id,
    ]);

    $this->orderItem = OrderItem::create([
        'order_id' => $this->order->id,
        'item_number' => 1,
        'grammage_id' => $this->grammage->id,
        'yarn_id' => $this->yarn->id,
        'target_kg' => 500.00,
        'tariff_per_kg' => 4500.00,
        'status' => 'IN_PRODUCTION',
    ]);

    // Order 2 (Untuk Order Boundary Testing)
    $this->order2 = Order::create([
        'order_number' => Order::generateOrderNumber(),
        'customer_id' => $this->customer2->id,
        'order_date' => now()->toDateString(),
        'deadline' => now()->addDays(5)->toDateString(),
        'status' => Order::STATUS_CONFIRMED,
        'created_by' => $this->supervisor->id,
    ]);

    $this->orderItem2 = OrderItem::create([
        'order_id' => $this->order2->id,
        'item_number' => 1,
        'grammage_id' => $this->grammage->id,
        'yarn_id' => $this->yarn->id,
        'target_kg' => 200.00,
        'tariff_per_kg' => 4500.00,
        'status' => 'CONFIRMED',
    ]);

    // Yarn Batch
    $this->yarnBatch = YarnBatch::create([
        'batch_number' => YarnBatch::generateBatchNumber(),
        'customer_id' => $this->customer->id,
        'yarn_id' => $this->yarn->id,
        'order_id' => $this->order->id,
        'received_date' => now()->toDateString(),
        'initial_weight' => 600.00,
        'remaining_weight' => 500.00,
        'status' => 'AVAILABLE',
        'created_by' => $this->supervisor->id,
    ]);

    // Production Plans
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
        'created_by' => $this->supervisor->id,
    ]);

    $this->plan2 = ProductionPlan::create([
        'plan_number' => ProductionPlan::generatePlanNumber(),
        'order_id' => $this->order2->id,
        'order_item_id' => $this->orderItem2->id,
        'machine_id' => $this->machine->id,
        'shift_id' => $this->shift->id,
        'operator_id' => $this->employee->id,
        'planned_date' => now()->addDay()->toDateString(),
        'planned_weight_kg' => 200.00,
        'status' => ProductionPlan::STATUS_IN_PROGRESS,
        'created_by' => $this->supervisor->id,
    ]);

    // Helper membuat roll dengan QC
    $this->createRollWithQc = function (Order $order, OrderItem $item, float $weight, string $qcResult) {
        $planId = $order->id === $this->order->id ? $this->plan->id : $this->plan2->id;

        $roll = ProductionRoll::create([
            'roll_number' => ProductionRoll::generateRollNumber(),
            'production_plan_id' => $planId,
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'yarn_batch_id' => $this->yarnBatch->id,
            'machine_id' => $this->machine->id,
            'shift_id' => $this->shift->id,
            'operator_id' => $this->employee->id,
            'production_datetime' => now(),
            'weight_kg' => $weight,
            'status' => match($qcResult) {
                'PASS' => ProductionRoll::STATUS_PASSED,
                'REJECT' => ProductionRoll::STATUS_REJECTED,
                default => ProductionRoll::STATUS_INSPECTED,
            },
            'created_by' => $this->supervisor->id,
        ]);

        QualityControl::create([
            'roll_id' => $roll->id,
            'qc_date' => now(),
            'qc_by' => $this->supervisor->id,
            'hole_count' => $qcResult === 'PASS' ? 0 : 4,
            'broken_needle_length' => $qcResult === 'PASS' ? 0.00 : 25.50,
            'result' => $qcResult,
            'notes' => 'Test QC: ' . $qcResult,
        ]);

        return $roll;
    };
});

test('1. nomor surat jalan otomatis terformat dengan SJ-YYYY-XXXXX', function () {
    $deliveryNumber = Delivery::generateDeliveryNumber();

    expect($deliveryNumber)->toMatch('/^SJ-\d{4}-\d{5}$/');
    expect($deliveryNumber)->toStartWith('SJ-' . date('Y') . '-');
});

test('2. halaman index delivery dapat diakses dan menampilkan filter tab status', function () {
    $response = $this->actingAs($this->supervisor)
        ->get(route('deliveries.index'));

    $response->assertStatus(200);
    $response->assertSee('Surat Jalan (Deliveries)');
    $response->assertSee('Draft');
    $response->assertSee('Ready');
    $response->assertSee('Delivered');
    $response->assertSee('Cancelled');
});

test('3. role operator tidak diizinkan mengakses manajemen delivery', function () {
    $response = $this->actingAs($this->operator)
        ->get(route('deliveries.index'));

    $response->assertStatus(403);
});

test('4. HANYA ROLL DENGAN QC PASS YANG DAPAT DIPILIH UNTUK SURAT JALAN', function () {
    // Buat 1 roll PASS dan 1 roll REJECT
    $passRoll = ($this->createRollWithQc)($this->order, $this->orderItem, 25.50, QualityControl::RESULT_PASS);
    $rejectRoll = ($this->createRollWithQc)($this->order, $this->orderItem, 24.00, QualityControl::RESULT_REJECT);
    $holdRoll = ($this->createRollWithQc)($this->order, $this->orderItem, 26.00, QualityControl::RESULT_HOLD);

    // Roll PASS harus eligible
    expect($passRoll->isEligibleForDelivery())->toBeTrue();
    // Roll REJECT dan HOLD tidak boleh eligible
    expect($rejectRoll->isEligibleForDelivery())->toBeFalse();
    expect($holdRoll->isEligibleForDelivery())->toBeFalse();

    // Coba buat delivery dengan roll REJECT -> HARUS DITOLAK
    $invalidResponse = $this->actingAs($this->supervisor)
        ->post(route('deliveries.store'), [
            'customer_id' => $this->customer->id,
            'order_id' => $this->order->id,
            'delivery_date' => now()->toDateString(),
            'vehicle_number' => 'B 1234 CD',
            'driver_name' => 'Sopir A',
            'status' => 'DRAFT',
            'rolls' => [$rejectRoll->id],
        ]);

    $invalidResponse->assertSessionHas('error');
    $this->assertDatabaseMissing('deliveries', [
        'order_id' => $this->order->id,
        'customer_id' => $this->customer->id,
    ]);

    // Sekarang buat delivery dengan roll PASS -> HARUS BERHASIL
    $validResponse = $this->actingAs($this->supervisor)
        ->post(route('deliveries.store'), [
            'customer_id' => $this->customer->id,
            'order_id' => $this->order->id,
            'delivery_date' => now()->toDateString(),
            'vehicle_number' => 'B 1234 CD',
            'driver_name' => 'Sopir A',
            'status' => 'DRAFT',
            'rolls' => [$passRoll->id],
        ]);

    $validResponse->assertRedirect();
    $validResponse->assertSessionHas('success');

    $this->assertDatabaseHas('deliveries', [
        'order_id' => $this->order->id,
        'customer_id' => $this->customer->id,
        'vehicle_number' => 'B 1234 CD',
        'status' => 'DRAFT',
    ]);

    $delivery = Delivery::where('order_id', $this->order->id)->first();
    expect($delivery->total_rolls)->toBe(1);
    expect((float) $delivery->total_weight_kg)->toBe(25.50);
});

test('5. SATU DELIVERY HANYA UNTUK SATU ORDER (TIDAK BOLEH CAMPUR ORDER LAIN)', function () {
    $rollOrder1 = ($this->createRollWithQc)($this->order, $this->orderItem, 25.00, QualityControl::RESULT_PASS);
    $rollOrder2 = ($this->createRollWithQc)($this->order2, $this->orderItem2, 22.00, QualityControl::RESULT_PASS);

    // Mencoba memasukkan roll dari order2 ke delivery order1
    $response = $this->actingAs($this->supervisor)
        ->post(route('deliveries.store'), [
            'customer_id' => $this->customer->id,
            'order_id' => $this->order->id,
            'delivery_date' => now()->toDateString(),
            'rolls' => [$rollOrder1->id, $rollOrder2->id],
        ]);

    $response->assertSessionHas('error');
    $this->assertDatabaseMissing('deliveries', [
        'order_id' => $this->order->id,
    ]);
});

test('6. SETELAH DELIVERY DIKONFIRMASI: ROLL TIDAK BOLEH DIKIRIM LAGI (ANTI DOUBLE DELIVERY)', function () {
    $roll = ($this->createRollWithQc)($this->order, $this->orderItem, 25.00, QualityControl::RESULT_PASS);

    // Delivery 1 dibuat dengan roll ini
    $delivery1 = Delivery::create([
        'delivery_number' => Delivery::generateDeliveryNumber(),
        'customer_id' => $this->customer->id,
        'order_id' => $this->order->id,
        'delivery_date' => now()->toDateString(),
        'status' => Delivery::STATUS_READY,
        'created_by' => $this->supervisor->id,
    ]);

    DeliveryDetail::create([
        'delivery_id' => $delivery1->id,
        'roll_id' => $roll->id,
        'weight_kg' => $roll->weight_kg,
    ]);

    // Coba buat delivery kedua dengan roll yang sama
    $response = $this->actingAs($this->supervisor)
        ->post(route('deliveries.store'), [
            'customer_id' => $this->customer->id,
            'order_id' => $this->order->id,
            'delivery_date' => now()->toDateString(),
            'rolls' => [$roll->id],
        ]);

    $response->assertSessionHas('error');
    expect(Delivery::where('order_id', $this->order->id)->count())->toBe(1);
});

test('7. endpoint API getOrderEligibleRolls hanya mengembalikan roll dengan QC PASS dan belum terkirim', function () {
    $rollPass = ($this->createRollWithQc)($this->order, $this->orderItem, 27.50, QualityControl::RESULT_PASS);
    $rollReject = ($this->createRollWithQc)($this->order, $this->orderItem, 23.00, QualityControl::RESULT_REJECT);

    $response = $this->actingAs($this->supervisor)
        ->getJson(route('deliveries.order-rolls', $this->order));

    $response->assertStatus(200);
    $data = $response->json();

    $returnedRollIds = collect($data)->pluck('id')->toArray();
    expect($returnedRollIds)->toContain($rollPass->id);
    expect($returnedRollIds)->not->toContain($rollReject->id);
});

test('8. workflow lifecycle: DRAFT -> READY -> DELIVERED dan kunci pengiriman permanen', function () {
    $roll1 = ($this->createRollWithQc)($this->order, $this->orderItem, 25.00, QualityControl::RESULT_PASS);
    $roll2 = ($this->createRollWithQc)($this->order, $this->orderItem, 26.00, QualityControl::RESULT_PASS);

    $delivery = Delivery::create([
        'delivery_number' => Delivery::generateDeliveryNumber(),
        'customer_id' => $this->customer->id,
        'order_id' => $this->order->id,
        'delivery_date' => now()->toDateString(),
        'status' => Delivery::STATUS_DRAFT,
        'created_by' => $this->supervisor->id,
    ]);

    DeliveryDetail::create(['delivery_id' => $delivery->id, 'roll_id' => $roll1->id, 'weight_kg' => 25.00]);
    DeliveryDetail::create(['delivery_id' => $delivery->id, 'roll_id' => $roll2->id, 'weight_kg' => 26.00]);

    // 1. DRAFT -> READY
    $resReady = $this->actingAs($this->supervisor)
        ->patch(route('deliveries.update-status', $delivery), [
            'status' => 'READY',
        ]);

    $resReady->assertRedirect();
    $delivery->refresh();
    expect($delivery->status)->toBe(Delivery::STATUS_READY);

    // 2. READY -> DELIVERED (Dikonfirmasi terkirim)
    $resDelivered = $this->actingAs($this->supervisor)
        ->patch(route('deliveries.update-status', $delivery), [
            'status' => 'DELIVERED',
            'received_by_name' => 'Bapak Hendra (Kepala Gudang)',
        ]);

    $resDelivered->assertRedirect();
    $delivery->refresh();
    expect($delivery->status)->toBe(Delivery::STATUS_DELIVERED);
    expect($delivery->received_by_name)->toBe('Bapak Hendra (Kepala Gudang)');
    expect($delivery->received_at)->not->toBeNull();

    // Setelah DELIVERED, surat jalan tidak boleh diedit lagi
    expect($delivery->canBeEdited())->toBeFalse();
});

test('9. pembatalan surat jalan (CANCELLED) membebaskan roll untuk dapat dialokasikan kembali', function () {
    $roll = ($this->createRollWithQc)($this->order, $this->orderItem, 28.00, QualityControl::RESULT_PASS);

    $delivery = Delivery::create([
        'delivery_number' => Delivery::generateDeliveryNumber(),
        'customer_id' => $this->customer->id,
        'order_id' => $this->order->id,
        'delivery_date' => now()->toDateString(),
        'status' => Delivery::STATUS_READY,
        'created_by' => $this->supervisor->id,
    ]);

    DeliveryDetail::create(['delivery_id' => $delivery->id, 'roll_id' => $roll->id, 'weight_kg' => 28.00]);

    // Batalkan pengiriman
    $resCancel = $this->actingAs($this->supervisor)
        ->patch(route('deliveries.update-status', $delivery), [
            'status' => 'CANCELLED',
        ]);

    $resCancel->assertRedirect();
    $delivery->refresh();
    expect($delivery->status)->toBe(Delivery::STATUS_CANCELLED);

    // Roll harus terbebas dari delivery_details
    $this->assertDatabaseMissing('delivery_details', [
        'delivery_id' => $delivery->id,
        'roll_id' => $roll->id,
    ]);

    // Sekarang roll tersebut harus bisa dialokasikan ke delivery baru
    $resNew = $this->actingAs($this->supervisor)
        ->post(route('deliveries.store'), [
            'customer_id' => $this->customer->id,
            'order_id' => $this->order->id,
            'delivery_date' => now()->toDateString(),
            'rolls' => [$roll->id],
        ]);

    $resNew->assertRedirect();
    $resNew->assertSessionHas('success');
});

test('10. detail surat jalan menampilkan nomor roll, berat per roll, dan total berat', function () {
    $roll = ($this->createRollWithQc)($this->order, $this->orderItem, 30.50, QualityControl::RESULT_PASS);

    $delivery = Delivery::create([
        'delivery_number' => Delivery::generateDeliveryNumber(),
        'customer_id' => $this->customer->id,
        'order_id' => $this->order->id,
        'delivery_date' => now()->toDateString(),
        'vehicle_number' => 'D 9999 XYZ',
        'driver_name' => 'Pak Joko',
        'status' => Delivery::STATUS_DRAFT,
        'created_by' => $this->supervisor->id,
    ]);

    DeliveryDetail::create(['delivery_id' => $delivery->id, 'roll_id' => $roll->id, 'weight_kg' => 30.50]);

    $response = $this->actingAs($this->supervisor)
        ->get(route('deliveries.show', $delivery));

    $response->assertStatus(200);
    $response->assertSee($delivery->delivery_number);
    $response->assertSee($roll->roll_number);
    $response->assertSee('30.50');
    $response->assertSee('D 9999 XYZ');
    $response->assertSee('Pak Joko');
});
