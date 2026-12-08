<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Currency;
use App\Models\Unit;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['code' => 'AFN', 'name' => 'Afghan Afghani', 'symbol' => '؋', 'is_base_currency' => true],
            ['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'is_base_currency' => false],
            ['code' => 'AED', 'name' => 'UAE Dirham', 'symbol' => 'د.إ', 'is_base_currency' => false],
        ] as $attributes) {
            Currency::firstOrCreate(['code' => $attributes['code']], $attributes + ['is_active' => true]);
        }

        foreach ([
            ['code' => 'ENG-OIL', 'name' => 'Engine Oil'],
            ['code' => 'GEAR-OIL', 'name' => 'Gear Oil'],
            ['code' => 'GREASE', 'name' => 'Grease'],
            ['code' => 'COOLANT', 'name' => 'Coolant'],
        ] as $attributes) {
            Category::firstOrCreate(['code' => $attributes['code']], $attributes + ['is_active' => true]);
        }

        Brand::firstOrCreate(['name' => 'Atlantic'], ['is_active' => true]);

        foreach ([
            ['code' => 'L', 'name' => 'Litre', 'symbol' => 'L', 'decimal_places' => 3],
            ['code' => 'KG', 'name' => 'Kilogram', 'symbol' => 'kg', 'decimal_places' => 3],
            ['code' => 'EA', 'name' => 'Each', 'symbol' => 'ea', 'decimal_places' => 0],
            ['code' => 'CTN', 'name' => 'Carton', 'symbol' => 'ctn', 'decimal_places' => 0],
        ] as $attributes) {
            Unit::firstOrCreate(['code' => $attributes['code']], $attributes + ['is_active' => true]);
        }

        foreach ([
            ['code' => 'FREIGHT', 'name' => 'Freight'],
            ['code' => 'CUSTOMS', 'name' => 'Customs and duty'],
            ['code' => 'UTILITIES', 'name' => 'Utilities'],
            ['code' => 'RENT', 'name' => 'Rent'],
            ['code' => 'OTHER', 'name' => 'Other operating costs'],
        ] as $attributes) {
            \App\Models\ExpenseCategory::firstOrCreate(['code' => $attributes['code']], $attributes + ['is_active' => true]);
        }
        if (! Warehouse::query()->where('is_default', true)->exists()) {
            Warehouse::firstOrCreate(
                ['code' => 'ATL-KDH-01'],
                ['name' => 'Atlantic Kandahar Warehouse', 'location' => 'Kandahar, Afghanistan', 'is_default' => true, 'is_active' => true],
            );
        }
    }
}
