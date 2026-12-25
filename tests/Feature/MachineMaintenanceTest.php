<?php

use App\Models\Machine;
use App\Models\MachineDowntime;
use App\Models\MachineMaintenance;
use App\Models\ProductionIssue;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->admin = User::where('username', 'admin')->first();

    // Supervisor User
    $supervisorRole = Role::firstOrCreate(
        ['role_name' => 'SUPERVISOR'],
        ['description' => 'Supervisor Maintenance']
    );

    $this->supervisor = User::firstOrCreate(
        ['username' => 'spv_maint_test'],
        [
            'name' => 'Supervisor Maintenance Test',
            'role_id' => $supervisorRole->id,
            'password' => bcrypt('password123'),
            'status' => 'ACTIVE',
        ]
    );

    // Operator User (Unauthorized)
    $operatorRole = Role::firstOrCreate(
        ['role_name' => 'OPERATOR'],
        ['description' => 'Operator Mesin']
    );

    $this->operator = User::firstOrCreate(
        ['username' => 'op_maint_test'],
        [
            'name' => 'Operator Test',
            'role_id' => $operatorRole->id,
            'password' => bcrypt('password123'),
            'status' => 'ACTIVE',
        ]
    );

    $this->machine = Machine::firstOrCreate(
        ['machine_code' => 'MC-TEST-MAINT-01'],
        [
            'machine_name' => 'Circular Knitting Test 01',
            'brand' => 'Mayer & Cie',
            'capacity_kg_day' => 1500,
            'status' => Machine::STATUS_RUNNING,
            'location' => 'Floor 1 Section A',
        ]
    );
});

test('supervisor can access maintenance dashboard and see 4 core kpis', function () {
    // Past maintenance
    MachineMaintenance::create([
        'machine_id' => $this->machine->id,
        'maintenance_date' => now()->subDays(5)->toDateString(),
        'maintenance_type' => 'Ganti Jarum & Oli Rutin',
        'status' => MachineMaintenance::STATUS_COMPLETED,
        'technician' => 'Budi Santoso',
        'cost' => 450000,
        'created_by' => $this->supervisor->id,
    ]);

    // Next maintenance
    MachineMaintenance::create([
        'machine_id' => $this->machine->id,
        'maintenance_date' => now()->toDateString(),
        'maintenance_type' => 'Pembersihan Filter Bulanan',
        'status' => MachineMaintenance::STATUS_SCHEDULED,
        'next_maintenance_date' => now()->addDays(3)->toDateString(),
        'created_by' => $this->supervisor->id,
    ]);

    // Downtime today
    MachineDowntime::create([
        'machine_id' => $this->machine->id,
        'start_datetime' => now()->subHours(2),
        'end_datetime' => now()->subHour(),
        'duration_minutes' => 60,
        'reason' => 'Benang Kusut & Pembersihan',
        'status' => MachineDowntime::STATUS_RESOLVED,
        'reported_by' => $this->supervisor->id,
    ]);

    $response = $this->actingAs($this->supervisor)
        ->get(route('maintenance.index'));

    $response->assertOk();
    $response->assertSee('Machine Maintenance &amp; Downtime', false);
    $response->assertSee('Last Maintenance');
    $response->assertSee('Next Maintenance');
    $response->assertSee('Downtime Today');
    $response->assertSee('Downtime This Month');
    $response->assertSee('MC-TEST-MAINT-01');
});

test('operator is forbidden from accessing maintenance control center', function () {
    $response = $this->actingAs($this->operator)
        ->get(route('maintenance.index'));

    $response->assertForbidden();
});

test('warning banner triggers when maintenance is approaching within 7 days', function () {
    MachineMaintenance::create([
        'machine_id' => $this->machine->id,
        'maintenance_date' => now()->subMonth()->toDateString(),
        'maintenance_type' => 'Cek Sensor Ketegangan',
        'status' => MachineMaintenance::STATUS_SCHEDULED,
        'next_maintenance_date' => now()->addDays(2)->toDateString(),
        'created_by' => $this->supervisor->id,
    ]);

    $response = $this->actingAs($this->supervisor)
        ->get(route('maintenance.index'));

    $response->assertOk();
    $response->assertSee('PERINGATAN JADWAL PERAWATAN MESIN');
    $response->assertSee('SEGERA');
});

test('warning banner indicates overdue when scheduled maintenance date is past', function () {
    MachineMaintenance::create([
        'machine_id' => $this->machine->id,
        'maintenance_date' => now()->subDays(40)->toDateString(),
        'maintenance_type' => 'Overhaul Gearbox',
        'status' => MachineMaintenance::STATUS_SCHEDULED,
        'next_maintenance_date' => now()->subDay()->toDateString(),
        'created_by' => $this->supervisor->id,
    ]);

    $response = $this->actingAs($this->supervisor)
        ->get(route('maintenance.index'));

    $response->assertOk();
    $response->assertSee('PERINGATAN JADWAL PERAWATAN MESIN');
    $response->assertSee('OVERDUE');
});

