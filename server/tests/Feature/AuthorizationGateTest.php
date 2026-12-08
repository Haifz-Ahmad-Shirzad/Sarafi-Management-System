<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AuthorizationGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_gate_bypass_is_honored_by_web_and_api_middleware(): void
    {
        $this->seed();
        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();
        $adminRole->permissions()->detach(Permission::query()->where('slug', 'dashboard.view')->value('id'));
        $admin = User::factory()->create();
        $admin->roles()->attach($adminRole);

        $this->assertFalse($admin->hasPermissionTo('dashboard.view'));
        $this->assertTrue(Gate::forUser($admin)->allows('dashboard.view'));
        $this->actingAs($admin)->get(route('dashboard'))->assertOk();

        $token = $admin->createToken('acceptance-test')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/v1/dashboard')->assertOk();
    }

    public function test_authorized_staff_are_allowed_and_unassigned_staff_are_denied(): void
    {
        $this->seed();
        $warehouse = User::factory()->create();
        $warehouse->roles()->attach(Role::query()->where('slug', 'warehouse_staff')->firstOrFail());
        $this->actingAs($warehouse)->get(route('dashboard'))->assertOk();
        $this->get(route('business.inventory.index'))->assertOk();
        $this->get(route('business.sales.index'))->assertForbidden();
        $this->post(route('business.returns.sales.store'), [])->assertForbidden();

        $cashier = User::factory()->create();
        $cashier->roles()->attach(Role::query()->where('slug', 'cashier')->firstOrFail());
        $this->actingAs($cashier)->get(route('dashboard'))->assertForbidden();
        $this->get(route('business.sales.index'))->assertForbidden();
    }

    public function test_unauthenticated_user_is_redirected_before_permission_checks(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }
}
