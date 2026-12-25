<?php

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Role;
use App\Models\User;
use App\Models\Yarn;
use App\Models\YarnBatch;
use App\Models\YarnMovement;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->admin = User::where('username', 'admin')->first();

    $this->customer = Customer::firstOrCreate(
        ['customer_code' => 'CST-MAT-TEST'],
        [
            'customer_name' => 'PT Tekstil Benang Sejati',
            'status' => 'ACTIVE',
            'phone' => '081288887777',
            'address' => 'Majalaya, Kabupaten Bandung'
        ]
    );

    $this->yarn = Yarn::firstOrCreate(
        ['yarn_code' => 'YRN-MAT-C24S'],
        [
            'yarn_name' => 'Cotton Combed 24s Super',
            'brand' => 'Indorama',
            'yarn_type' => 'Combed',
            'unit' => 'KG',
            'status' => 'ACTIVE'
        ]
    );
});

test('1. nomor batch terformat otomatis dengan format YB-YYYY-XXXXX', function () {
    $year = (int) date('Y');
    $nextBatchNumber = YarnBatch::generateBatchNumber($year);

    expect($nextBatchNumber)->toMatch('/^YB-\d{4}-\d{5}$/');
    expect($nextBatchNumber)->toStartWith("YB-{$year}-");
});

test('2. halaman penerimaan benang dan saldo batch dapat diakses oleh admin', function () {
    $response = $this->actingAs($this->admin)->get('/material/batches');

    $response->assertStatus(200);
    $response->assertSee('Penerimaan Benang');
    $response->assertSee('Received Weight');
    $response->assertSee('Used Weight');
    $response->assertSee('Remaining Weight');
});

test('3. guest dan operator tidak diizinkan mengakses manajemen material', function () {
    // Guest diarahkan ke login
    $guestResponse = $this->get('/material/batches');
    $guestResponse->assertRedirect('/login');

    // Operator ditolak dengan 403 Forbidden
    $operatorRole = Role::where('role_code', 'OPERATOR')->first();
    $operatorUser = User::firstOrCreate(
        ['username' => 'operator_mat_test'],
        [
            'role_id' => $operatorRole->id,
            'password' => bcrypt('password123'),
            'status' => 'ACTIVE'
        ]
    );

    $opResponse = $this->actingAs($operatorUser)->get('/material/batches');
    $opResponse->assertStatus(403);
});

test('4. yarn receipt berhasil membuat batch baru dan log initial movement RECEIPT', function () {
    $payload = [
        'customer_id' => $this->customer->id,
        'yarn_id' => $this->yarn->id,
        'received_date' => now()->toDateString(),
        'received_weight_kg' => 1500.500,
        'document_number' => 'SJ-2026/MAT/001',
        'notes' => 'Penerimaan 60 karton benang',
    ];

    $response = $this->actingAs($this->admin)->post('/material/batches', $payload);

    $batch = YarnBatch::where('customer_id', $this->customer->id)->latest('id')->first();
    expect($batch)->not->toBeNull();
    expect($batch->batch_number)->toMatch('/^YB-\d{4}-\d{5}$/');
    expect((float) $batch->received_weight_kg)->toBe(1500.500);
    expect((float) $batch->remaining_weight_kg)->toBe(1500.500);
    expect($batch->status)->toBe(YarnBatch::STATUS_AVAILABLE);
    expect($batch->document_number)->toBe('SJ-2026/MAT/001');

    $response->assertRedirect("/material/batches/{$batch->id}");
    $response->assertSessionHas('success');

    // Pastikan movement RECEIPT otomatis tercatat
    expect($batch->movements()->count())->toBe(1);
    $initialMovement = $batch->movements()->first();
    expect($initialMovement->movement_type)->toBe(YarnMovement::TYPE_RECEIPT);
    expect((float) $initialMovement->quantity_kg)->toBe(1500.500);
    expect($initialMovement->created_by)->toBe($this->admin->id);
});

