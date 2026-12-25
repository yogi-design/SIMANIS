<?php

use App\Models\AuditLog;
use App\Models\ContractBon;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\Machine;
use App\Models\Order;
use App\Models\ProductionPlan;
use App\Models\ProductionRoll;
use App\Models\QualityControl;
use App\Models\Role;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    // Pastikan user admin dan operator siap untuk pengujian
    $this->adminRole = Role::where('role_code', Role::ADMIN)->first();
    $this->operatorRole = Role::where('role_code', Role::OPERATOR)->first();
    $this->supervisorRole = Role::where('role_code', Role::SUPERVISOR)->first();

    $this->adminUser = User::firstOrCreate(
        ['username' => 'test_audit_admin'],
        [
            'role_id' => $this->adminRole->id,
            'password' => Hash::make('secret_admin_pass123'),
            'status' => 'ACTIVE',
        ]
    );

    $this->operatorUser = User::firstOrCreate(
        ['username' => 'test_audit_operator'],
        [
            'role_id' => $this->operatorRole->id,
            'password' => Hash::make('secret_operator_pass123'),
            'status' => 'ACTIVE',
        ]
    );
});

afterEach(function () {
    // Bersihkan user pengujian jika perlu
    User::whereIn('username', ['test_audit_admin', 'test_audit_operator'])->delete();
});

test('catat aktivitas LOGIN dan LOGOUT ke dalam audit_logs', function () {
    // 1. Uji Login
    $response = $this->post('/login', [
        'username' => 'test_audit_admin',
        'password' => 'secret_admin_pass123',
    ]);
    $response->assertRedirect('/dashboard');

    $loginLog = AuditLog::where('action', AuditLog::ACTION_LOGIN)
        ->where('user_id', $this->adminUser->id)
        ->latest('id')
        ->first();

    expect($loginLog)->not->toBeNull();
    expect($loginLog->action)->toBe('LOGIN');
    expect($loginLog->table_name)->toBe('users');
    expect($loginLog->record_id)->toBe($this->adminUser->id);

    // 2. Uji Logout
    $logoutResponse = $this->actingAs($this->adminUser)->post('/logout');
    $logoutResponse->assertRedirect('/login');

    $logoutLog = AuditLog::where('action', AuditLog::ACTION_LOGOUT)
        ->where('user_id', $this->adminUser->id)
        ->latest('id')
        ->first();

    expect($logoutLog)->not->toBeNull();
    expect($logoutLog->action)->toBe('LOGOUT');
});

test('keamanan data: jangan pernah menyimpan password ke dalam audit_log', function () {
    // Sanitasi data masukan yang memiliki password
    $rawInput = [
        'username' => 'superadmin',
        'password' => 'TopSecretPassword999!',
        'password_confirmation' => 'TopSecretPassword999!',
        'remember_token' => 'random_token_123',
        'status' => 'ACTIVE',
    ];

    $log = AuditLog::record(
        action: AuditLog::ACTION_CREATE,
        tableName: 'users',
        recordId: 99999,
        newValues: $rawInput,
        userId: $this->adminUser->id
    );

    $savedLog = AuditLog::find($log->id);
    $payloadJson = json_encode($savedLog->new_values);

    // Pastikan string password asli tidak pernah tersimpan di audit log
    expect($payloadJson)->not->toContain('TopSecretPassword999!');
    expect($savedLog->new_values['password'])->toBe('[REDACTED]');
    expect($savedLog->new_values['password_confirmation'])->toBe('[REDACTED]');
    expect($savedLog->new_values['remember_token'])->toBe('[REDACTED]');
});

