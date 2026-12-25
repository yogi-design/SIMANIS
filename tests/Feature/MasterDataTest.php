<?php

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Grammage;
use App\Models\Machine;
use App\Models\Shift;
use App\Models\Tariff;
use App\Models\User;
use App\Models\Yarn;

beforeEach(function () {
    $this->admin = User::where('username', 'admin')->first();
});

test('tamu yang mengakses master data diarahkan ke login', function () {
    $response = $this->get('/master/customers');
    $response->assertRedirect('/login');
});

test('admin dapat mengakses seluruh halaman index master data', function () {
    $routes = [
        '/master/customers',
        '/master/employees',
        '/master/machines',
        '/master/shifts',
        '/master/grammages',
        '/master/yarns',
        '/master/tariffs',
    ];

    foreach ($routes as $route) {
        $response = $this->actingAs($this->admin)->get($route);
        $response->assertStatus(200);
    }
});

test('crud customer berfungsi dengan baik', function () {
    // 1. Create
    $postResponse = $this->actingAs($this->admin)->post('/master/customers', [
        'customer_code' => 'CST-TEST-01',
        'customer_name' => 'PT Test Maklon Textile',
        'address' => 'Jl. Industri No. 123',
        'phone' => '081234567890',
        'email' => 'contact@testmaklon.com',
        'status' => 'ACTIVE',
        'notes' => 'Customer prioritas',
    ]);
    $postResponse->assertRedirect('/master/customers');
    $this->assertDatabaseHas('customers', ['customer_code' => 'CST-TEST-01']);

    $customer = Customer::where('customer_code', 'CST-TEST-01')->first();

    // 2. Update
    $putResponse = $this->actingAs($this->admin)->put("/master/customers/{$customer->id}", [
        'customer_code' => 'CST-TEST-01',
        'customer_name' => 'PT Test Maklon Textile Updated',
        'address' => 'Jl. Industri No. 999',
        'phone' => '081234567899',
        'email' => 'contact@testmaklon.com',
        'status' => 'INACTIVE',
        'notes' => 'Customer diubah',
    ]);
    $putResponse->assertRedirect('/master/customers');
    $this->assertDatabaseHas('customers', [
        'id' => $customer->id,
        'customer_name' => 'PT Test Maklon Textile Updated',
        'status' => 'INACTIVE',
    ]);

    // 3. Delete
    $deleteResponse = $this->actingAs($this->admin)->delete("/master/customers/{$customer->id}");
    $deleteResponse->assertRedirect('/master/customers');
    $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
});

test('crud employee berfungsi dengan baik', function () {
    $postResponse = $this->actingAs($this->admin)->post('/master/employees', [
        'employee_code' => 'EMP-TEST-01',
        'employee_name' => 'Budi Operator',
        'position' => 'Operator Rajut',
        'phone' => '082211334455',
        'email' => 'budi@simanis.test',
        'status' => 'ACTIVE',
        'notes' => 'Shift 1',
    ]);
    $postResponse->assertRedirect('/master/employees');
    $this->assertDatabaseHas('employees', ['employee_code' => 'EMP-TEST-01']);

    $employee = Employee::where('employee_code', 'EMP-TEST-01')->first();

    $putResponse = $this->actingAs($this->admin)->put("/master/employees/{$employee->id}", [
        'employee_code' => 'EMP-TEST-01',
        'employee_name' => 'Budi Operator Senior',
        'position' => 'Senior Operator',
        'phone' => '082211334455',
        'email' => 'budi@simanis.test',
        'status' => 'ACTIVE',
        'notes' => 'Promosi',
    ]);
    $putResponse->assertRedirect('/master/employees');
    $this->assertDatabaseHas('employees', [
        'id' => $employee->id,
        'employee_name' => 'Budi Operator Senior',
    ]);

    $deleteResponse = $this->actingAs($this->admin)->delete("/master/employees/{$employee->id}");
    $deleteResponse->assertRedirect('/master/employees');
    $this->assertDatabaseMissing('employees', ['id' => $employee->id]);
});

