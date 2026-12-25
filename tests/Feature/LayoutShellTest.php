<?php

use App\Models\User;

test('dashboard shell menampilkan seluruh menu sidebar sesuai spesifikasi', function () {
    $admin = User::where('username', 'admin')->first();

    $response = $this->actingAs($admin)->get('/dashboard');

    $response->assertStatus(200);

    // Kategori Menu Sidebar
    $response->assertSee('CONTROL CENTER');
    $response->assertSee('OPERATIONS');
    $response->assertSee('MATERIAL');
    $response->assertSee('MAINTENANCE');
    $response->assertSee('MASTER DATA');
    $response->assertSee('SYSTEM');

    // Menu Control Center
    $response->assertSee('Dashboard');
    $response->assertSee('Production Monitor');
    $response->assertSee('Machine Monitor');

    // Menu Operations
    $response->assertSee('Orders');
    $response->assertSee('Production Planning');
    $response->assertSee('Production / Roll');
    $response->assertSee('Quality Control');
    $response->assertSee('Delivery / Surat Jalan');
    $response->assertSee('Kontrabon');

    // Menu Material
    $response->assertSee('Yarn / Material');
    $response->assertSee('Yarn Receipt');
    $response->assertSee('Material Movement');

    // Menu Maintenance
    $response->assertSee('Machine Maintenance');
    $response->assertSee('Downtime');
    $response->assertSee('Production Issues');

    // Menu Master Data
    $response->assertSee('Customer');
    $response->assertSee('Employee');
    $response->assertSee('Machine');
    $response->assertSee('Shift');
    $response->assertSee('Grammage');
    $response->assertSee('Yarn');
    $response->assertSee('Tariff');

    // Menu System
    $response->assertSee('Users');
    $response->assertSee('Roles');
    $response->assertSee('Audit Log');
    $response->assertSee('Backup');

    // Topbar elements
    $response->assertSee($admin->username);
    $response->assertSee('Super Admin');
    $response->assertSee('Logout');
    $response->assertSee('NOTIFIKASI PRODUKSI');
});
