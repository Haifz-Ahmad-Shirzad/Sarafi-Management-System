<?php

namespace Tests\Unit;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Currency;
use App\Models\Product;
use App\Models\ProductUnitConversion;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AtlanticModelsTest extends TestCase
{
    #[DataProvider('modelTableNames')]
    public function test_models_use_their_migration_table_and_primary_key(string $model, string $table): void
    {
        $instance = new $model;

        self::assertSame($table, $instance->getTable());
        self::assertSame('id', $instance->getKeyName());
        self::assertTrue($instance->getIncrementing());
    }

    public static function modelTableNames(): array
    {
        return [
            'category' => [Category::class, 'categories'],
            'brand' => [Brand::class, 'brands'],
            'unit' => [Unit::class, 'units'],
            'product' => [Product::class, 'products'],
            'product unit conversion' => [ProductUnitConversion::class, 'product_unit_conversions'],
            'supplier' => [Supplier::class, 'suppliers'],
            'warehouse' => [Warehouse::class, 'warehouses'],
        ];
    }

    public function test_currency_uses_its_string_code_as_a_non_incrementing_primary_key(): void
    {
        $currency = new Currency(['code' => 'AFN']);

        self::assertSame('currencies', $currency->getTable());
        self::assertSame('code', $currency->getKeyName());
        self::assertSame('AFN', $currency->getKey());
        self::assertSame('string', $currency->getKeyType());
        self::assertFalse($currency->getIncrementing());
    }

    public function test_catalog_relationships_match_the_migration_foreign_keys(): void
    {
        $category = new Category;
        $product = new Product;
        $unit = new Unit;
        $conversion = new ProductUnitConversion;

        self::assertInstanceOf(BelongsTo::class, $category->parent());
        self::assertSame('parent_id', $category->parent()->getForeignKeyName());
        self::assertInstanceOf(HasMany::class, $category->children());
        self::assertSame('parent_id', $category->children()->getForeignKeyName());
        self::assertInstanceOf(HasMany::class, $category->products());
        self::assertInstanceOf(HasMany::class, (new Brand)->products());
        self::assertInstanceOf(HasMany::class, $unit->products());
        self::assertSame('base_unit_id', $unit->products()->getForeignKeyName());
        self::assertInstanceOf(HasMany::class, $unit->conversions());
        self::assertInstanceOf(BelongsTo::class, $product->category());
        self::assertInstanceOf(BelongsTo::class, $product->brand());
        self::assertInstanceOf(BelongsTo::class, $product->baseUnit());
        self::assertSame('base_unit_id', $product->baseUnit()->getForeignKeyName());
        self::assertInstanceOf(HasMany::class, $product->conversions());
        self::assertInstanceOf(BelongsTo::class, $conversion->product());
        self::assertInstanceOf(BelongsTo::class, $conversion->unit());
    }

    public function test_decimal_and_boolean_casts_match_the_schema(): void
    {
        $currencyCasts = (new Currency)->getCasts();
        $unitCasts = (new Unit)->getCasts();
        $productCasts = (new Product)->getCasts();
        $conversionCasts = (new ProductUnitConversion)->getCasts();
        $currency = new Currency([
            'is_base_currency' => 1,
            'is_active' => 0,
        ]);
        $unit = new Unit([
            'decimal_places' => '2',
            'is_active' => 0,
        ]);
        $product = new Product([
            'expiry_tracked' => 1,
            'reorder_level' => '1.2',
            'default_purchase_cost' => '12.3',
            'default_sale_price' => '15.5',
            'net_weight_kg' => '2.25',
            'is_active' => 1,
        ]);
        $conversion = new ProductUnitConversion([
            'conversion_factor' => '2.5',
            'purchase_enabled' => 1,
            'sale_enabled' => 0,
        ]);

        self::assertSame('boolean', $currencyCasts['is_base_currency']);
        self::assertSame('boolean', $currencyCasts['is_active']);
        self::assertTrue($currency->is_base_currency);
        self::assertFalse($currency->is_active);
        self::assertSame('integer', $unitCasts['decimal_places']);
        self::assertSame('boolean', $unitCasts['is_active']);
        self::assertSame(2, $unit->decimal_places);
        self::assertFalse($unit->is_active);
        self::assertSame('decimal:3', $productCasts['reorder_level']);
        self::assertSame('decimal:2', $productCasts['default_purchase_cost']);
        self::assertSame('decimal:2', $productCasts['default_sale_price']);
        self::assertSame('decimal:3', $productCasts['net_weight_kg']);
        self::assertSame('boolean', $productCasts['expiry_tracked']);
        self::assertSame('boolean', $productCasts['is_active']);
        self::assertSame('1.200', $product->reorder_level);
        self::assertSame('12.30', $product->default_purchase_cost);
        self::assertSame('15.50', $product->default_sale_price);
        self::assertSame('2.250', $product->net_weight_kg);
        self::assertTrue($product->expiry_tracked);
        self::assertTrue($product->is_active);
        self::assertSame('decimal:6', $conversionCasts['conversion_factor']);
        self::assertSame('boolean', $conversionCasts['purchase_enabled']);
        self::assertSame('boolean', $conversionCasts['sale_enabled']);
        self::assertSame('2.500000', $conversion->conversion_factor);
        self::assertTrue($conversion->purchase_enabled);
        self::assertFalse($conversion->sale_enabled);
        self::assertSame('boolean', (new Brand)->getCasts()['is_active']);
        self::assertSame('boolean', (new Supplier)->getCasts()['is_active']);
        self::assertSame('boolean', (new Warehouse)->getCasts()['is_default']);
        self::assertSame('boolean', (new Warehouse)->getCasts()['is_active']);
        self::assertTrue((new Brand(['is_active' => 1]))->is_active);
        self::assertFalse((new Supplier(['is_active' => 0]))->is_active);
        self::assertTrue((new Warehouse(['is_default' => 1]))->is_default);
        self::assertFalse((new Warehouse(['is_active' => 0]))->is_active);
    }
}
