<?php

use App\Models\User;

test('guests are redirected to the login page', function () {
    $this->get('/dashboard')->assertRedirect('/login');
});

test('authenticated users are redirected according to role', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/dashboard')->assertRedirect('/repairs');

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->get('/dashboard')->assertRedirect('/admin/repairs');
});