test('5. pencatatan pemakaian benang (USAGE) mengurangi remaining weight dan memperbarui status', function () {
    $batch = YarnBatch::create([
        'batch_number' => YarnBatch::generateBatchNumber(),
        'customer_id' => $this->customer->id,
        'yarn_id' => $this->yarn->id,
        'received_date' => now()->toDateString(),
        'received_weight_kg' => 1000.000,
        'remaining_weight_kg' => 1000.000,
        'status' => YarnBatch::STATUS_AVAILABLE,
        'received_by' => $this->admin->id,
    ]);

    // Mutasi USAGE sebesar 350 kg
    $response = $this->actingAs($this->admin)->post('/material/movements', [
        'yarn_batch_id' => $batch->id,
        'movement_type' => 'USAGE',
        'movement_date' => now()->toDateString(),
        'quantity_kg' => 350.000,
        'notes' => 'Dipakai di mesin M01',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $batch->refresh();
    expect((float) $batch->remaining_weight_kg)->toBe(650.000);
    expect((float) $batch->used_weight_kg)->toBe(350.000);
    expect($batch->status)->toBe(YarnBatch::STATUS_IN_USE);

    // Habiskan sisa 650 kg
    $this->actingAs($this->admin)->post('/material/movements', [
        'yarn_batch_id' => $batch->id,
        'movement_type' => 'USAGE',
        'movement_date' => now()->toDateString(),
        'quantity_kg' => 650.000,
        'notes' => 'Habis terpakai',
    ]);

    $batch->refresh();
    expect((float) $batch->remaining_weight_kg)->toBe(0.000);
    expect((float) $batch->used_weight_kg)->toBe(1000.000);
    expect($batch->status)->toBe(YarnBatch::STATUS_DEPLETED);
});

test('6. SISTEM MENOLAK KERAS REMAINING WEIGHT NEGATIF', function () {
    $batch = YarnBatch::create([
        'batch_number' => YarnBatch::generateBatchNumber(),
        'customer_id' => $this->customer->id,
        'yarn_id' => $this->yarn->id,
        'received_date' => now()->toDateString(),
        'received_weight_kg' => 500.000,
        'remaining_weight_kg' => 500.000,
        'status' => YarnBatch::STATUS_AVAILABLE,
        'received_by' => $this->admin->id,
    ]);

    // Coba keluarkan 500.001 kg (melebihi sisa 500.000 kg)
    $response = $this->actingAs($this->admin)->post('/material/movements', [
        'yarn_batch_id' => $batch->id,
        'movement_type' => 'USAGE',
        'movement_date' => now()->toDateString(),
        'quantity_kg' => 500.001,
        'notes' => 'Percobaan pemakaian melebihi stok',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('error');

    // Sisa stok harus tetap 500.000 kg dan tidak boleh berkurang
    $batch->refresh();
    expect((float) $batch->remaining_weight_kg)->toBe(500.000);
    expect((float) $batch->remaining_weight_kg)->not->toBeLessThan(0);
});

test('7. retur benang (RETURN) mengubah status ke RETURNED jika habis', function () {
    $batch = YarnBatch::create([
        'batch_number' => YarnBatch::generateBatchNumber(),
        'customer_id' => $this->customer->id,
        'yarn_id' => $this->yarn->id,
        'received_date' => now()->toDateString(),
        'received_weight_kg' => 300.000,
        'remaining_weight_kg' => 300.000,
        'status' => YarnBatch::STATUS_AVAILABLE,
        'received_by' => $this->admin->id,
    ]);

    // Retur seluruh sisa 300 kg
    $response = $this->actingAs($this->admin)->post('/material/movements', [
        'yarn_batch_id' => $batch->id,
        'movement_type' => 'RETURN',
        'movement_date' => now()->toDateString(),
        'quantity_kg' => 300.000,
        'notes' => 'Dikembalikan ke customer',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $batch->refresh();
    expect((float) $batch->remaining_weight_kg)->toBe(0.000);
    expect($batch->status)->toBe(YarnBatch::STATUS_RETURNED);
});

test('8. halaman material balance dan material movements dapat diakses dan menampilkan data real', function () {
    $balanceResponse = $this->actingAs($this->admin)->get('/material/balance');
    $balanceResponse->assertStatus(200);
    $balanceResponse->assertSee('Saldo Material Benang (Material Balance)');

    $movementsResponse = $this->actingAs($this->admin)->get('/material/movements');
    $movementsResponse->assertStatus(200);
    $movementsResponse->assertSee('Mutasi Material');
});

test('9. proteksi penghapusan batch yang sudah memiliki histori pemakaian', function () {
    // 1. Batch tanpa pemakaian berhasil dihapus
    $unusedBatch = YarnBatch::create([
        'batch_number' => YarnBatch::generateBatchNumber(),
        'customer_id' => $this->customer->id,
        'yarn_id' => $this->yarn->id,
        'received_date' => now()->toDateString(),
        'received_weight_kg' => 200.000,
        'remaining_weight_kg' => 200.000,
        'status' => YarnBatch::STATUS_AVAILABLE,
        'received_by' => $this->admin->id,
    ]);

    $delResponse = $this->actingAs($this->admin)->delete("/material/batches/{$unusedBatch->id}");
    $delResponse->assertRedirect('/material/batches');
    $this->assertDatabaseMissing('yarn_batches', ['id' => $unusedBatch->id]);

    // 2. Batch yang sudah terpakai tidak boleh dihapus
    $usedBatch = YarnBatch::create([
        'batch_number' => YarnBatch::generateBatchNumber(),
        'customer_id' => $this->customer->id,
        'yarn_id' => $this->yarn->id,
        'received_date' => now()->toDateString(),
        'received_weight_kg' => 200.000,
        'remaining_weight_kg' => 150.000, // sudah terpakai 50 kg
        'status' => YarnBatch::STATUS_IN_USE,
        'received_by' => $this->admin->id,
    ]);

    $failDelResponse = $this->actingAs($this->admin)->delete("/material/batches/{$usedBatch->id}");
    $failDelResponse->assertSessionHas('error');
    $this->assertDatabaseHas('yarn_batches', ['id' => $usedBatch->id]);
});
