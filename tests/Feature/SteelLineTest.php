<?php

use App\Models\Repair;
use App\Models\Status;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    $this->admin = User::where('login', 'administrator')->first();
    $this->user = User::factory()->create(['login' => 'ivan']);
});

function makeRepair(User $user, array $attributes = []): Repair
{
    return $user->repairs()->create([
        'workshop' => Repair::WORKSHOPS[0],
        'equipment' => Repair::EQUIPMENT[0],
        'inventory' => '004512',
        'priority' => Repair::PRIORITIES[0],
        'date' => now()->addDay(),
        'description' => 'Течь в системе охлаждения',
        'status_id' => Status::where('title', Status::NEW)->value('id'),
        ...$attributes,
    ]);
}

test('статусы соответствуют ТЗ', function () {
    expect(Status::pluck('title')->all())
        ->toEqualCanonicalizing(['новая', 'в работе', 'выполнена', 'отклонена']);
});

test('главная ведёт на вход, страницы входа и регистрации открываются', function () {
    $this->get('/')->assertRedirect('/login');
    $this->get('/login')->assertOk();
    $this->get('/register')->assertOk();
});

test('регистрация: роль не подменить, сотрудник попадает в «Мои заявки»', function () {
    $this->post('/register', [
        'lastname' => 'Петров',
        'name' => 'Пётр',
        'middlename' => 'Петрович',
        'tel' => '+7 900 111-22-33',
        'login' => 'petrov',
        'email' => 'petrov@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'admin',
    ])->assertRedirect('/repairs');

    $created = User::where('login', 'petrov')->first();
    expect($created)->not->toBeNull()
        ->and($created->isAdmin())->toBeFalse();
});

test('регистрация: повторные логин и email отклоняются', function () {
    $payload = [
        'lastname' => 'Иванов',
        'name' => 'Иван',
        'middlename' => 'Иванович',
        'tel' => '+7 900 111-22-33',
        'login' => 'petrov',
        'email' => 'petrov@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ];

    $this->post('/register', $payload)->assertRedirect('/repairs');
    $this->post('/logout');

    $this->from('/register')->post('/register', [
        ...$payload,
        'login' => 'petrov2',
    ])->assertRedirect('/register')->assertSessionHasErrors('email');

    $this->from('/register')->post('/register', [
        ...$payload,
        'email' => 'petrov2@example.com',
    ])->assertRedirect('/register')->assertSessionHasErrors('login');
});

test('вход: неверный пароль — сообщение на русском; administrator попадает в «Все заявки»', function () {
    $this->from('/login')->post('/login', [
        'login' => 'administrator',
        'password' => 'wrong-password',
    ])->assertRedirect('/login')
        ->assertSessionHasErrors(['login' => 'Неверный логин или пароль.']);

    $this->post('/login', [
        'login' => 'administrator',
        'password' => 'administrator',
    ])->assertRedirect('/admin/repairs');
});

test('разграничение доступа', function () {
    $this->get('/repairs')->assertRedirect('/login');
    $this->get('/admin/repairs')->assertRedirect('/login');
    $this->actingAs($this->user)->get('/admin/repairs')->assertForbidden();
    $this->actingAs($this->admin)->get('/repairs')->assertForbidden();
    $this->actingAs($this->admin)->get('/repairs/create')->assertForbidden();
});

test('создание заявки: проверка данных и статус «новая»', function () {
    Livewire::actingAs($this->user)->test('pages::repairs.create')
        ->set('workshop', '')
        ->set('inventory', '')
        ->call('save')
        ->assertHasErrors(['workshop', 'inventory']);

    Livewire::actingAs($this->user)->test('pages::repairs.create')
        ->set('workshop', Repair::WORKSHOPS[0])
        ->set('equipment', Repair::EQUIPMENT[0])
        ->set('inventory', '009911')
        ->set('priority', Repair::PRIORITIES[0])
        ->set('date', now()->addDays(2)->format('Y-m-d'))
        ->set('description', 'Замена подшипника на прессе')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect('/repairs');

    $repair = Repair::where('inventory', '009911')->first();
    expect($repair)->not->toBeNull()
        ->and($repair->status->title)->toBe(Status::NEW);
});

test('сотрудник видит только свои заявки', function () {
    $otherUser = User::factory()->create(['login' => 'sidorov']);
    makeRepair($this->user, ['inventory' => '111111']);
    makeRepair($otherUser, ['inventory' => '222222']);

    $this->actingAs($this->user)->get('/repairs')
        ->assertSee('111111')
        ->assertDontSee('222222');
});

test('администратор видит данные сотрудника и меняет статус', function () {
    $repair = makeRepair($this->user);
    $inWork = Status::where('title', Status::IN_WORK)->value('id');

    $this->actingAs($this->admin)->get('/admin/repairs')
        ->assertOk()
        ->assertSee($this->user->fullName())
        ->assertSee($this->user->tel)
        ->assertSee($this->user->email)
        ->assertSee($repair->inventory);

    Livewire::actingAs($this->admin)->test('pages::admin.repairs')
        ->set("statusIds.{$repair->id}", $inWork)
        ->call('save', $repair->id)
        ->assertHasNoErrors();

    expect($repair->fresh()->status->title)->toBe(Status::IN_WORK);
});

test('отклонить заявку можно только с причиной, сотрудник её видит', function () {
    $repair = makeRepair($this->user);
    $rejected = Status::where('title', Status::REJECTED)->value('id');

    Livewire::actingAs($this->admin)->test('pages::admin.repairs')
        ->set("statusIds.{$repair->id}", $rejected)->call('save', $repair->id)
        ->assertHasErrors("comments.{$repair->id}");
    expect($repair->fresh()->status->title)->toBe(Status::NEW);

    Livewire::actingAs($this->admin)->test('pages::admin.repairs')
        ->set("statusIds.{$repair->id}", $rejected)->set("comments.{$repair->id}", 'Оборудование списано')
        ->call('save', $repair->id)->assertHasNoErrors();
    expect($repair->fresh()->status->title)->toBe(Status::REJECTED);

    $this->actingAs($this->user)->get('/repairs')->assertSee([
        Status::REJECTED,
        'Комментарий механика',
        'Оборудование списано',
    ]);
});

test('сотрудник не может вызвать сохранение статуса', function () {
    $repair = makeRepair($this->user);
    $inWork = Status::where('title', Status::IN_WORK)->value('id');

    Livewire::actingAs($this->user)->test('pages::admin.repairs')
        ->set("statusIds.{$repair->id}", $inWork)
        ->call('save', $repair->id)
        ->assertStatus(403);

    expect($repair->fresh()->status->title)->toBe(Status::NEW);
});

test('профиль открывается и сохраняет ФИО', function () {
    $this->actingAs($this->user)->get('/settings/profile')->assertOk();

    Livewire::actingAs($this->user)->test('pages::settings.profile')
        ->set('lastname', 'Смирнов')
        ->set('name', 'Алексей')
        ->set('middlename', 'Сергеевич')
        ->set('tel', '+7 900 555-44-33')
        ->set('email', $this->user->email)
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $fresh = $this->user->fresh();
    expect($fresh->lastname)->toBe('Смирнов')
        ->and($fresh->name)->toBe('Алексей')
        ->and($fresh->middlename)->toBe('Сергеевич')
        ->and($fresh->tel)->toBe('+7 900 555-44-33');
});
