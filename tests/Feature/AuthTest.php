<?php

use App\Models\User;
use Filament\Auth\Pages\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('unauthenticated users are redirected to login page when accessing admin panel', function () {
    $response = $this->get('/admin');

    $response->assertRedirect('/admin/login');
});

test('unauthenticated users are redirected to login page when accessing protected pages', function () {
    $response = $this->get('/admin/plafond-anggaran');

    $response->assertRedirect('/admin/login');
});

test('login page can be rendered', function () {
    $response = $this->get('/admin/login');

    $response->assertSuccessful();
});

test('users can authenticate using the filament login page component', function () {
    $user = User::factory()->create([
        'email' => 'admin@admin.com',
        'password' => bcrypt('password123'),
    ]);

    Livewire::test(Login::class)
        ->fillForm([
            'email' => 'admin@admin.com',
            'password' => 'password123',
        ])
        ->call('authenticate')
        ->assertHasNoFormErrors()
        ->assertRedirect('/admin');

    $this->assertAuthenticatedAs($user);
});

test('users cannot authenticate with invalid credentials', function () {
    User::factory()->create([
        'email' => 'admin@admin.com',
        'password' => bcrypt('password123'),
    ]);

    Livewire::test(Login::class)
        ->fillForm([
            'email' => 'admin@admin.com',
            'password' => 'wrong-password',
        ])
        ->call('authenticate')
        ->assertHasFormErrors(['email']);

    $this->assertGuest();
});

test('authenticated user can access admin dashboard', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/admin');

    $response->assertSuccessful();
});
