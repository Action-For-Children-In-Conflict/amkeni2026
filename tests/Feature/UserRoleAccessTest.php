<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Category\Index as CategoryIndex;
use App\Livewire\Users\Index as UsersIndex;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class UserRoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_new_users_default_to_the_regular_user_role(): void
    {
        $user = User::factory()->create();

        $this->assertSame(UserRole::User, $user->fresh()->role);
    }

    public function test_users_without_a_role_are_denied_privileged_abilities(): void
    {
        $user = new User;

        $this->assertFalse(Gate::forUser($user)->allows('manage-content'));
        $this->assertFalse(Gate::forUser($user)->allows('delete-content'));
        $this->assertFalse(Gate::forUser($user)->allows('manage-users'));
    }

    public function test_regular_and_staff_users_only_see_the_blank_dashboard(): void
    {
        foreach ([UserRole::User, UserRole::Staff] as $role) {
            $user = User::factory()->create(['role' => $role->value]);

            $this->actingAs($user)
                ->get(route('dashboard', ['current_team' => $user->currentTeam->slug]))
                ->assertOk()
                ->assertDontSee('A live overview')
                ->assertDontSee('Blog Posts');

            $this->get(route('admin.categories.index'))->assertForbidden();
        }
    }

    public function test_admins_can_access_content_but_cannot_delete_it(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $category = Category::create(['title' => 'Access', 'slug' => 'access']);

        $this->actingAs($admin)
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertDontSee('wire:click.stop="openDeleteModal', false);

        Livewire::actingAs($admin)
            ->test(CategoryIndex::class)
            ->set('categoryIdToDelete', $category->id)
            ->call('confirmDelete')
            ->assertForbidden();

        $this->assertModelExists($category);
    }

    public function test_super_admins_can_delete_content(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin->value]);
        $category = Category::create(['title' => 'Access', 'slug' => 'access']);

        Livewire::actingAs($superAdmin)
            ->test(CategoryIndex::class)
            ->set('categoryIdToDelete', $category->id)
            ->call('confirmDelete')
            ->assertHasNoErrors();

        $this->assertModelMissing($category);
    }

    public function test_only_super_admins_can_assign_roles_to_other_users(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin->value]);
        $target = User::factory()->create();

        $this->actingAs($superAdmin)
            ->get(route('admin.users.index'))
            ->assertOk();

        Livewire::actingAs($superAdmin)
            ->test(UsersIndex::class)
            ->set("roleUpdates.{$target->id}", UserRole::Staff->value)
            ->call('updateRole', $target->id)
            ->assertHasNoErrors();

        $this->assertSame(UserRole::Staff, $target->fresh()->role);
    }

    public function test_admins_cannot_access_user_role_management(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_super_admins_cannot_change_their_own_role(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin->value]);

        Livewire::actingAs($superAdmin)
            ->test(UsersIndex::class)
            ->set("roleUpdates.{$superAdmin->id}", UserRole::User->value)
            ->call('updateRole', $superAdmin->id)
            ->assertHasErrors("roleUpdates.{$superAdmin->id}");

        $this->assertSame(UserRole::SuperAdmin, $superAdmin->fresh()->role);
    }

    public function test_role_management_rejects_unrecognized_roles(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin->value]);
        $target = User::factory()->create();

        Livewire::actingAs($superAdmin)
            ->test(UsersIndex::class)
            ->set("roleUpdates.{$target->id}", 'owner')
            ->call('updateRole', $target->id)
            ->assertHasErrors("roleUpdates.{$target->id}");

        $this->assertSame(UserRole::User, $target->fresh()->role);
    }
}