test('catat aktivitas penting CREATE, UPDATE, DELETE, APPROVE, CONFIRM pada transaksi order', function () {
    $this->actingAs($this->adminUser);

    $customer = Customer::first();

    // 1. CREATE Order
    $order = Order::create([
        'order_number' => 'ORD-AUDIT-' . time(),
        'customer_id' => $customer->id,
        'order_date' => now()->toDateString(),
        'status' => Order::STATUS_DRAFT,
        'created_by' => $this->adminUser->id,
    ]);

    AuditLog::record(
        action: AuditLog::ACTION_CREATE,
        tableName: 'orders',
        recordId: $order->id,
        newValues: ['order_number' => $order->order_number, 'status' => $order->status],
        reason: 'Pembuatan order baru untuk pengujian audit'
    );

    expect(AuditLog::where('action', AuditLog::ACTION_CREATE)
        ->where('table_name', 'orders')
        ->where('record_id', $order->id)
        ->exists())->toBeTrue();

    // 2. CONFIRM Order
    $order->status = Order::STATUS_CONFIRMED;
    $order->save();

    AuditLog::record(
        action: AuditLog::ACTION_CONFIRM,
        tableName: 'orders',
        recordId: $order->id,
        oldValues: ['status' => Order::STATUS_DRAFT],
        newValues: ['status' => Order::STATUS_CONFIRMED],
        reason: 'Konfirmasi order'
    );

    expect(AuditLog::where('action', AuditLog::ACTION_CONFIRM)
        ->where('table_name', 'orders')
        ->where('record_id', $order->id)
        ->exists())->toBeTrue();

    // 3. APPROVE Order
    $order->approved_by = $this->adminUser->id;
    $order->approved_at = now();
    $order->save();

    AuditLog::record(
        action: AuditLog::ACTION_APPROVE,
        tableName: 'orders',
        recordId: $order->id,
        oldValues: ['status' => Order::STATUS_CONFIRMED],
        newValues: ['status' => Order::STATUS_CONFIRMED, 'approved_by' => $this->adminUser->id],
        reason: 'Persetujuan order oleh pimpinan'
    );

    expect(AuditLog::where('action', AuditLog::ACTION_APPROVE)
        ->where('table_name', 'orders')
        ->where('record_id', $order->id)
        ->exists())->toBeTrue();

    // 4. UPDATE Order
    $order->notes = 'Catatan revisi operasional';
    $order->save();

    AuditLog::record(
        action: AuditLog::ACTION_UPDATE,
        tableName: 'orders',
        recordId: $order->id,
        oldValues: ['notes' => null],
        newValues: ['notes' => 'Catatan revisi operasional'],
        reason: 'Pembaruan catatan instruksi order'
    );

    expect(AuditLog::where('action', AuditLog::ACTION_UPDATE)
        ->where('table_name', 'orders')
        ->where('record_id', $order->id)
        ->exists())->toBeTrue();

    // 5. DELETE Order
    $orderId = $order->id;
    $order->delete();

    AuditLog::record(
        action: AuditLog::ACTION_DELETE,
        tableName: 'orders',
        recordId: $orderId,
        oldValues: ['id' => $orderId],
        newValues: null,
        reason: 'Penghapusan order uji'
    );

    expect(AuditLog::where('action', AuditLog::ACTION_DELETE)
        ->where('table_name', 'orders')
        ->where('record_id', $orderId)
        ->exists())->toBeTrue();
});

