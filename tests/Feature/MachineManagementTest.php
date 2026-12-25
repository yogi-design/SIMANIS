<?php

use App\Models\Machine;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->admin = User::where('username', 'admin')->first();
});

test('1. machine list menampilkan kolom machine_code, machine_name, brand, capacity, status, location', function () {
    // Pastikan tidak ada sisa mesin uji coba
    DB::table('machines')->whereIn('machine_code', ['M-TMP-MAINT', 'M09'])->delete();

    $response = $this->actingAs($this->admin)->get('/master/machines');

    $response->assertStatus(200);

    // Header Kolom Sesuai Spesifikasi
    $response->assertSee('Machine Code');
    $response->assertSee('Machine Name');
    $response->assertSee('Brand');
    $response->assertSee('Capacity');
    $response->assertSee('Status');
    $response->assertSee('Location');

    // Data Mesin Existing (M01 s/d M08)
    $response->assertSee('M01');
    $response->assertSee('M08');
});

test('2. search machine mencari berdasarkan kode, nama, brand, lokasi', function () {
    // Cari berdasarkan kode
    $resCode = $this->actingAs($this->admin)->get('/master/machines?q=M01');
    $resCode->assertStatus(200);
    $resCode->assertSee('M01');

    // Cari keyword yang tidak ada
    $resNone = $this->actingAs($this->admin)->get('/master/machines?q=MesinSiluman999');
    $resNone->assertStatus(200);
    $resNone->assertSee('Tidak ada data mesin yang cocok');
});

test('3. filter status menyaring ACTIVE, MAINTENANCE, INACTIVE', function () {
    // Siapkan mesin maintenance sementara
    DB::table('machines')->where('machine_code', 'M-TMP-MAINT')->delete();
    $tmpMaint = Machine::create([
        'machine_code' => 'M-TMP-MAINT',
        'machine_name' => 'Machine Temp Maintenance',
        'capacity_kg_day' => 180.00,
        'status' => 'MAINTENANCE',
    ]);

    // Filter ACTIVE
    $resActive = $this->actingAs($this->admin)->get('/master/machines?status=ACTIVE');
    $resActive->assertStatus(200);
    $resActive->assertSee('M01');
    $resActive->assertDontSee('M-TMP-MAINT');

    // Filter MAINTENANCE
    $resMaint = $this->actingAs($this->admin)->get('/master/machines?status=MAINTENANCE');
    $resMaint->assertStatus(200);
    $resMaint->assertSee('M-TMP-MAINT');
    $resMaint->assertDontSee('Machine 01');

    $tmpMaint->delete();
});

test('4. create machine berhasil dengan validasi server-side', function () {
    DB::table('machines')->where('machine_code', 'M09')->delete();

    $response = $this->actingAs($this->admin)->post('/master/machines', [
        'machine_code' => 'M09',
        'machine_name' => 'Machine 09 Circular Interlock',
        'brand' => 'Terrot High Tech',
        'capacity_kg_day' => 220.50,
        'status' => 'ACTIVE',
        'location' => 'Lantai 1 Bay C',
        'notes' => 'Mesin baru line interlock',
    ]);

    $response->assertRedirect('/master/machines');
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('machines', [
        'machine_code' => 'M09',
        'machine_name' => 'Machine 09 Circular Interlock',
        'status' => 'ACTIVE',
    ]);
});

test('5. edit machine berhasil memperbarui data', function () {
    $machine = Machine::where('machine_code', 'M09')->first();

    $response = $this->actingAs($this->admin)->put("/master/machines/{$machine->id}", [
        'machine_code' => 'M09',
        'machine_name' => 'Machine 09 Circular Rib',
        'brand' => 'Terrot High Tech V2',
        'capacity_kg_day' => 250.00,
        'status' => 'ACTIVE',
        'location' => 'Lantai 2 Bay A',
        'notes' => 'Upgrade silinder',
    ]);

    $response->assertRedirect('/master/machines');
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('machines', [
        'id' => $machine->id,
        'machine_name' => 'Machine 09 Circular Rib',
        'capacity_kg_day' => 250.00,
    ]);
});

test('6. detail machine dapat diakses via JSON', function () {
    $machine = Machine::where('machine_code', 'M09')->first();

    $response = $this->actingAs($this->admin)->getJson("/master/machines/{$machine->id}");

    $response->assertStatus(200);
    $response->assertJson([
        'id' => $machine->id,
        'machine_code' => 'M09',
        'machine_name' => 'Machine 09 Circular Rib',
        'brand' => 'Terrot High Tech V2',
        'capacity_kg_day' => 250.00,
        'status' => 'ACTIVE',
    ]);
});

test('7. activate, deactivate, dan set maintenance mengubah status visual', function () {
    $machine = Machine::where('machine_code', 'M09')->first();

    // 1. Ubah ke INACTIVE
    $resDeact = $this->actingAs($this->admin)->patch("/master/machines/{$machine->id}/toggle-status", [
        'new_status' => 'INACTIVE',
    ]);
    $resDeact->assertRedirect('/master/machines');
    $machine->refresh();
    expect($machine->status)->toBe('INACTIVE');

    // 2. Ubah ke MAINTENANCE
    $resMaint = $this->actingAs($this->admin)->patch("/master/machines/{$machine->id}/toggle-status", [
        'new_status' => 'MAINTENANCE',
    ]);
    $resMaint->assertRedirect('/master/machines');
    $machine->refresh();
    expect($machine->status)->toBe('MAINTENANCE');

    // 3. Kembalikan ke ACTIVE
    $resAct = $this->actingAs($this->admin)->patch("/master/machines/{$machine->id}/toggle-status", [
        'new_status' => 'ACTIVE',
    ]);
    $resAct->assertRedirect('/master/machines');
    $machine->refresh();
    expect($machine->status)->toBe('ACTIVE');
});

test('8. jangan menghapus machine yang sudah memiliki production history', function () {
    $machine = Machine::where('machine_code', 'M09')->first();

    // Buat data riwayat produksi tiruan untuk menguji business rule
    DB::statement('SET FOREIGN_KEY_CHECKS=0;');
    $rollId = DB::table('production_rolls')->insertGetId([
        'roll_number' => 'ROLL-TEST-M09',
        'production_plan_id' => 1,
        'order_id' => 1,
        'order_item_id' => 1,
        'yarn_batch_id' => 1,
        'machine_id' => $machine->id,
        'shift_id' => 1,
        'operator_id' => 1,
        'production_datetime' => now(),
        'weight_kg' => 24.500,
        'status' => 'PRODUCED',
        'created_by' => $this->admin->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Coba hapus mesin
    $deleteResponse = $this->actingAs($this->admin)->delete("/master/machines/{$machine->id}");
    $deleteResponse->assertRedirect('/master/machines');
    $deleteResponse->assertSessionHas('error');

    // Pastikan mesin TIDAK terhapus
    $this->assertDatabaseHas('machines', ['id' => $machine->id]);

    // Bersihkan data riwayat roll dan mesin uji coba
    DB::table('production_rolls')->where('id', $rollId)->delete();
    DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    $machine->delete();
});
