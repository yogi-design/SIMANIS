<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('1. guest membuka /dashboard diarahkan ke /login', function () {
    $response = $this->get('/dashboard');

    $response->assertRedirect('/login');
    $this->assertGuest();
});

test('2. authenticated user dapat membuka /dashboard sesuai role', function () {
    $admin = User::where('username', 'admin')->first();

    $response = $this->actingAs($admin)->get('/dashboard');

    $response->assertStatus(200);
    $response->assertSee('Dashboard Utama Manajerial');
});

test('3. operator membuka route owner-only menghasilkan 403 Forbidden', function () {
    $operatorRole = Role::where('role_code', Role::OPERATOR)->first();

    $operator = User::create([
        'role_id' => $operatorRole->id,
        'username' => 'operator_sec_test',
        'password' => Hash::make('secret123'),
        'status' => 'ACTIVE',
    ]);

    $response = $this->actingAs($operator)->get('/owner/reports');

    $response->assertStatus(403);

    $operator->delete();
});

test('4. inactive user mencoba login ditolak dan tidak dapat masuk', function () {
    $inactive = User::create([
        'role_id' => 1,
        'username' => 'inactive_sec_test',
        'password' => Hash::make('secret123'),
        'status' => 'INACTIVE',
    ]);

    $response = $this->from('/login')->post('/login', [
        'username' => 'inactive_sec_test',
        'password' => 'secret123',
    ]);

    $response->assertRedirect('/login');
    $response->assertSessionHasErrors(['login_failed']);
    $this->assertGuest();

    $inactive->delete();
});

test('5. logout membersihkan session dan mengarahkan kembali ke /login', function () {
    $admin = User::where('username', 'admin')->first();

    // Login dan dapatkan sesi
    $this->actingAs($admin);
    $this->assertAuthenticated();

    $response = $this->post('/logout');

    $response->assertRedirect('/login');
    $this->assertGuest();
});

test('6. authenticated user yang membuka /login otomatis diredirect ke dashboard', function () {
    $admin = User::where('username', 'admin')->first();

    $response = $this->actingAs($admin)->get('/login');

    $response->assertRedirect('/dashboard');
});

test('7. user yang dinonaktifkan di tengah sesi langsung diputus aksesnya', function () {
    $testUser = User::create([
        'role_id' => 1,
        'username' => 'revoked_sec_test',
        'password' => Hash::make('secret123'),
        'status' => 'ACTIVE',
    ]);

    // Akses pertama saat ACTIVE (200 OK)
    $response = $this->actingAs($testUser)->get('/dashboard');
    $response->assertStatus(200);

    // Ubah status jadi INACTIVE di database
    $testUser->update(['status' => 'INACTIVE']);

    // Akses berikutnya harus ditendang keluar
    $response2 = $this->actingAs($testUser)->get('/dashboard');
    $response2->assertRedirect('/login');
    $this->assertGuest();

    $testUser->delete();
});