test('perubahan penting production_rolls.weight_kg menyimpan old_value, new_value, user, timestamp, dan reason', function () {
    $this->actingAs($this->adminUser);

    $plan = ProductionPlan::first();
    if (! $plan) {
        $customer = Customer::first();
        $order = Order::firstOrCreate(
            ['order_number' => 'ORD-AUDIT-TEST-PLAN'],
            ['customer_id' => $customer->id, 'order_date' => now()->toDateString(), 'status' => Order::STATUS_PLANNED, 'created_by' => $this->adminUser->id]
        );
        $orderItem = $order->items()->first();
        if (! $orderItem) {
            $orderItem = $order->items()->create([
                'item_number' => 1,
                'grammage_id' => \App\Models\Grammage::first()->id,
                'target_kg' => 500.00,
                'tariff_per_kg' => 4500.00,
                'status' => 'OPEN',
            ]);
        }
        $machine = Machine::first();
        $shift = Shift::first();
        $employee = \App\Models\Employee::firstOrCreate(
            ['employee_code' => 'EMP-AUDIT-OP'],
            ['employee_name' => 'Budi Audit Operator', 'status' => 'ACTIVE', 'position' => 'Operator']
        );
        $plan = ProductionPlan::create([
            'plan_number' => ProductionPlan::generatePlanNumber(),
            'order_id' => $order->id,
            'order_item_id' => $orderItem->id,
            'machine_id' => $machine->id,
            'shift_id' => $shift->id,
            'operator_id' => $employee->id,
            'planned_date' => now()->toDateString(),
            'planned_weight_kg' => 200.00,
            'status' => ProductionPlan::STATUS_IN_PROGRESS,
            'created_by' => $this->adminUser->id,
        ]);
    }

    $roll = ProductionRoll::create([
        'roll_number' => 'ROLL-AUDIT-TEST-' . time(),
        'production_plan_id' => $plan->id,
        'order_id' => $plan->order_id,
        'order_item_id' => $plan->order_item_id,
        'machine_id' => $plan->machine_id,
        'shift_id' => $plan->shift_id,
        'operator_id' => $plan->operator_id,
        'production_datetime' => now(),
        'weight_kg' => 25.50,
        'status' => ProductionRoll::STATUS_PRODUCED,
        'created_by' => $this->adminUser->id,
    ]);

    // Lakukan koreksi berat roll via HTTP endpoint
    $updateResponse = $this->patch(route('production-rolls.update-weight', $roll), [
        'weight_kg' => 26.80,
        'reason' => 'Koreksi kalibrasi timbangan digital shift 1',
    ]);

    $updateResponse->assertSessionHasNoErrors();
    $roll->refresh();
    expect((float) $roll->weight_kg)->toBe(26.80);

    // Verifikasi Audit Log mencatat perubahan kritis weight_kg dengan field yang diwajibkan
    $criticalLog = AuditLog::where('table_name', 'production_rolls')
        ->where('record_id', $roll->id)
        ->where('action', AuditLog::ACTION_UPDATE)
        ->latest('id')
        ->first();

    expect($criticalLog)->not->toBeNull();

    $newVals = $criticalLog->new_values;
    $oldVals = $criticalLog->old_values;

    // Pastikan old_value, new_value, user, timestamp, dan reason tersedia
    expect($newVals)->toHaveKey('old_value');
    expect($newVals)->toHaveKey('new_value');
    expect($newVals)->toHaveKey('user');
    expect($newVals)->toHaveKey('timestamp');
    expect($newVals)->toHaveKey('reason');

    expect((float) $newVals['old_value'])->toBe(25.50);
    expect((float) $newVals['new_value'])->toBe(26.80);
    expect($newVals['user'])->toBe('test_audit_admin');
    expect($newVals['reason'])->toBe('Koreksi kalibrasi timbangan digital shift 1');
    expect($newVals['timestamp'])->not->toBeEmpty();
});

test('perubahan penting quality_controls.result menyimpan old_value, new_value, user, timestamp, dan reason', function () {
    $this->actingAs($this->adminUser);

    $plan = ProductionPlan::first();
    if (! $plan) {
        $customer = Customer::first();
        $order = Order::firstOrCreate(
            ['order_number' => 'ORD-AUDIT-TEST-QC'],
            ['customer_id' => $customer->id, 'order_date' => now()->toDateString(), 'status' => Order::STATUS_PLANNED, 'created_by' => $this->adminUser->id]
        );
        $orderItem = $order->items()->first();
        if (! $orderItem) {
            $orderItem = $order->items()->create([
                'item_number' => 1,
                'grammage_id' => \App\Models\Grammage::first()->id,
                'target_kg' => 500.00,
                'tariff_per_kg' => 4500.00,
                'status' => 'OPEN',
            ]);
        }
        $machine = Machine::first();
        $shift = Shift::first();
        $employee = \App\Models\Employee::firstOrCreate(
            ['employee_code' => 'EMP-AUDIT-QC-OP'],
            ['employee_name' => 'Budi QC Operator', 'status' => 'ACTIVE', 'position' => 'Operator']
        );
        $plan = ProductionPlan::create([
            'plan_number' => ProductionPlan::generatePlanNumber(),
            'order_id' => $order->id,
            'order_item_id' => $orderItem->id,
            'machine_id' => $machine->id,
            'shift_id' => $shift->id,
            'operator_id' => $employee->id,
            'planned_date' => now()->toDateString(),
            'planned_weight_kg' => 200.00,
            'status' => ProductionPlan::STATUS_IN_PROGRESS,
            'created_by' => $this->adminUser->id,
        ]);
    }

    $roll = ProductionRoll::create([
        'roll_number' => 'ROLL-QC-TEST-' . time(),
        'production_plan_id' => $plan->id,
        'order_id' => $plan->order_id,
        'order_item_id' => $plan->order_item_id,
        'machine_id' => $plan->machine_id,
        'shift_id' => $plan->shift_id,
        'operator_id' => $plan->operator_id,
        'production_datetime' => now(),
        'weight_kg' => 30.00,
        'status' => ProductionRoll::STATUS_PRODUCED,
        'created_by' => $this->adminUser->id,
    ]);

    $qc = QualityControl::create([
        'roll_id' => $roll->id,
        'qc_date' => now()->toDateString(),
        'qc_by' => $this->adminUser->id,
        'hole_count' => 1,
        'broken_needle_length' => 0.00,
        'result' => QualityControl::RESULT_HOLD,
        'notes' => 'Awalnya ditahan untuk verifikasi',
    ]);

    // Update hasil QC dari HOLD -> PASS
    $updateResponse = $this->put(route('quality-controls.update', $qc), [
        'qc_date' => now()->toDateString(),
        'qc_by' => $this->adminUser->id,
        'hole_count' => 0,
        'broken_needle_length' => 0.00,
        'result' => QualityControl::RESULT_PASS,
        'notes' => 'Lolos setelah pengecekan ulang serat kain',
        'reason' => 'Perubahan hasil QC setelah perbaikan dan uji laboratorium',
    ]);

    $updateResponse->assertSessionHasNoErrors();
    $qc->refresh();
    expect($qc->result)->toBe('PASS');

    // Verifikasi audit log perubahan kritis result QC
    $criticalLog = AuditLog::where('table_name', 'quality_controls')
        ->where('record_id', $qc->id)
        ->latest('id')
        ->first();

    expect($criticalLog)->not->toBeNull();

    $newVals = $criticalLog->new_values;
    expect($newVals)->toHaveKey('old_value');
    expect($newVals)->toHaveKey('new_value');
    expect($newVals)->toHaveKey('user');
    expect($newVals)->toHaveKey('timestamp');
    expect($newVals)->toHaveKey('reason');

    expect($newVals['old_value'])->toBe('HOLD');
    expect($newVals['new_value'])->toBe('PASS');
    expect($newVals['user'])->toBe('test_audit_admin');
    expect($newVals['reason'])->toBe('Perubahan hasil QC setelah perbaikan dan uji laboratorium');
});

