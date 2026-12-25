<?php

use App\Models\Customer;
use App\Models\Grammage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Role;
use App\Models\Tariff;
use App\Models\User;
use App\Models\Yarn;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->admin = User::where('username', 'admin')->first();

    // Pastikan minimal 1 customer, grammage, yarn, dan tariff ada untuk pengujian
    $this->customer = Customer::firstOrCreate(
        ['customer_code' => 'CST-ORD-TEST'],
        [
            'customer_name' => 'PT Order Test Tekstil',
            'status' => 'ACTIVE',
            'phone' => '081234567890',
            'address' => 'Bandung, Jawa Barat'
        ]
    );

    $this->grammage = Grammage::firstOrCreate(
        ['grammage_code' => 'GRM-ORD-180'],
        [
            'value_gram' => 180.00,
            'description' => 'Single Knit 180 gr',
            'status' => 'ACTIVE'
        ]
    );

    $this->yarn = Yarn::firstOrCreate(
        ['yarn_code' => 'YRN-ORD-C30S'],
        [
            'yarn_name' => 'Cotton Combed 30s',
            'brand' => 'Indorama',
            'yarn_type' => 'Combed',
            'unit' => 'KG',
            'status' => 'ACTIVE'
        ]
    );

    $this->tariff = Tariff::updateOrCreate(
        [
            'customer_id' => $this->customer->id,
            'grammage_id' => $this->grammage->id,
        ],
        [
            'tariff_per_kg' => 3750.00,
            'effective_date' => now()->toDateString(),
            'status' => 'ACTIVE'
        ]
    );
});

test('1. nomor order terformat otomatis dengan format ORD-YYYY-XXXXX', function () {
    $year = (int) date('Y');
    $nextNumber = Order::generateOrderNumber($year);

    expect($nextNumber)->toMatch('/^ORD-\d{4}-\d{5}$/');
    expect($nextNumber)->toStartWith("ORD-{$year}-");
});

test('2. halaman order index dapat diakses oleh admin dan menampilkan daftar order', function () {
    $response = $this->actingAs($this->admin)->get('/orders');

    $response->assertStatus(200);
    $response->assertSee('Order Management');
    $response->assertSee('Total Order Maklon');
    $response->assertSee('Buat Order Baru');
});

test('3. guest dan operator tidak dapat mengakses manajemen order', function () {
    // Guest diarahkan ke login
    $guestResponse = $this->get('/orders');
    $guestResponse->assertRedirect('/login');

    // Operator ditolak dengan 403 Forbidden
    $operatorRole = Role::where('role_code', 'OPERATOR')->first();
    $operatorUser = User::firstOrCreate(
        ['username' => 'operator_order_test'],
        [
            'role_id' => $operatorRole->id,
            'password' => bcrypt('password123'),
            'status' => 'ACTIVE'
        ]
    );

    $opResponse = $this->actingAs($operatorUser)->get('/orders');
    $opResponse->assertStatus(403);
});

test('4. pembuatan order dengan multiple items dan snapshot master tarif', function () {
    $payload = [
        'customer_id' => $this->customer->id,
        'order_date' => now()->toDateString(),
        'deadline' => now()->addDays(7)->toDateString(),
        'notes' => 'Catatan pesanan maklon test',
        'status_action' => 'draft',
        'items' => [
            [
                'grammage_id' => $this->grammage->id,
                'yarn_id' => $this->yarn->id,
                'target_kg' => 1500.500,
                'notes' => 'Item 1 - Mesin M01',
            ],
            [
                'grammage_id' => $this->grammage->id,
                'yarn_id' => null,
                'target_kg' => 500.000,
                'notes' => 'Item 2 - Mesin M02',
            ]
        ]
    ];

    $response = $this->actingAs($this->admin)->post('/orders', $payload);

    $order = Order::where('customer_id', $this->customer->id)->latest('id')->first();
    expect($order)->not->toBeNull();
    expect($order->status)->toBe(Order::STATUS_DRAFT);
    expect($order->order_number)->toMatch('/^ORD-\d{4}-\d{5}$/');

    $response->assertRedirect("/orders/{$order->id}");
    $response->assertSessionHas('success');

    // Verifikasi snapshot order items
    expect($order->items()->count())->toBe(2);

    $item1 = $order->items()->where('item_number', 1)->first();
    expect((float) $item1->target_kg)->toBe(1500.500);
    expect((float) $item1->tariff_per_kg)->toBe(3750.00); // Snapshot dari master tariff
    expect($item1->tariff_id)->toBe($this->tariff->id);

    $item2 = $order->items()->where('item_number', 2)->first();
    expect((float) $item2->target_kg)->toBe(500.000);
    expect((float) $item2->tariff_per_kg)->toBe(3750.00);

    // Total target dan kalkulasi
    expect($order->total_target_kg)->toBe(2000.500);
    expect($order->total_estimated_amount)->toBe(2000.500 * 3750.00);
});

