<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductUnitConversion;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogAndSupplierManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_manage_catalog_references_and_suppliers(): void
    {
        $this->seed();
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::query()->where('slug', 'admin')->firstOrFail());
        $this->actingAs($admin);

        $this->get(route('business.catalog.index', ['entity' => 'categories']))->assertOk()->assertSee('Catalog setup');
        $this->post(route('business.catalog.store', ['entity' => 'categories']), ['code' => 'MARINE', 'name' => 'Marine Oils', 'is_active' => '1'])->assertRedirect();
        $this->assertDatabaseHas('categories', ['code' => 'MARINE', 'name' => 'Marine Oils']);
        $this->post(route('business.catalog.store', ['entity' => 'units']), ['code' => 'DRM', 'name' => 'Drum', 'symbol' => 'drum', 'decimal_places' => 0, 'is_active' => '1'])->assertRedirect();
        $this->assertDatabaseHas('units', ['code' => 'DRM', 'decimal_places' => 0]);
        $this->post(route('business.suppliers.store'), ['supplier_code' => 'SUP-TEST-01', 'name' => 'Fictional Test Supplier', 'phone' => '0700000000', 'email' => 'supplier@example.test', 'is_active' => '1'])->assertRedirect();
        $this->assertDatabaseHas('suppliers', ['supplier_code' => 'SUP-TEST-01', 'name' => 'Fictional Test Supplier']);
    }

    public function test_reference_values_in_use_are_preserved_and_non_managers_are_denied(): void
    {
        $this->seed();
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::query()->where('slug', 'admin')->firstOrFail());
        $category = Category::query()->where('code', 'ENG-OIL')->firstOrFail();
        $brand = Brand::query()->where('name', 'Atlantic')->firstOrFail();
        $unit = Unit::query()->where('code', 'L')->firstOrFail();
        Product::create(['sku' => 'ATL-CAT-TEST', 'name' => 'Linked Product', 'category_id' => $category->id, 'brand_id' => $brand->id, 'base_unit_id' => $unit->id, 'is_active' => true]);

        $this->actingAs($admin)->delete(route('business.catalog.destroy', ['entity' => 'categories', 'record' => $category->id]))
            ->assertSessionHasErrors('catalog');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        $user = User::factory()->create();
        $this->actingAs($user)->get(route('business.catalog.index', ['entity' => 'brands']))->assertForbidden();
        $this->actingAs($user)->post(route('business.suppliers.store'), ['supplier_code' => 'SUP-DENIED', 'name' => 'No Access'])->assertForbidden();
        $this->assertSame(0, Supplier::query()->where('supplier_code', 'SUP-DENIED')->count());
    }

    public function test_product_unit_conversions_are_permission_protected_and_persist_purchase_and_sale_flags(): void
    {
        $this->seed();
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::query()->where('slug', 'admin')->firstOrFail());
        $category = Category::query()->where('code', 'ENG-OIL')->firstOrFail();
        $brand = Brand::query()->where('name', 'Atlantic')->firstOrFail();
        $baseUnit = Unit::query()->where('code', 'L')->firstOrFail();
        $carton = Unit::create(['code' => 'CASE', 'name' => 'Case', 'decimal_places' => 0, 'is_active' => true]);
        $product = Product::create(['sku' => 'ATL-CONV-01', 'name' => 'Conversion Test Oil', 'category_id' => $category->id, 'brand_id' => $brand->id, 'base_unit_id' => $baseUnit->id, 'is_active' => true]);

        $this->actingAs($admin)->post(route('products.conversions.store', $product), [
            'unit_id' => $carton->id, 'conversion_factor' => '12', 'purchase_enabled' => '1', 'sale_enabled' => '1',
        ])->assertRedirect();
        $conversion = ProductUnitConversion::query()->where('product_id', $product->id)->firstOrFail();
        $this->assertSame('12.000000', $conversion->conversion_factor);

        $this->put(route('products.conversions.update', [$product, $conversion]), [
            'unit_id' => $carton->id, 'conversion_factor' => '10', 'purchase_enabled' => '1', 'sale_enabled' => '0',
        ])->assertRedirect();
        $this->assertSame('10.000000', $conversion->fresh()->conversion_factor);
        $this->assertFalse($conversion->fresh()->sale_enabled);
    }
}