test('perubahan penting delivery status menyimpan old_value, new_value, user, timestamp, dan reason', function () {
    $this->actingAs($this->adminUser);

    $customer = Customer::first();
    $order = Order::first();

    $delivery = Delivery::create([
        'delivery_number' => 'SJ-AUDIT-' . time(),
        'customer_id' => $customer->id,
        'order_id' => $order->id,
        'delivery_date' => now()->toDateString(),
        'status' => Delivery::STATUS_READY,
        'created_by' => $this->adminUser->id,
    ]);

    // Update status delivery ke DELIVERED
    $response = $this->patch(route('deliveries.update-status', $delivery), [
        'status' => Delivery::STATUS_DELIVERED,
        'received_by_name' => 'Budi Santoso (Gudang Pelanggan)',
        'reason' => 'Konfirmasi serah terima barang di gudang customer',
    ]);

    $response->assertSessionHasNoErrors();
    $delivery->refresh();
    expect($delivery->status)->toBe('DELIVERED');

    $criticalLog = AuditLog::where('table_name', 'deliveries')
        ->where('record_id', $delivery->id)
        ->where('action', AuditLog::ACTION_DELIVERY)
        ->latest('id')
        ->first();

    expect($criticalLog)->not->toBeNull();
    $newVals = $criticalLog->new_values;

    expect($newVals)->toHaveKey('old_value');
    expect($newVals)->toHaveKey('new_value');
    expect($newVals)->toHaveKey('user');
    expect($newVals)->toHaveKey('timestamp');
    expect($newVals)->toHaveKey('reason');

    expect($newVals['old_value'])->toBe('READY');
    expect($newVals['new_value'])->toBe('DELIVERED');
    expect($newVals['user'])->toBe('test_audit_admin');
    expect($newVals['reason'])->toBe('Konfirmasi serah terima barang di gudang customer');
});

