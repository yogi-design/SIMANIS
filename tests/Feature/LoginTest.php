<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('halaman login dapat diakses dan menampilkan identitas SIMANIS', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
    $response->assertSee('SIMANIS');
    $response->assertSee('Pusat Kendali Produksi Maklon');
    $response->assertSee('Sistem Manajemen Maklon Integrasi');
    $response->assertSee('Username');
    $response->assertSee('Password');
    $response->assertSee('Ingat Sesi Saya');
    $response->assertSee('MASUK');
});

test('validasi error muncul jika username dan password kosong', function () {
    $response = $this->from('/login')->post('/login', [
        'username' => '',
        'password' => '',
    ]);

    $response->assertRedirect('/login');
    $response->assertSessionHasErrors(['username', 'password']);
});

test('login gagal jika kredensial salah dan menampilkan pesan aman', function () {
    $response = $this->from('/login')->post('/login', [
        'username' => 'wrong_user_test',
        'password' => 'wrong_pass_test',
    ]);

    $response->assertRedirect('/login');
    $response->assertSessionHasErrors(['login_failed']);
    $this->assertGuest();
});

test('user dengan status selain ACTIVE tidak diizinkan login', function () {
    // Siapkan user non-aktif sementara
    $inactiveUser = User::create([
        'role_id' => 1,
        'username' => 'test_user_inactive',
        'password' => Hash::make('password123'),
        'status' => 'INACTIVE',
    ]);

    $response = $this->from('/login')->post('/login', [
        'username' => 'test_user_inactive',
        'password' => 'password123',
    ]);

    $response->assertRedirect('/login');
    $response->assertSessionHasErrors(['login_failed']);
    $this->assertGuest();

    $inactiveUser->delete();
});

test('user aktif berhasil login dengan password ter-hash dan update last_login_at', function () {
    $response = $this->from('/login')->post('/login', [
        'username' => 'admin',
        'password' => 'admin123',
    ]);

    $response->assertRedirect('/dashboard');
    $this->assertAuthenticated();

    $user = User::where('username', 'admin')->first();
    expect($user->last_login_at)->not->toBeNull();
});

test('user dapat logout dan sesi dibersihkan', function () {
    $user = User::where('username', 'admin')->first();

    $response = $this->actingAs($user)->post('/logout');

    $response->assertRedirect('/login');
    $this->assertGuest();
});
