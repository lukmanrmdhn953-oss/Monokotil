<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $beans = Category::firstOrCreate(
            ['slug' => 'biji-kopi'],
            ['name' => 'Biji Kopi', 'description' => 'Kategori data contoh untuk pengujian katalog.'],
        );
        $brew = Category::firstOrCreate(
            ['slug' => 'kopi-siap-seduh'],
            ['name' => 'Kopi Siap Seduh', 'description' => 'Kategori data contoh untuk pengujian katalog.'],
        );

        $products = [
            [
                'category_id' => $beans->id,
                'name' => 'Arabica Gayo 200g',
                'slug' => 'arabica-gayo-200g',
                'sku' => 'DEMO-AG-200',
                'price' => 85000,
                'description' => 'DATA CONTOH UNTUK PENGUJIAN — Biji Arabica Gayo, kemasan 200 gram. Informasi ini bukan data produk resmi Monokotil.',
                'product_type' => 'Biji kopi Arabica',
                'origin' => 'Gayo, Aceh (contoh)',
                'weight_grams' => 200,
                'roast_level' => 'Medium (contoh)',
                'stock' => 20,
                'is_active' => true,
            ],
            [
                'category_id' => $beans->id,
                'name' => 'Robusta Mandailing 200g',
                'slug' => 'robusta-mandailing-200g',
                'sku' => 'DEMO-RM-200',
                'price' => 68000,
                'description' => 'DATA CONTOH UNTUK PENGUJIAN — Biji Robusta Mandailing, kemasan 200 gram. Informasi ini bukan data produk resmi Monokotil.',
                'product_type' => 'Biji kopi Robusta',
                'origin' => 'Mandailing, Sumatera Utara (contoh)',
                'weight_grams' => 200,
                'roast_level' => 'Dark (contoh)',
                'stock' => 16,
                'is_active' => true,
            ],
            [
                'category_id' => $beans->id,
                'name' => 'House Blend 200g',
                'slug' => 'house-blend-200g',
                'sku' => 'DEMO-HB-200',
                'price' => 75000,
                'description' => 'DATA CONTOH UNTUK PENGUJIAN — House blend, kemasan 200 gram. Komposisi dan informasi ini bukan data produk resmi Monokotil.',
                'product_type' => 'House blend',
                'origin' => null,
                'weight_grams' => 200,
                'roast_level' => 'Medium (contoh)',
                'stock' => 12,
                'is_active' => true,
            ],
            [
                'category_id' => $brew->id,
                'name' => 'Drip Bag Coffee',
                'slug' => 'drip-bag-coffee',
                'sku' => 'DEMO-DB-001',
                'price' => 12000,
                'description' => 'DATA CONTOH UNTUK PENGUJIAN — Kopi drip bag satu sajian. Informasi ini bukan data produk resmi Monokotil.',
                'product_type' => 'Drip bag',
                'origin' => null,
                'weight_grams' => null,
                'roast_level' => null,
                'stock' => 30,
                'is_active' => true,
            ],
        ];

        foreach ($products as $product) {
            Product::firstOrCreate(['slug' => $product['slug']], $product);
        }
    }
}
