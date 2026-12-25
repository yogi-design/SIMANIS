<?php

use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->admin = User::where('username', 'admin')->first();
});

test('1. create customer berhasil dengan validasi server-side', function () {
    $response = $this->actingAs($this->admin)->post('/master/customers', [
        'customer_code' => 'CST-P3A-01',
        'customer_name' => 'PT Tekstil Mandiri Sejahtera',
        'address' => 'Kawasan Industri Rancaekek KM 23',
        'phone' => '081299887766',
        'email' => 'sales@mandiritekstil.co.id',
        'status' => 'ACTIVE',
        'notes' => 'Mitra kain combed 30s',
    ]);

    $response->assertRedirect('/master/customers');
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('customers', [
        'customer_code' => 'CST-P3A-01',
        'customer_name' => 'PT Tekstil Mandiri Sejahtera',
        'status' => 'ACTIVE',
    ]);
});

test('2. edit customer berhasil memperbarui data', function () {
    $customer = Customer::where('customer_code', 'CST-P3A-01')->first();

    $response = $this->actingAs($this->admin)->put("/master/customers/{$customer->id}", [
        'customer_code' => 'CST-P3A-01',
        'customer_name' => 'PT Tekstil Mandiri Sejahtera Tbk',
        'address' => 'Kawasan Industri Rancaekek No 45',
        'phone' => '081299880000',
        'email' => 'corporate@mandiritekstil.co.id',
        'status' => 'ACTIVE',
        'notes' => 'Catatan revisi',
    ]);

    $response->assertRedirect('/master/customers');
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('customers', [
        'id' => $customer->id,
        'customer_name' => 'PT Tekstil Mandiri Sejahtera Tbk',
        'phone' => '081299880000',
    ]);
});

test('3. search customer mencari berdasarkan kode, nama, telepon, email', function () {
    // Cari berdasarkan nama
    $responseName = $this->actingAs($this->admin)->get('/master/customers?q=Mandiri');
    $responseName->assertStatus(200);
    $responseName->assertSee('PT Tekstil Mandiri Sejahtera Tbk');

    // Cari berdasarkan kode
    $responseCode = $this->actingAs($this->admin)->get('/master/customers?q=CST-P3A-01');
    $responseCode->assertStatus(200);
    $responseCode->assertSee('CST-P3A-01');

    // Cari keyword yang tidak ada
    $responseMissing = $this->actingAs($this->admin)->get('/master/customers?q=KeywordTidakAdaSamaSekali');
    $responseMissing->assertStatus(200);
    $responseMissing->assertSee('Tidak ada data customer yang cocok');
});

test('4. filter status menyaring customer ACTIVE dan INACTIVE', function () {
    // Buat customer kedua dengan status INACTIVE
    $inactive = Customer::create([
        'customer_code' => 'CST-P3A-INACT',
        'customer_name' => 'CV Mitra Nonaktif',
        'status' => 'INACTIVE',
    ]);

    // Filter ACTIVE
    $responseActive = $this->actingAs($this->admin)->get('/master/customers?status=ACTIVE');
    $responseActive->assertStatus(200);
    $responseActive->assertSee('CST-P3A-01');
    $responseActive->assertDontSee('CST-P3A-INACT');

    // Filter INACTIVE
    $responseInactive = $this->actingAs($this->admin)->get('/master/customers?status=INACTIVE');
    $responseInactive->assertStatus(200);
    $responseInactive->assertSee('CST-P3A-INACT');
    $responseInactive->assertDontSee('CST-P3A-01');

    $inactive->delete();
});

test('5. deactivate dan activate (soft deactivation) mengubah status customer', function () {
    $customer = Customer::where('customer_code', 'CST-P3A-01')->first();
    expect($customer->status)->toBe('ACTIVE');

    // 1. Deactivate
    $toggleResponse1 = $this->actingAs($this->admin)->patch("/master/customers/{$customer->id}/toggle-status");
    $toggleResponse1->assertRedirect('/master/customers');
    $toggleResponse1->assertSessionHas('success');

    $customer->refresh();
    expect($customer->status)->toBe('INACTIVE');

    // 2. Activate kembali
    $toggleResponse2 = $this->actingAs($this->admin)->patch("/master/customers/{$customer->id}/toggle-status");
    $toggleResponse2->assertRedirect('/master/customers');

    $customer->refresh();
    expect($customer->status)->toBe('ACTIVE');
});

test('6. validasi kode unik menolak duplicate code', function () {
    $response = $this->actingAs($this->admin)->post('/master/customers', [
        'customer_code' => 'CST-P3A-01', // Kode sudah ada
        'customer_name' => 'PT Kloning Gagal',
        'status' => 'ACTIVE',
    ]);

    $response->assertSessionHasErrors(['customer_code']);
});

test('7. customer yang memiliki order tidak boleh di-hard-delete', function () {
    $customer = Customer::where('customer_code', 'CST-P3A-01')->first();

    // Buat baris order simulasi terhubung ke customer ini
    $orderId = DB::table('orders')->insertGetId([
        'order_number' => 'ORD-TEST-INTEGRITY',
        'customer_id' => $customer->id,
        'order_date' => now()->toDateString(),
        'status' => 'DRAFT',
        'created_by' => $this->admin->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Coba hapus customer
    $deleteResponse = $this->actingAs($this->admin)->delete("/master/customers/{$customer->id}");
    $deleteResponse->assertRedirect('/master/customers');
    $deleteResponse->assertSessionHas('error');

    // Pastikan customer TIDAK terhapus
    $this->assertDatabaseHas('customers', ['id' => $customer->id]);

    // Bersihkan order simulasi
    DB::table('orders')->where('id', $orderId)->delete();
});

test('8. customer view detail dapat diakses via JSON', function () {
    $customer = Customer::where('customer_code', 'CST-P3A-01')->first();

    $response = $this->actingAs($this->admin)->getJson("/master/customers/{$customer->id}");
    $response->assertStatus(200);
    $response->assertJson([
        'id' => $customer->id,
        'customer_code' => 'CST-P3A-01',
        'customer_name' => 'PT Tekstil Mandiri Sejahtera Tbk',
        'status' => 'ACTIVE',
    ]);

    // Hapus customer pengujian agar database bersih
    $customer->delete();
});
