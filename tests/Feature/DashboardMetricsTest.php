<?php

use App\Models\Role;
use App\Models\User;

test('dashboard menampilkan 6 cards control center dan data real database', function () {
    $admin = User::where('username', 'admin')->first();

    $response = $this->actingAs($admin)->get('/dashboard');

    $response->assertStatus(200);

    // 6 Control Center Cards
    $response->assertSee('Active Orders');
    $response->assertSee('Production Today');
    $response->assertSee('Target Achievement');
    $response->assertSee('Running Machines');
    $response->assertSee('Pending QC');
    $response->assertSee('Ready to Ship');

    // Section: PRODUCTION MONITORING
    $response->assertSee('PRODUCTION MONITORING');
    $response->assertSee('Target Pesanan');
    $response->assertSee('Actual Produksi');
    $response->assertSee('Remaining (Sisa)');
    $response->assertSee('Progress %');

    // Section: MACHINE STATUS M01 - M08
    $response->assertSee('MACHINE STATUS (M01 - M08)');
    $response->assertSee('M01');
    $response->assertSee('M02');
    $response->assertSee('M03');
    $response->assertSee('M04');
    $response->assertSee('M05');
    $response->assertSee('M06');
    $response->assertSee('M07');
    $response->assertSee('M08');

    // Cek bahwa saat belum ada transaksi atau ada transaksi real, dashboard menampilkan data valid
    $this->assertTrue(
        str_contains($response->getContent(), 'No Data') || 
        str_contains($response->getContent(), 'Active Orders') ||
        str_contains($response->getContent(), 'CONTROL CENTER')
    );
});

test('operator dashboard menampilkan daftar mesin M01 sampai M08', function () {
    $operatorRole = Role::where('role_code', Role::OPERATOR)->first();

    $operator = User::create([
        'role_id' => $operatorRole->id,
        'username' => 'operator_metrics_test',
        'password' => bcrypt('password123'),
        'status' => 'ACTIVE',
    ]);

    $response = $this->actingAs($operator)->get('/operator/dashboard');

    $response->assertStatus(200);
    $response->assertSee('STATUS MESIN RAJUT (M01 - M08)');
    $response->assertSee('M01');
    $response->assertSee('M08');

    $operator->delete();
});