test('5. lookup master tarif endpoint mengembalikan tarif aktif', function () {
    $response = $this->actingAs($this->admin)->getJson("/orders/lookup-tariff?customer_id={$this->customer->id}&grammage_id={$this->grammage->id}");

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
        'tariff_id' => $this->tariff->id,
        'tariff_per_kg' => 3750.00,
    ]);
});

test('6. snapshot tarif pada order item tidak berubah meskipun master tarif diubah', function () {
    // Buat order
    $order = Order::create([
        'order_number' => Order::generateOrderNumber(),
        'customer_id' => $this->customer->id,
        'order_date' => now()->toDateString(),
        'status' => Order::STATUS_DRAFT,
        'created_by' => $this->admin->id,
    ]);

    $item = $order->items()->create([
        'item_number' => 1,
        'grammage_id' => $this->grammage->id,
        'tariff_id' => $this->tariff->id,
        'target_kg' => 1000.000,
        'tariff_per_kg' => 3750.00,
        'status' => 'OPEN',
    ]);

    // Ubah master tarif
    $this->tariff->update(['tariff_per_kg' => 5000.00]);

    // Refresh item order dari DB
    $item->refresh();

    // Snapshot pada order item harus tetap 3750.00
    expect((float) $item->tariff_per_kg)->toBe(3750.00);
});

test('7. edit order hanya diizinkan ketika status DRAFT', function () {
    $order = Order::create([
        'order_number' => Order::generateOrderNumber(),
        'customer_id' => $this->customer->id,
        'order_date' => now()->toDateString(),
        'status' => Order::STATUS_DRAFT,
        'created_by' => $this->admin->id,
    ]);

    $order->items()->create([
        'item_number' => 1,
        'grammage_id' => $this->grammage->id,
        'target_kg' => 500.000,
        'tariff_per_kg' => 3750.00,
        'status' => 'OPEN',
    ]);

    // 1. Edit draft berhasil
    $response = $this->actingAs($this->admin)->put("/orders/{$order->id}", [
        'customer_id' => $this->customer->id,
        'order_date' => now()->toDateString(),
        'notes' => 'Catatan revisi draft',
        'status_action' => 'draft',
        'items' => [
            [
                'grammage_id' => $this->grammage->id,
                'yarn_id' => null,
                'target_kg' => 850.000,
                'notes' => 'Target ditambah',
            ]
        ]
    ]);

    $response->assertRedirect("/orders/{$order->id}");
    $order->refresh();
    expect($order->notes)->toBe('Catatan revisi draft');
    expect((float) $order->items()->first()->target_kg)->toBe(850.000);

    // 2. Jika status bukan DRAFT (misal CONFIRMED), edit ditolak
    $order->update(['status' => Order::STATUS_CONFIRMED]);

    $forbiddenResponse = $this->actingAs($this->admin)->get("/orders/{$order->id}/edit");
    $forbiddenResponse->assertRedirect("/orders/{$order->id}");
    $forbiddenResponse->assertSessionHas('error');
});

test('8. workflow lifecycle: DRAFT -> CONFIRMED -> APPROVAL -> PLANNED -> COMPLETED', function () {
    $order = Order::create([
        'order_number' => Order::generateOrderNumber(),
        'customer_id' => $this->customer->id,
        'order_date' => now()->toDateString(),
        'status' => Order::STATUS_DRAFT,
        'created_by' => $this->admin->id,
    ]);

    $order->items()->create([
        'item_number' => 1,
        'grammage_id' => $this->grammage->id,
        'target_kg' => 500.000,
        'tariff_per_kg' => 3750.00,
        'status' => 'OPEN',
    ]);

    // Step A: Konfirmasi Order (DRAFT -> CONFIRMED)
    $confirmResponse = $this->actingAs($this->admin)->post("/orders/{$order->id}/confirm");
    $confirmResponse->assertRedirect();
    $order->refresh();
    expect($order->status)->toBe(Order::STATUS_CONFIRMED);

    // Step B: Approval Order
    $approveResponse = $this->actingAs($this->admin)->post("/orders/{$order->id}/approve");
    $approveResponse->assertRedirect();
    $order->refresh();
    expect($order->approved_by)->toBe($this->admin->id);
    expect($order->approved_at)->not->toBeNull();

    // Step C: Update Status ke PLANNED
    $this->actingAs($this->admin)->patch("/orders/{$order->id}/status", [
        'status' => Order::STATUS_PLANNED,
    ]);
    $order->refresh();
    expect($order->status)->toBe(Order::STATUS_PLANNED);

    // Step D: Update Status ke IN_PRODUCTION
    $this->actingAs($this->admin)->patch("/orders/{$order->id}/status", [
        'status' => Order::STATUS_IN_PRODUCTION,
    ]);
    $order->refresh();
    expect($order->status)->toBe(Order::STATUS_IN_PRODUCTION);

    // Step E: Update Status ke QC
    $this->actingAs($this->admin)->patch("/orders/{$order->id}/status", [
        'status' => Order::STATUS_QC,
    ]);
    $order->refresh();
    expect($order->status)->toBe(Order::STATUS_QC);

    // Step F: Update Status ke READY_TO_SHIP
    $this->actingAs($this->admin)->patch("/orders/{$order->id}/status", [
        'status' => Order::STATUS_READY_TO_SHIP,
    ]);
    $order->refresh();
    expect($order->status)->toBe(Order::STATUS_READY_TO_SHIP);

    // Step G: Update Status ke COMPLETED
    $this->actingAs($this->admin)->patch("/orders/{$order->id}/status", [
        'status' => Order::STATUS_COMPLETED,
    ]);
    $order->refresh();
    expect($order->status)->toBe(Order::STATUS_COMPLETED);
    // Order items harus terupdate menjadi COMPLETED
    expect($order->items()->first()->status)->toBe('COMPLETED');
});

