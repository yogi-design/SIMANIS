<?php

use App\Models\ContractBon;
use App\Models\ContractBonDetail;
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
        ['username' => 'spv_kb_test'],
        [
            'name' => 'Supervisor Finance Test',
            'role_id' => $supervisorRole->id,
            'password' => bcrypt('password123'),
            'status' => 'ACTIVE',
        ]
    );

    // Operator User (Unauthorized)
    $operatorRole = Role::firstOrCreate(
        ['role_name' => 'OPERATOR'],
        ['description' => 'Operator Mesin']
    );

    $this->operator = User::firstOrCreate(
        ['username' => 'op_kb_test'],
        [
            'name' => 'Operator Test',
            'role_id' => $operatorRole->id,
            'password' => bcrypt('password123'),
            'status' => 'ACTIVE',
        ]
    );

    // Customer 1
    $this->customer = Customer::firstOrCreate(
        ['customer_code' => 'CST-KB-01'],
        [
            'customer_name' => 'PT Maklon Rajut Sejahtera',
            'status' => 'ACTIVE',
            'phone' => '081122334455',
            'address' => 'Jl. Majalaya No. 100'
        ]
    );

    // Customer 2 for boundary checks
    $this->customer2 = Customer::firstOrCreate(
        ['customer_code' => 'CST-KB-02'],
        [
            'customer_name' => 'CV Tekstil Nusantara',
            'status' => 'ACTIVE',
            'phone' => '089988776655',
            'address' => 'Jl. Rancaekek No. 50'
        ]
    );

    $this->grammage = Grammage::firstOrCreate(
        ['grammage_code' => 'GRM-KB-180'],
        ['value_gram' => 180.00, 'description' => 'Single Knit 180', 'status' => 'ACTIVE']
    );

    $this->yarn = Yarn::firstOrCreate(
        ['yarn_code' => 'YRN-KB-C30S'],
        ['yarn_name' => 'Cotton Combed 30s', 'brand' => 'Indorama', 'status' => 'ACTIVE']
    );

    $this->machine = Machine::firstOrCreate(
        ['machine_code' => 'MCH-KB-01'],
        [
            'machine_name' => 'Circular Machine KB',
            'brand' => 'Mayer',
            'capacity_kg_day' => 500.00,
            'status' => 'ACTIVE',
            'location' => 'Line 1'
        ]
    );

    $this->shift = Shift::firstOrCreate(
        ['shift_code' => 'S1-KB'],
        [
            'shift_name' => 'Shift 1 KB',
            'start_time' => '07:00:00',
            'end_time' => '15:00:00'
        ]
    );

    $this->employee = Employee::firstOrCreate(
        ['employee_code' => 'EMP-KB-01'],
        [
            'employee_name' => 'Operator KB',
            'position' => 'OPERATOR',
            'department' => 'Produksi',
            'status' => 'ACTIVE'
        ]
    );

    // Order untuk Customer 1
    $this->order = Order::create([
        'order_number' => Order::generateOrderNumber(),
        'customer_id' => $this->customer->id,
        'order_date' => now()->subDays(5)->toDateString(),
        'deadline' => now()->addDays(10)->toDateString(),
        'status' => Order::STATUS_IN_PRODUCTION,
        'created_by' => $this->supervisor->id,
    ]);

    // Order Item dengan snapshot tarif maklon Rp 4.500 / kg
    $this->orderItem = OrderItem::create([
        'order_id' => $this->order->id,
        'item_number' => 1,
        'grammage_id' => $this->grammage->id,
        'yarn_id' => $this->yarn->id,
        'target_kg' => 1000.00,
        'tariff_per_kg' => 4500.00,
        'status' => 'IN_PRODUCTION',
    ]);

    // Yarn Batch
    $this->yarnBatch = YarnBatch::create([
        'batch_number' => YarnBatch::generateBatchNumber(),
        'customer_id' => $this->customer->id,
        'yarn_id' => $this->yarn->id,
        'order_id' => $this->order->id,
        'received_date' => now()->subDays(5)->toDateString(),
        'initial_weight' => 1200.00,
        'remaining_weight' => 1000.00,
        'status' => 'AVAILABLE',
        'created_by' => $this->supervisor->id,
    ]);

    // Production Plan
    $this->plan = ProductionPlan::create([
        'plan_number' => ProductionPlan::generatePlanNumber(),
        'order_id' => $this->order->id,
        'order_item_id' => $this->orderItem->id,
        'machine_id' => $this->machine->id,
        'shift_id' => $this->shift->id,
        'operator_id' => $this->employee->id,
        'planned_date' => now()->subDays(3)->toDateString(),
        'planned_weight_kg' => 500.00,
        'status' => ProductionPlan::STATUS_IN_PROGRESS,
        'created_by' => $this->supervisor->id,
    ]);

    // Helper membuat roll dengan QC
    $this->createRoll = function (float $weight, string $qcResult) {
        $roll = ProductionRoll::create([
            'roll_number' => ProductionRoll::generateRollNumber(),
            'production_plan_id' => $this->plan->id,
            'order_id' => $this->order->id,
            'order_item_id' => $this->orderItem->id,
            'yarn_batch_id' => $this->yarnBatch->id,
            'machine_id' => $this->machine->id,
            'shift_id' => $this->shift->id,
            'operator_id' => $this->employee->id,
            'production_datetime' => now()->subDays(2),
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
            'qc_date' => now()->subDays(2),
            'qc_by' => $this->supervisor->id,
            'hole_count' => $qcResult === 'PASS' ? 0 : 5,
            'broken_needle_length' => $qcResult === 'PASS' ? 0.00 : 20.00,
            'result' => $qcResult,
            'notes' => 'QC Test ' . $qcResult,
        ]);

        return $roll;
    };

    // Helper membuat Delivery
    $this->createDelivery = function (array $rolls, string $status = Delivery::STATUS_DELIVERED) {
        $delivery = Delivery::create([
            'delivery_number' => Delivery::generateDeliveryNumber(),
            'customer_id' => $this->customer->id,
            'order_id' => $this->order->id,
            'delivery_date' => now()->subDay()->toDateString(),
            'vehicle_number' => 'D 1234 KB',
            'driver_name' => 'Sopir Logistik',
            'status' => $status,
            'created_by' => $this->supervisor->id,
        ]);

        foreach ($rolls as $r) {
            DeliveryDetail::create([
                'delivery_id' => $delivery->id,
                'roll_id' => $r->id,
                'weight_kg' => $r->weight_kg,
            ]);
        }

        return $delivery;
    };
});