test('crud machine berfungsi dengan baik', function () {
    $postResponse = $this->actingAs($this->admin)->post('/master/machines', [
        'machine_code' => 'M99',
        'machine_name' => 'Machine 99 Test',
        'brand' => 'Mayer Circular',
        'capacity_kg_day' => 250.00,
        'status' => 'ACTIVE',
        'location' => 'Lantai 2',
        'notes' => 'Unit uji coba',
    ]);
    $postResponse->assertRedirect('/master/machines');
    $this->assertDatabaseHas('machines', ['machine_code' => 'M99']);

    $machine = Machine::where('machine_code', 'M99')->first();

    $putResponse = $this->actingAs($this->admin)->put("/master/machines/{$machine->id}", [
        'machine_code' => 'M99',
        'machine_name' => 'Machine 99 Updated',
        'brand' => 'Mayer Circular V2',
        'capacity_kg_day' => 300.00,
        'status' => 'MAINTENANCE',
        'location' => 'Lantai 2 Bay B',
        'notes' => 'Dalam perawatan',
    ]);
    $putResponse->assertRedirect('/master/machines');
    $this->assertDatabaseHas('machines', [
        'id' => $machine->id,
        'status' => 'MAINTENANCE',
    ]);

    $deleteResponse = $this->actingAs($this->admin)->delete("/master/machines/{$machine->id}");
    $deleteResponse->assertRedirect('/master/machines');
    $this->assertDatabaseMissing('machines', ['id' => $machine->id]);
});

test('crud shift berfungsi dengan baik', function () {
    $postResponse = $this->actingAs($this->admin)->post('/master/shifts', [
        'shift_code' => 'S-TEST',
        'shift_name' => 'Shift Malam Test',
        'start_time' => '22:00',
        'end_time' => '06:00',
        'status' => 'ACTIVE',
        'notes' => 'Shift tambahan lembur',
    ]);
    $postResponse->assertRedirect('/master/shifts');
    $this->assertDatabaseHas('shifts', ['shift_code' => 'S-TEST']);

    $shift = Shift::where('shift_code', 'S-TEST')->first();

    $putResponse = $this->actingAs($this->admin)->put("/master/shifts/{$shift->id}", [
        'shift_code' => 'S-TEST',
        'shift_name' => 'Shift Malam Diperbarui',
        'start_time' => '23:00',
        'end_time' => '07:00',
        'status' => 'INACTIVE',
        'notes' => 'Dinonaktifkan',
    ]);
    $putResponse->assertRedirect('/master/shifts');
    $this->assertDatabaseHas('shifts', [
        'id' => $shift->id,
        'status' => 'INACTIVE',
    ]);

    $deleteResponse = $this->actingAs($this->admin)->delete("/master/shifts/{$shift->id}");
    $deleteResponse->assertRedirect('/master/shifts');
    $this->assertDatabaseMissing('shifts', ['id' => $shift->id]);
});

test('crud grammage berfungsi dengan baik', function () {
    $postResponse = $this->actingAs($this->admin)->post('/master/grammages', [
        'grammage_code' => 'G-TEST',
        'value_gram' => 210.50,
        'description' => 'Gramasi 210.5 gram kain tebal',
        'status' => 'ACTIVE',
    ]);
    $postResponse->assertRedirect('/master/grammages');
    $this->assertDatabaseHas('grammages', ['grammage_code' => 'G-TEST']);

    $grammage = Grammage::where('grammage_code', 'G-TEST')->first();

    $putResponse = $this->actingAs($this->admin)->put("/master/grammages/{$grammage->id}", [
        'grammage_code' => 'G-TEST',
        'value_gram' => 220.00,
        'description' => 'Gramasi 220 gram updated',
        'status' => 'INACTIVE',
    ]);
    $putResponse->assertRedirect('/master/grammages');
    $this->assertDatabaseHas('grammages', [
        'id' => $grammage->id,
        'status' => 'INACTIVE',
    ]);

    $deleteResponse = $this->actingAs($this->admin)->delete("/master/grammages/{$grammage->id}");
    $deleteResponse->assertRedirect('/master/grammages');
    $this->assertDatabaseMissing('grammages', ['id' => $grammage->id]);
});

test('crud yarn berfungsi dengan baik', function () {
    $postResponse = $this->actingAs($this->admin)->post('/master/yarns', [
        'yarn_code' => 'YRN-TEST',
        'yarn_name' => 'Cotton Combed 24s Super',
        'brand' => 'IndoRayon',
        'yarn_type' => 'Combed 24s',
        'unit' => 'KG',
        'status' => 'ACTIVE',
        'notes' => 'Lot benang putih',
    ]);
    $postResponse->assertRedirect('/master/yarns');
    $this->assertDatabaseHas('yarns', ['yarn_code' => 'YRN-TEST']);

    $yarn = Yarn::where('yarn_code', 'YRN-TEST')->first();

    $putResponse = $this->actingAs($this->admin)->put("/master/yarns/{$yarn->id}", [
        'yarn_code' => 'YRN-TEST',
        'yarn_name' => 'Cotton Combed 24s Premium',
        'brand' => 'IndoRayon Prima',
        'yarn_type' => 'Combed 24s',
        'unit' => 'KG',
        'status' => 'INACTIVE',
        'notes' => 'Stok habis',
    ]);
    $putResponse->assertRedirect('/master/yarns');
    $this->assertDatabaseHas('yarns', [
        'id' => $yarn->id,
        'status' => 'INACTIVE',
    ]);

    $deleteResponse = $this->actingAs($this->admin)->delete("/master/yarns/{$yarn->id}");
    $deleteResponse->assertRedirect('/master/yarns');
    $this->assertDatabaseMissing('yarns', ['id' => $yarn->id]);
});