test('supervisor can schedule maintenance and machine status syncs to maintenance when in progress', function () {
    $response = $this->actingAs($this->supervisor)
        ->post(route('maintenance.store'), [
            'machine_id' => $this->machine->id,
            'maintenance_date' => now()->toDateString(),
            'maintenance_type' => 'Perawatan Berkala 500 Jam',
            'description' => 'Pelumasan bearing dan inspeksi cam track',
            'technician' => 'Slamet Riyadi',
            'cost' => 750000,
            'next_maintenance_date' => now()->addMonth()->toDateString(),
            'status' => MachineMaintenance::STATUS_IN_PROGRESS,
        ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('machine_maintenance', [
        'machine_id' => $this->machine->id,
        'maintenance_type' => 'Perawatan Berkala 500 Jam',
        'status' => MachineMaintenance::STATUS_IN_PROGRESS,
    ]);

    $this->machine->refresh();
    expect($this->machine->status)->toBe(Machine::STATUS_MAINTENANCE);
});

test('completing maintenance restores machine status to running', function () {
    $this->machine->update(['status' => Machine::STATUS_MAINTENANCE]);

    $maintenance = MachineMaintenance::create([
        'machine_id' => $this->machine->id,
        'maintenance_date' => now()->toDateString(),
        'maintenance_type' => 'Penggantian Sabuk Timing',
        'status' => MachineMaintenance::STATUS_IN_PROGRESS,
        'created_by' => $this->supervisor->id,
    ]);

    $response = $this->actingAs($this->supervisor)
        ->patch(route('maintenance.update-status', $maintenance), [
            'status' => MachineMaintenance::STATUS_COMPLETED,
            'cost' => 1200000,
            'technician' => 'Agus Susanto',
            'next_maintenance_date' => now()->addMonths(3)->toDateString(),
        ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $maintenance->refresh();
    expect($maintenance->status)->toBe(MachineMaintenance::STATUS_COMPLETED);
    expect((float) $maintenance->cost)->toBe(1200000.0);

    $this->machine->refresh();
    expect($this->machine->status)->toBe(Machine::STATUS_RUNNING);
});

test('recording open downtime sets machine status to down automatically', function () {
    $response = $this->actingAs($this->supervisor)
        ->post(route('maintenance.downtimes.store'), [
            'machine_id' => $this->machine->id,
            'start_datetime' => now()->toDateTimeString(),
            'reason' => 'Motor Inverter Trip (Overload E-04)',
            'notes' => 'Tiba-tiba alarm berbunyi saat kecepatan tinggi',
        ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('machine_downtime', [
        'machine_id' => $this->machine->id,
        'reason' => 'Motor Inverter Trip (Overload E-04)',
        'status' => MachineDowntime::STATUS_OPEN,
    ]);

    $this->machine->refresh();
    expect($this->machine->status)->toBe(Machine::STATUS_DOWN);
});

test('resolving downtime calculates duration in minutes and restores machine status to running', function () {
    $this->machine->update(['status' => Machine::STATUS_DOWN]);

    $start = now()->subMinutes(45);
    $downtime = MachineDowntime::create([
        'machine_id' => $this->machine->id,
        'start_datetime' => $start,
        'reason' => 'Jarum Patah Masal',
        'status' => MachineDowntime::STATUS_OPEN,
        'reported_by' => $this->supervisor->id,
    ]);

    $end = now();
    $response = $this->actingAs($this->supervisor)
        ->patch(route('maintenance.downtimes.resolve', $downtime), [
            'end_datetime' => $end->toDateTimeString(),
            'action_taken' => 'Ganti 4 jarum baru dan kalibrasi yarn feeder',
        ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $downtime->refresh();
    expect($downtime->status)->toBe(MachineDowntime::STATUS_RESOLVED);
    expect($downtime->duration_minutes)->toBeGreaterThanOrEqual(40);

    $this->machine->refresh();
    expect($this->machine->status)->toBe(Machine::STATUS_RUNNING);
});

test('can record and resolve production issues with severity', function () {
    // 1. Create issue
    $response = $this->actingAs($this->supervisor)
        ->post(route('maintenance.issues.store'), [
            'machine_id' => $this->machine->id,
            'issue_date' => now()->toDateTimeString(),
            'issue_type' => 'Salur Belang (Striping Effect)',
            'severity' => ProductionIssue::SEVERITY_HIGH,
            'description' => 'Tegangan benang nomor 3 tidak stabil',
            'status' => ProductionIssue::STATUS_OPEN,
        ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $issue = ProductionIssue::where('issue_type', 'Salur Belang (Striping Effect)')->first();
    expect($issue)->not->toBeNull();
    expect($issue->severity)->toBe(ProductionIssue::SEVERITY_HIGH);

    // 2. Resolve issue
    $resolveResponse = $this->actingAs($this->supervisor)
        ->patch(route('maintenance.issues.resolve', $issue), [
            'action_taken' => 'Pembersihan ceramic tensioner dan penggantian per tensioner',
            'status' => ProductionIssue::STATUS_RESOLVED,
        ]);

    $resolveResponse->assertRedirect();
    $resolveResponse->assertSessionHas('success');

    $issue->refresh();
    expect($issue->status)->toBe(ProductionIssue::STATUS_RESOLVED);
    expect($issue->resolved_by)->not->toBeNull();
    expect($issue->resolved_at)->not->toBeNull();
});

test('can manually update machine status across running, maintenance, down, and inactive', function () {
    $allowedStatuses = [
        Machine::STATUS_RUNNING,
        Machine::STATUS_MAINTENANCE,
        Machine::STATUS_DOWN,
        Machine::STATUS_INACTIVE,
    ];

    foreach ($allowedStatuses as $status) {
        $response = $this->actingAs($this->supervisor)
            ->patch(route('maintenance.machines.update-status', $this->machine), [
                'status' => $status,
            ]);

        $response->assertRedirect();
        $this->machine->refresh();
        expect($this->machine->status)->toBe($status);
    }
});