test('perubahan penting contract_bon status menyimpan old_value, new_value, user, timestamp, dan reason', function () {
    $this->actingAs($this->adminUser);

    $customer = Customer::first();
    $contractBon = ContractBon::create([
        'contract_bon_number' => 'KB-AUDIT-' . time(),
        'customer_id' => $customer->id,
        'period_start' => now()->startOfMonth()->toDateString(),
        'period_end' => now()->toDateString(),
        'total_weight_kg' => 120.00,
        'total_amount' => 1500000.00,
        'status' => ContractBon::STATUS_REVIEW,
        'created_by' => $this->adminUser->id,
    ]);

    // Update status ke APPROVED
    $response = $this->patch(route('contract-bons.update-status', $contractBon), [
        'status' => ContractBon::STATUS_APPROVED,
        'reason' => 'Verifikasi tagihan disahkan oleh manajer keuangan',
    ]);

    $response->assertSessionHasNoErrors();
    $contractBon->refresh();
    expect($contractBon->status)->toBe('APPROVED');

    $criticalLog = AuditLog::where('table_name', 'contract_bons')
        ->where('record_id', $contractBon->id)
        ->where('action', AuditLog::ACTION_CONTRACT_BON)
        ->latest('id')
        ->first();

    expect($criticalLog)->not->toBeNull();
    $newVals = $criticalLog->new_values;

    expect($newVals)->toHaveKey('old_value');
    expect($newVals)->toHaveKey('new_value');
    expect($newVals)->toHaveKey('user');
    expect($newVals)->toHaveKey('timestamp');
    expect($newVals)->toHaveKey('reason');

    expect($newVals['old_value'])->toBe('REVIEW');
    expect($newVals['new_value'])->toBe('APPROVED');
    expect($newVals['user'])->toBe('test_audit_admin');
    expect($newVals['reason'])->toBe('Verifikasi tagihan disahkan oleh manajer keuangan');
});

test('catat aktivitas MAINTENANCE pada jadwal, downtime, issue, dan status mesin', function () {
    $this->actingAs($this->adminUser);

    $machine = Machine::first();

    // 1. Simpan Jadwal Maintenance Baru
    $maintResponse = $this->post(route('maintenance.store'), [
        'machine_id' => $machine->id,
        'maintenance_date' => now()->toDateString(),
        'maintenance_type' => 'PREVENTIVE',
        'status' => 'SCHEDULED',
        'notes' => 'Inspeksi berkala pelumasan dan jarum rajut',
    ]);
    $maintResponse->assertSessionHasNoErrors();

    expect(AuditLog::where('action', AuditLog::ACTION_MAINTENANCE)
        ->where('table_name', 'machine_maintenance')
        ->exists())->toBeTrue();

    // 2. Simpan Downtime
    $dtResponse = $this->post(route('maintenance.downtimes.store'), [
        'machine_id' => $machine->id,
        'start_datetime' => now()->toDateTimeString(),
        'reason' => 'Putus benang serentak spindle 3',
    ]);
    $dtResponse->assertSessionHasNoErrors();

    expect(AuditLog::where('action', AuditLog::ACTION_MAINTENANCE)
        ->where('table_name', 'machine_downtime')
        ->exists())->toBeTrue();

    // 3. Simpan Production Issue
    $issueResponse = $this->post(route('maintenance.issues.store'), [
        'machine_id' => $machine->id,
        'issue_date' => now()->toDateTimeString(),
        'issue_type' => 'Jarum Aus',
        'severity' => 'MEDIUM',
    ]);
    $issueResponse->assertSessionHasNoErrors();

    expect(AuditLog::where('action', AuditLog::ACTION_MAINTENANCE)
        ->where('table_name', 'production_issues')
        ->exists())->toBeTrue();

    // 4. Ubah Status Mesin
    $statusResponse = $this->patch(route('maintenance.machines.update-status', $machine), [
        'status' => Machine::STATUS_RUNNING,
    ]);
    $statusResponse->assertSessionHasNoErrors();

    expect(AuditLog::where('action', AuditLog::ACTION_MAINTENANCE)
        ->where('table_name', 'machines')
        ->where('record_id', $machine->id)
        ->exists())->toBeTrue();
});

test('role-based authorization: OPERATOR dilarang mengakses audit-logs sedangkan ADMIN dan SUPERVISOR dapat mengakses', function () {
    // 1. Operator mencoba mengakses /audit-logs -> 403 Forbidden
    $operatorResponse = $this->actingAs($this->operatorUser)->get('/audit-logs');
    $operatorResponse->assertStatus(403);

    // 2. Admin mengakses /audit-logs -> 200 OK
    $adminResponse = $this->actingAs($this->adminUser)->get('/audit-logs');
    $adminResponse->assertStatus(200);
    $adminResponse->assertSee('Audit Log');
    $adminResponse->assertSee('PHASE 13 : SECURITY & AUDIT', false);

    // 3. Supervisor mengakses /audit-logs -> 200 OK
    $supervisorUser = User::firstOrCreate(
        ['username' => 'test_audit_supervisor'],
        [
            'role_id' => $this->supervisorRole->id,
            'password' => Hash::make('supervisor_pass'),
            'status' => 'ACTIVE',
        ]
    );

    $spvResponse = $this->actingAs($supervisorUser)->get('/audit-logs');
    $spvResponse->assertStatus(200);

    $supervisorUser->delete();
});
