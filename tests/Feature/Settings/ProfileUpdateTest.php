<?php

use App\Models\User;
use Livewire\Livewire;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)->test('pages::settings.profile')
        ->set('lastname', 'Смирнов')
        ->set('name', 'Алексей')
        ->set('middlename', 'Сергеевич')
        ->set('tel', '+7 900 555-44-33')
        ->set('email', $user->email)
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $user->refresh();

    expect($user->lastname)->toBe('Смирнов')
        ->and($user->name)->toBe('Алексей')
        ->and($user->middlename)->toBe('Сергеевич')
        ->and($user->tel)->toBe('+7 900 555-44-33');
});

test('email must be unique', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    Livewire::actingAs($user)->test('pages::settings.profile')
        ->set('email', $other->email)
        ->call('updateProfileInformation')
        ->assertHasErrors('email');
});
