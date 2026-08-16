<?php

namespace Tests\Feature\Filament\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UserResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_can_list_users(): void
    {
        $users = User::factory()->count(3)->create();

        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords($users);
    }

    public function test_can_search_users_by_name_and_email(): void
    {
        $user = User::factory()->create(['name' => 'John Doe']);

        User::factory()->count(2)->create();

        Livewire::test(ListUsers::class)
            ->searchTable('John Doe')
            ->assertCanSeeTableRecords([$user])
            ->assertCanNotSeeTableRecords(User::where('id', '!=', $user->id)->get());
    }

    public function test_can_create_a_user(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Jane Doe',
                'email' => 'jane@example.com',
                'password' => 'secret-password',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect();

        $this->assertDatabaseHas(User::class, [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
        ]);
    }

    public function test_create_requires_password(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Jane Doe',
                'email' => 'jane@example.com',
            ])
            ->call('create')
            ->assertHasFormErrors(['password' => 'required']);
    }

    public function test_create_rejects_invalid_email(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Jane Doe',
                'email' => 'invalid-email',
                'password' => 'secret-password',
            ])
            ->call('create')
            ->assertHasFormErrors(['email' => 'email']);
    }

    public function test_can_edit_a_user(): void
    {
        $user = User::factory()->create();

        Livewire::test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm([
                'name' => 'Updated Name',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(User::class, [
            'id' => $user->getKey(),
            'name' => 'Updated Name',
        ]);
    }

    public function test_edit_without_password_keeps_existing_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('original-password'),
        ]);

        Livewire::test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm([
                'name' => 'Updated Name',
                'password' => null,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($user->refresh()->password === $user->password);
    }

    public function test_edit_with_new_password_updates_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('original-password'),
        ]);

        Livewire::test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm([
                'name' => 'Updated Name',
                'password' => 'new-password',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
    }
}