test('1. nomor kontrabon otomatis terformat dengan KB-YYYYMM-XXXXX', function () {
    $kbNumber = ContractBon::generateContractBonNumber();

    expect($kbNumber)->toMatch('/^KB-\d{6}-\d{5}$/');
    expect($kbNumber)->toStartWith('KB-' . date('Ym') . '-');
});

test('2. halaman index kontrabon dapat diakses dan menampilkan filter status', function () {
    $response = $this->actingAs($this->supervisor)
        ->get(route('contract-bons.index'));

    $response->assertStatus(200);
    $response->assertSee('Kontrabon (Contract Bons)');
    $response->assertSee('Draft Tagihan');
    $response->assertSee('Dalam Review');
    $response->assertSee('Disetujui (Approved)');
    $response->assertSee('Dibatalkan');
});

test('3. role operator tidak diizinkan mengakses manajemen kontrabon', function () {
    $response = $this->actingAs($this->operator)
        ->get(route('contract-bons.index'));

    $response->assertStatus(403);
});

test('4. HANYA PRODUKSI YANG QC PASS YANG DAPAT DITARIK KE KONTRABON', function () {
    // Roll 1: PASS, Roll 2: REJECT
    $rollPass = ($this->createRoll)(25.00, QualityControl::RESULT_PASS);
    $rollReject = ($this->createRoll)(24.00, QualityControl::RESULT_REJECT);

    // Kirim rollPass melalui delivery
    $delivery = ($this->createDelivery)([$rollPass]);

    // Roll Reject tidak boleh ditarik (bahkan jika ada yang mencoba mengirimkan ID-nya)
    $response = $this->actingAs($this->supervisor)
        ->post(route('contract-bons.store'), [
            'customer_id' => $this->customer->id,
            'period_start' => now()->subDays(7)->toDateString(),
            'period_end' => now()->toDateString(),
            'rolls' => [$rollReject->id],
        ]);

    $response->assertSessionHas('error');
    $this->assertDatabaseMissing('contract_bons', [
        'customer_id' => $this->customer->id,
    ]);
});

test('5. HANYA PRODUKSI YANG SUDAH MASUK DELIVERY YANG DAPAT DITARIK KE KONTRABON', function () {
    // Roll ini QC PASS, TAPI BELUM PERNAH MASUK DELIVERY
    $undeliveredRoll = ($this->createRoll)(30.00, QualityControl::RESULT_PASS);

    $response = $this->actingAs($this->supervisor)
        ->post(route('contract-bons.store'), [
            'customer_id' => $this->customer->id,
            'period_start' => now()->subDays(7)->toDateString(),
            'period_end' => now()->toDateString(),
            'rolls' => [$undeliveredRoll->id],
        ]);

    $response->assertSessionHas('error');
    $this->assertDatabaseMissing('contract_bons', [
        'customer_id' => $this->customer->id,
    ]);
});

