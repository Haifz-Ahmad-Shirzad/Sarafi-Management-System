<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AtlanticFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    public function test_registration_never_assigns_a_management_role(): void
    {
        $this->post(route('register'), [
            'name' => 'Public Account',
            'email' => 'public@example.test',
            'password' => 'Password-12345',
            'password_confirmation' => 'Password-12345',
        ])->assertRedirect(route('login'));

        $user = User::where('email', 'public@example.test')->firstOrFail();
        $this->assertCount(0, $user->roles);
        $this->assertGuest();
    }

    public function test_all_five_business_roles_are_seeded_with_separate_permissions(): void
    {
        foreach (['admin', 'manager', 'accountant', 'warehouse_staff', 'sales_staff'] as $slug) {
            $this->assertDatabaseHas('roles', ['slug' => $slug]);
        }

        $accountant = Role::where('slug', 'accountant')->firstOrFail();
        $this->assertTrue($accountant->permissions()->where('slug', 'finance.manage')->exists());
        $this->assertFalse($accountant->permissions()->where('slug', 'inventory.manage')->exists());
        $this->assertFalse($accountant->permissions()->where('slug', 'users.manage')->exists());
    }

    public function test_public_catalog_is_database_backed_and_catalog_writes_are_authorized(): void
    {
        $category = Category::where('code', 'ENG-OIL')->firstOrFail();
        $brand = Brand::where('name', 'Atlantic')->firstOrFail();
        $unit = Unit::where('code', 'L')->firstOrFail();
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'admin')->firstOrFail());

        $payload = [
            'sku' => 'ATL-5W30-1L',
            'name' => 'Atlantic 5W-30 Engine Oil',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'base_unit_id' => $unit->id,
            'description' => 'Fictional demonstration catalog product.',
            'reorder_level' => '5.000',
            'default_purchase_cost' => '420.00',
            'default_sale_price' => '575.00',
            'is_active' => '1',
        ];

        $this->actingAs($admin)->post(route('products.store'), $payload)
            ->assertRedirect(route('products.index'));

        $product = Product::where('sku', 'ATL-5W30-1L')->firstOrFail();
        $this->get(route('products.index'))->assertOk()->assertSee($product->name);
        $this->get(route('products.show', $product))->assertOk()->assertSee('Fictional demonstration catalog product.');

        $unprivileged = User::factory()->create();
        $this->actingAs($unprivileged)->post(route('products.store'), $payload)->assertForbidden();
    }

    public function test_login_attempts_are_limited_after_five_failures(): void
    {
        RateLimiter::clear('missing@example.test|127.0.0.1');
        $credentials = ['email' => 'missing@example.test', 'password' => 'wrong-password'];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('login'))->post(route('login'), $credentials)->assertSessionHasErrors('email');
        }

        $this->from(route('login'))->post(route('login'), $credentials)
            ->assertSessionHasErrors('email');
        $this->assertTrue(RateLimiter::tooManyAttempts('missing@example.test|127.0.0.1', 5));
        RateLimiter::clear('missing@example.test|127.0.0.1');
    }
}
