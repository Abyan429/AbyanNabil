<?php

use App\Enums\UserRole;
use App\Models\User;

test('staff dapat masuk dan diarahkan ke dashboard', function (): void {
    $admin = User::factory()->withRole(UserRole::SuperAdmin)->create();

    $this->post(route('login.store'), [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard.index'));

    $this->assertAuthenticatedAs($admin);

    $this->get(route('dashboard.index'))->assertOk();
});

test('tamu masuk dan diarahkan ke portal', function (): void {
    $guest = User::factory()->withRole(UserRole::Guest)->create();

    $this->post(route('login.store'), [
        'email' => $guest->email,
        'password' => 'password',
    ])->assertRedirect(route('portal.index'));

    $this->assertAuthenticatedAs($guest);

    $this->get(route('portal.index'))->assertOk();
});

test('halaman dalam memerlukan autentikasi', function (): void {
    $this->get(route('dashboard.index'))->assertRedirect(route('login'));
    $this->get(route('portal.index'))->assertRedirect(route('login'));
});

test('akun nonaktif tidak dapat masuk', function (): void {
    $user = User::factory()->withRole(UserRole::Receptionist)->create(['is_active' => false]);

    $this->from(route('login'))
        ->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('tamu tidak dapat mengakses halaman admin', function (): void {
    $guest = User::factory()->withRole(UserRole::Guest)->create();

    $this->actingAs($guest)
        ->get(route('admin.settings.index'))
        ->assertForbidden();
});
