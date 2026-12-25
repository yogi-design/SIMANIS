<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('operator berhasil login dan diarahkan ke operator dashboard', function () {
    $operatorRole = Role::where('role_code', Role::OPERATOR)->first();

    $operatorUser = User::create([
        'role_id' => $operatorRole->id,
        'username' => 'test_operator_user',
        'password' => Hash::make('operator123'),
        'status' => 'ACTIVE',
    ]);

    $response = $this->from('/login')->post('/login', [
        'username' => 'test_operator_user',
        'password' => 'operator123',
    ]);

    $response->assertRedirect('/operator/dashboard');
    $this->assertAuthenticatedAs($operatorUser);

    // Verifikasi akses ke /operator/dashboard (200 OK)
    $dashResponse = $this->actingAs($operatorUser)->get('/operator/dashboard');
    $dashResponse->assertStatus(200);
    $dashResponse->assertSee('Operator');

    // Verifikasi operator dilarang mengakses /dashboard manajerial (403 Forbidden)
    $forbiddenResponse = $this->actingAs($operatorUser)->get('/dashboard');
    $forbiddenResponse->assertStatus(403);

    $operatorUser->delete();
});

test('admin berhasil login dan diarahkan ke dashboard manajerial', function () {
    $adminRole = Role::where('role_code', Role::ADMIN)->first();

    $adminUser = User::create([
        'role_id' => $adminRole->id,
        'username' => 'test_admin_user',
        'password' => Hash::make('admin123'),
        'status' => 'ACTIVE',
    ]);

    $response = $this->from('/login')->post('/login', [
        'username' => 'test_admin_user',
        'password' => 'admin123',
    ]);

    $response->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($adminUser);

    // Verifikasi akses ke /dashboard (200 OK)
    $dashResponse = $this->actingAs($adminUser)->get('/dashboard');
    $dashResponse->assertStatus(200);

    // Verifikasi admin dilarang mengakses /operator/dashboard (403 Forbidden)
    $forbiddenResponse = $this->actingAs($adminUser)->get('/operator/dashboard');
    $forbiddenResponse->assertStatus(403);

    $adminUser->delete();
});

test('owner diarahkan ke /dashboard', function () {
    $ownerRole = Role::where('role_code', Role::OWNER)->first();

    $ownerUser = User::create([
        'role_id' => $ownerRole->id,
        'username' => 'test_owner_user',
        'password' => Hash::make('owner123'),
        'status' => 'ACTIVE',
    ]);

    expect($ownerUser->getDashboardRedirectUrl())->toBe('/dashboard');
    expect($ownerUser->isOwner())->toBeTrue();
    expect($ownerUser->isOperator())->toBeFalse();

    $response = $this->actingAs($ownerUser)->get('/dashboard');
    $response->assertStatus(200);

    $ownerUser->delete();
});

test('supervisor diarahkan ke /dashboard', function () {
    $spvRole = Role::where('role_code', Role::SUPERVISOR)->first();

    $spvUser = User::create([
        'role_id' => $spvRole->id,
        'username' => 'test_spv_user',
        'password' => Hash::make('spv123'),
        'status' => 'ACTIVE',
    ]);

    expect($spvUser->getDashboardRedirectUrl())->toBe('/dashboard');
    expect($spvUser->isSupervisor())->toBeTrue();

    $response = $this->actingAs($spvUser)->get('/dashboard');
    $response->assertStatus(200);

    $spvUser->delete();
});

test('superadmin diarahkan ke /dashboard', function () {
    $superadminUser = User::where('username', 'admin')->first();

    expect($superadminUser->getDashboardRedirectUrl())->toBe('/dashboard');
    expect($superadminUser->isSuperAdmin())->toBeTrue();

    $response = $this->actingAs($superadminUser)->get('/dashboard');
    $response->assertStatus(200);
});