test('crud tariff berfungsi dengan baik', function () {
    // Siapkan 1 customer & 1 grammage sementara
    $cust = Customer::create([
        'customer_code' => 'CST-TARIFF-TMP',
        'customer_name' => 'Customer Tarif Test',
        'status' => 'ACTIVE',
    ]);

    $gram = Grammage::first(); // menggunakan G145 yang sudah ada

    $postResponse = $this->actingAs($this->admin)->post('/master/tariffs', [
        'customer_id' => $cust->id,
        'grammage_id' => $gram->id,
        'tariff_per_kg' => 2750.00,
        'effective_date' => '2026-01-01',
        'end_date' => '2026-12-31',
        'status' => 'ACTIVE',
        'notes' => 'Kesepakatan PO 2026',
    ]);
    $postResponse->assertRedirect('/master/tariffs');
    $this->assertDatabaseHas('tariffs', [
        'customer_id' => $cust->id,
        'grammage_id' => $gram->id,
        'tariff_per_kg' => 2750.00,
    ]);

    $tariff = Tariff::where('customer_id', $cust->id)->where('grammage_id', $gram->id)->first();

    $putResponse = $this->actingAs($this->admin)->put("/master/tariffs/{$tariff->id}", [
        'customer_id' => $cust->id,
        'grammage_id' => $gram->id,
        'tariff_per_kg' => 3000.00,
        'effective_date' => '2026-01-01',
        'end_date' => '2026-12-31',
        'status' => 'INACTIVE',
        'notes' => 'Revisi harga',
    ]);
    $putResponse->assertRedirect('/master/tariffs');
    $this->assertDatabaseHas('tariffs', [
        'id' => $tariff->id,
        'tariff_per_kg' => 3000.00,
        'status' => 'INACTIVE',
    ]);

    $deleteResponse = $this->actingAs($this->admin)->delete("/master/tariffs/{$tariff->id}");
    $deleteResponse->assertRedirect('/master/tariffs');
    $this->assertDatabaseMissing('tariffs', ['id' => $tariff->id]);

    $cust->delete();
});

test('crud tariff default (tanpa customer_id) dan filter default/special berfungsi dengan baik', function () {
    $gram = Grammage::first();

    // 1. Simpan tarif default umum (customer_id kosong)
    $postResponse = $this->actingAs($this->admin)->post('/master/tariffs', [
        'customer_id' => '', // kosong = default umum
        'grammage_id' => $gram->id,
        'tariff_per_kg' => 2600.00,
        'effective_date' => '2026-01-01',
        'status' => 'ACTIVE',
        'notes' => 'Tarif Standar Default Umum',
    ]);
    $postResponse->assertRedirect('/master/tariffs');
    $this->assertDatabaseHas('tariffs', [
        'customer_id' => null,
        'grammage_id' => $gram->id,
        'tariff_per_kg' => 2600.00,
    ]);

    $defaultTariff = Tariff::whereNull('customer_id')->where('grammage_id', $gram->id)->first();
    expect($defaultTariff->isDefault())->toBeTrue();
    expect($defaultTariff->isSpecial())->toBeFalse();

    // 2. Filter index: customer_id=default
    $filterDefaultRes = $this->actingAs($this->admin)->get('/master/tariffs?customer_id=default');
    $filterDefaultRes->assertOk();
    $filterDefaultRes->assertSee('TARIF STANDAR DEFAULT');

    // 3. Filter index: customer_id=special
    $filterSpecialRes = $this->actingAs($this->admin)->get('/master/tariffs?customer_id=special');
    $filterSpecialRes->assertOk();

    // 4. Update tarif default
    $putResponse = $this->actingAs($this->admin)->put("/master/tariffs/{$defaultTariff->id}", [
        'customer_id' => '',
        'grammage_id' => $gram->id,
        'tariff_per_kg' => 2650.00,
        'effective_date' => '2026-01-01',
        'status' => 'ACTIVE',
        'notes' => 'Update Tarif Standar Default',
    ]);
    $putResponse->assertRedirect('/master/tariffs');
    $this->assertDatabaseHas('tariffs', [
        'id' => $defaultTariff->id,
        'customer_id' => null,
        'tariff_per_kg' => 2650.00,
    ]);

    // Cleanup
    $defaultTariff->delete();
});