test('6. HANYA PRODUKSI YANG BELUM PERNAH MASUK KONTRABON YANG DAPAT DITARIK (ANTI DOUBLE BILLING)', function () {
    $roll = ($this->createRoll)(25.00, QualityControl::RESULT_PASS);
    $delivery = ($this->createDelivery)([$roll]);

    // Buat Kontrabon 1 dengan roll ini
    $kb1 = ContractBon::create([
        'contract_bon_number' => ContractBon::generateContractBonNumber(),
        'customer_id' => $this->customer->id,
        'period_start' => now()->subDays(7)->toDateString(),
        'period_end' => now()->toDateString(),
        'total_weight_kg' => 25.00,
        'total_amount' => 25.00 * 4500,
        'status' => ContractBon::STATUS_DRAFT,
        'created_by' => $this->supervisor->id,
    ]);

    ContractBonDetail::create([
        'contract_bon_id' => $kb1->id,
        'delivery_id' => $delivery->id,
        'roll_id' => $roll->id,
        'weight_kg' => 25.00,
        'tariff_per_kg' => 4500.00,
        'amount' => 112500.00,
    ]);

    // Coba buat Kontrabon 2 dengan roll yang sama -> HARUS DITOLAK
    $response = $this->actingAs($this->supervisor)
        ->post(route('contract-bons.store'), [
            'customer_id' => $this->customer->id,
            'period_start' => now()->subDays(7)->toDateString(),
            'period_end' => now()->toDateString(),
            'rolls' => [$roll->id],
        ]);

    $response->assertSessionHas('error');
    expect(ContractBon::where('customer_id', $this->customer->id)->count())->toBe(1);
});