test('9. delete order hanya diizinkan untuk status DRAFT tanpa histori transaksi', function () {
    // 1. Order DRAFT berhasil dihapus
    $draftOrder = Order::create([
        'order_number' => Order::generateOrderNumber(),
        'customer_id' => $this->customer->id,
        'order_date' => now()->toDateString(),
        'status' => Order::STATUS_DRAFT,
        'created_by' => $this->admin->id,
    ]);

    $draftOrder->items()->create([
        'item_number' => 1,
        'grammage_id' => $this->grammage->id,
        'target_kg' => 200.000,
        'tariff_per_kg' => 3750.00,
        'status' => 'OPEN',
    ]);

    $delResponse = $this->actingAs($this->admin)->delete("/orders/{$draftOrder->id}");
    $delResponse->assertRedirect('/orders');
    $this->assertDatabaseMissing('orders', ['id' => $draftOrder->id]);

    // 2. Order CONFIRMED tidak dapat dihapus
    $confirmedOrder = Order::create([
        'order_number' => Order::generateOrderNumber(),
        'customer_id' => $this->customer->id,
        'order_date' => now()->toDateString(),
        'status' => Order::STATUS_CONFIRMED,
        'created_by' => $this->admin->id,
    ]);

    $failDelResponse = $this->actingAs($this->admin)->delete("/orders/{$confirmedOrder->id}");
    $failDelResponse->assertSessionHas('error');
    $this->assertDatabaseHas('orders', ['id' => $confirmedOrder->id]);
});

test('10. order menggunakan tarif default jika customer tidak punya tarif khusus dan memprioritaskan tarif khusus jika ada', function () {
    // Buat customer baru yang belum punya tarif khusus
    $otherCustomer = Customer::create([
        'customer_code' => 'CST-DEFAULT-TEST',
        'customer_name' => 'PT Pelanggan Default',
        'status' => 'ACTIVE',
    ]);

    // Buat tarif default umum untuk gramasi ini (customer_id = null)
    $defaultTariff = Tariff::create([
        'customer_id' => null,
        'grammage_id' => $this->grammage->id,
        'tariff_per_kg' => 2800.00,
        'effective_date' => now()->subDay()->toDateString(),
        'status' => 'ACTIVE',
        'notes' => 'Tarif Default Standar',
    ]);

    // A. Lookup tarif untuk customer yang tidak punya tarif khusus: Harus fallback ke tarif default
    $lookupDefaultRes = $this->actingAs($this->admin)->getJson("/orders/lookup-tariff?customer_id={$otherCustomer->id}&grammage_id={$this->grammage->id}");
    $lookupDefaultRes->assertOk();
    $lookupDefaultRes->assertJson([
        'success' => true,
        'tariff_id' => $defaultTariff->id,
        'tariff_per_kg' => 2800.00,
        'is_default' => true,
        'is_special' => false,
    ]);

    // B. Buat Order untuk otherCustomer: Item harus mendapatkan snapshot tarif default (2800)
    $orderDefaultPayload = [
        'customer_id' => $otherCustomer->id,
        'order_date' => now()->toDateString(),
        'status_action' => 'draft',
        'items' => [
            [
                'grammage_id' => $this->grammage->id,
                'target_kg' => 100.0,
            ]
        ]
    ];
    $createOrderRes = $this->actingAs($this->admin)->post('/orders', $orderDefaultPayload);
    $order = Order::where('customer_id', $otherCustomer->id)->latest('id')->first();
    expect($order)->not->toBeNull();
    $item = $order->items->first();
    expect((float) $item->tariff_per_kg)->toBe(2800.00);
    expect($item->tariff_id)->toBe($defaultTariff->id);

    // C. Lookup tarif untuk $this->customer yang PUNYA tarif khusus (3750): Harus prioritaskan tarif khusus
    $lookupSpecialRes = $this->actingAs($this->admin)->getJson("/orders/lookup-tariff?customer_id={$this->customer->id}&grammage_id={$this->grammage->id}");
    $lookupSpecialRes->assertOk();
    $lookupSpecialRes->assertJson([
        'success' => true,
        'tariff_id' => $this->tariff->id,
        'tariff_per_kg' => 3750.00,
        'is_default' => false,
        'is_special' => true,
    ]);

    // Cleanup
    $order->items()->delete();
    $order->delete();
    $defaultTariff->delete();
    $otherCustomer->delete();
});
