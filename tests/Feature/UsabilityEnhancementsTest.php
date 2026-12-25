<?php

use App\Models\Customer;
use App\Models\Grammage;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use App\Models\Yarn;
use App\Models\YarnBatch;
use App\Models\YarnMovement;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;

uses(DatabaseTransactions::class);

test('1. pembuatan order sekaligus penerimaan benang dalam 1 form berhasil membuat order, batch, dan mutasi receipt', function () {
    $admin = User::where('username', 'admin')->first();

    $customer = Customer::firstOrCreate(
        ['customer_code' => 'CST-SIMUL-TEST'],
        ['customer_name' => 'PT Simultan Tekstil', 'status' => 'ACTIVE']
    );

    $grammage = Grammage::firstOrCreate(
        ['grammage_code' => 'GRM-SIMUL-180'],
        ['value_gram' => 180, 'description' => '180 gr', 'status' => 'ACTIVE']
    );

    $yarn = Yarn::firstOrCreate(
        ['yarn_code' => 'YRN-SIMUL-30S'],
        ['yarn_name' => 'Combed 30s Simultan', 'unit' => 'KG', 'status' => 'ACTIVE']
    );

    $response = $this->actingAs($admin)->post('/orders', [
        'customer_id' => $customer->id,
        'order_date' => now()->toDateString(),
        'deadline' => now()->addDays(5)->toDateString(),
        'status_action' => 'confirm',
        'items' => [
            [
                'grammage_id' => $grammage->id,
                'yarn_id' => $yarn->id,
                'target_kg' => 500,
                'notes' => 'Item simultan',
            ],
        ],
        'include_yarn_receipt' => '1',
        'yarn_receipts' => [
            [
                'order_item_index' => '0',
                'yarn_id' => $yarn->id,
                'received_date' => now()->toDateString(),
                'received_weight_kg' => 550.5,
                'document_number' => 'SJ-BENANG-001',
                'notes' => 'Benang datang bersamaan order',
            ],
        ],
    ]);

    $order = Order::where('customer_id', $customer->id)->latest('id')->first();
    expect($order)->not->toBeNull();
    expect($order->status)->toBe(Order::STATUS_CONFIRMED);
    $response->assertRedirect("/orders/{$order->id}");

    $batch = YarnBatch::where('order_id', $order->id)->first();
    expect($batch)->not->toBeNull();
    expect((float) $batch->received_weight_kg)->toBe(550.5);
    expect((float) $batch->remaining_weight_kg)->toBe(550.5);
    expect($batch->order_item_id)->toBe($order->items()->first()->id);

    $movement = YarnMovement::where('yarn_batch_id', $batch->id)->first();
    expect($movement)->not->toBeNull();
    expect($movement->movement_type)->toBe(YarnMovement::TYPE_RECEIPT);
    expect((float) $movement->quantity_kg)->toBe(550.5);
});

test('2. modul monitor produksi, monitor mesin, users, roles, dan backup dapat diakses admin tanpa link mati', function () {
    $admin = User::where('username', 'admin')->first();

    $this->actingAs($admin)->get('/monitor/production')->assertStatus(200)->assertSee('Production Monitor');
    $this->actingAs($admin)->get('/monitor/machines')->assertStatus(200)->assertSee('Monitor Status');
    $this->actingAs($admin)->get('/system/users')->assertStatus(200)->assertSee('Manajemen Akun Pengguna');
    $this->actingAs($admin)->get('/system/roles')->assertStatus(200)->assertSee('Matriks Hak Akses');
    $this->actingAs($admin)->get('/system/backup')->assertStatus(200)->assertSee('Backup');

    // Pastikan dashboard tidak lagi mengandung href="#"
    $dash = $this->actingAs($admin)->get('/dashboard');
    $dash->assertStatus(200);
    $dash->assertDontSee('href="#"', false);
});

test('3. route owner reports berjalan normal untuk owner', function () {
    $ownerRole = Role::where('role_code', Role::OWNER)->first();
    $owner = User::create([
        'role_id' => $ownerRole->id,
        'username' => 'owner_report_tester',
        'password' => Hash::make('owner123'),
        'status' => 'ACTIVE',
    ]);

    $this->actingAs($owner)
        ->get('/owner/reports')
        ->assertStatus(200)
        ->assertSee('LAPORAN EKSEKUTIF PEMILIK');
});

test('4. sidebar operator hanya menampilkan menu yang boleh diakses dan tidak menampilkan menu manajerial', function () {
    $opRole = Role::where('role_code', Role::OPERATOR)->first();
    $operator = User::create([
        'role_id' => $opRole->id,
        'username' => 'operator_sidebar_tester',
        'password' => Hash::make('operator123'),
        'status' => 'ACTIVE',
    ]);

    $response = $this->actingAs($operator)->get('/operator/dashboard');
    $response->assertStatus(200);
    $response->assertSee('Production / Roll');
    $response->assertSee('Input Roll (Timbangan)');
    $response->assertDontSee('MASTER DATA');
    $response->assertDontSee('Kontrabon');
    $response->assertDontSee('Production Planning');

    // Operator tetap ditolak (403) pada rute sistem & monitor
    $this->actingAs($operator)->get('/monitor/production')->assertStatus(403);
    $this->actingAs($operator)->get('/system/users')->assertStatus(403);
});