test('7. PERHITUNGAN FORMULA: amount = weight_kg x tariff_per_kg DAN TOTAL AKUMULATIF', function () {
    $roll1 = ($this->createRoll)(20.00, QualityControl::RESULT_PASS);
    $roll2 = ($this->createRoll)(30.00, QualityControl::RESULT_PASS);
    $delivery = ($this->createDelivery)([$roll1, $roll2]);

    $response = $this->actingAs($this->supervisor)
        ->post(route('contract-bons.store'), [
            'customer_id' => $this->customer->id,
            'period_start' => now()->subDays(7)->toDateString(),
            'period_end' => now()->toDateString(),
            'status' => 'DRAFT',
            'rolls' => [$roll1->id, $roll2->id],
        ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $kb = ContractBon::where('customer_id', $this->customer->id)->first();
    expect($kb)->not->toBeNull();

    // Total berat: 20 + 30 = 50 kg
    expect((float) $kb->total_weight_kg)->toBe(50.00);

    // Tarif: 4500 / kg. Total amount: 50 * 4500 = 225.000
    expect((float) $kb->total_amount)->toBe(225000.00);

    // Detail item masing-masing
    $detail1 = ContractBonDetail::where('contract_bon_id', $kb->id)->where('roll_id', $roll1->id)->first();
    expect((float) $detail1->weight_kg)->toBe(20.00);
    expect((float) $detail1->tariff_per_kg)->toBe(4500.00);
    expect((float) $detail1->amount)->toBe(90000.00);

    $detail2 = ContractBonDetail::where('contract_bon_id', $kb->id)->where('roll_id', $roll2->id)->first();
    expect((float) $detail2->weight_kg)->toBe(30.00);
    expect((float) $detail2->tariff_per_kg)->toBe(4500.00);
    expect((float) $detail2->amount)->toBe(135000.00);
});

test('8. WORKFLOW TAHAPAN: DRAFT -> REVIEW -> APPROVAL -> APPROVED', function () {
    $roll = ($this->createRoll)(25.00, QualityControl::RESULT_PASS);
    $delivery = ($this->createDelivery)([$roll]);

    $kb = ContractBon::create([
        'contract_bon_number' => ContractBon::generateContractBonNumber(),
        'customer_id' => $this->customer->id,
        'period_start' => now()->subDays(7)->toDateString(),
        'period_end' => now()->toDateString(),
        'total_weight_kg' => 25.00,
        'total_amount' => 112500.00,
        'status' => ContractBon::STATUS_DRAFT,
        'created_by' => $this->supervisor->id,
    ]);

    ContractBonDetail::create([
        'contract_bon_id' => $kb->id,
        'delivery_id' => $delivery->id,
        'roll_id' => $roll->id,
        'weight_kg' => 25.00,
        'tariff_per_kg' => 4500.00,
        'amount' => 112500.00,
    ]);

    // 1. DRAFT -> REVIEW
    $resReview = $this->actingAs($this->supervisor)
        ->patch(route('contract-bons.update-status', $kb), [
            'status' => 'REVIEW',
        ]);

    $resReview->assertRedirect();
    $kb->refresh();
    expect($kb->status)->toBe(ContractBon::STATUS_REVIEW);

    // 2. REVIEW -> APPROVED
    $resApprove = $this->actingAs($this->admin)
        ->patch(route('contract-bons.update-status', $kb), [
            'status' => 'APPROVED',
        ]);

    $resApprove->assertRedirect();
    $kb->refresh();
    expect($kb->status)->toBe(ContractBon::STATUS_APPROVED);
    expect($kb->approved_by)->toBe($this->admin->id);
    expect($kb->approved_at)->not->toBeNull();

    // Setelah APPROVED, kontrabon terkunci permanen dari edit
    expect($kb->canBeEdited())->toBeFalse();
});

test('9. pembatalan kontrabon (CANCELLED) membebaskan roll untuk dapat ditagih kembali', function () {
    $roll = ($this->createRoll)(25.00, QualityControl::RESULT_PASS);
    $delivery = ($this->createDelivery)([$roll]);

    $kb = ContractBon::create([
        'contract_bon_number' => ContractBon::generateContractBonNumber(),
        'customer_id' => $this->customer->id,
        'period_start' => now()->subDays(7)->toDateString(),
        'period_end' => now()->toDateString(),
        'total_weight_kg' => 25.00,
        'total_amount' => 112500.00,
        'status' => ContractBon::STATUS_DRAFT,
        'created_by' => $this->supervisor->id,
    ]);

    ContractBonDetail::create([
        'contract_bon_id' => $kb->id,
        'delivery_id' => $delivery->id,
        'roll_id' => $roll->id,
        'weight_kg' => 25.00,
        'tariff_per_kg' => 4500.00,
        'amount' => 112500.00,
    ]);

    // Batalkan Kontrabon
    $resCancel = $this->actingAs($this->supervisor)
        ->patch(route('contract-bons.update-status', $kb), [
            'status' => 'CANCELLED',
        ]);

    $resCancel->assertRedirect();
    $kb->refresh();
    expect($kb->status)->toBe(ContractBon::STATUS_CANCELLED);

    // Detail roll harus dihapus
    $this->assertDatabaseMissing('contract_bon_details', [
        'contract_bon_id' => $kb->id,
        'roll_id' => $roll->id,
    ]);

    // Sekarang roll tersebut dapat ditagihkan kembali di Kontrabon baru
    $resNew = $this->actingAs($this->supervisor)
        ->post(route('contract-bons.store'), [
            'customer_id' => $this->customer->id,
            'period_start' => now()->subDays(7)->toDateString(),
            'period_end' => now()->toDateString(),
            'rolls' => [$roll->id],
        ]);

    $resNew->assertRedirect();
    $resNew->assertSessionHas('success');
});

test('10. endpoint API getBillableRolls hanya mengembalikan roll yang memenuhi ketiga syarat utama', function () {
    // Roll 1: QC PASS dan Terkirim -> HARUS MUNCUL
    $rollDelivered = ($this->createRoll)(25.00, QualityControl::RESULT_PASS);
    $delivery = ($this->createDelivery)([$rollDelivered]);

    // Roll 2: QC REJECT dan Terkirim -> TIDAK BOLEH MUNCUL
    $rollReject = ($this->createRoll)(22.00, QualityControl::RESULT_REJECT);
    // Masukkan ke delivery lain untuk testing
    $deliv2 = Delivery::create([
        'delivery_number' => Delivery::generateDeliveryNumber(),
        'customer_id' => $this->customer->id,
        'order_id' => $this->order->id,
        'delivery_date' => now()->subDay()->toDateString(),
        'status' => Delivery::STATUS_DELIVERED,
        'created_by' => $this->supervisor->id,
    ]);
    DeliveryDetail::create(['delivery_id' => $deliv2->id, 'roll_id' => $rollReject->id, 'weight_kg' => 22.00]);

    // Roll 3: QC PASS tapi BELUM DIKIRIM -> TIDAK BOLEH MUNCUL
    $rollNotDelivered = ($this->createRoll)(28.00, QualityControl::RESULT_PASS);

    $response = $this->actingAs($this->supervisor)
        ->getJson(route('contract-bons.billable-rolls', [
            'customer_id' => $this->customer->id,
            'period_start' => now()->subDays(7)->toDateString(),
            'period_end' => now()->toDateString(),
        ]));

    $response->assertStatus(200);
    $data = $response->json();

    $returnedRollIds = collect($data)->pluck('id')->toArray();
    expect($returnedRollIds)->toContain($rollDelivered->id);
    expect($returnedRollIds)->not->toContain($rollReject->id);
    expect($returnedRollIds)->not->toContain($rollNotDelivered->id);
});
