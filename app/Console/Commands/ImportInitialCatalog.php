<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use JsonException;
use Throwable;

class ImportInitialCatalog extends Command
{
    protected $signature = 'monokotil:catalog:import {--dry-run : Simulate the import without writing to the database}';

    protected $description = 'Import the verified initial Monokotil catalog without overwriting existing products';

    private const REQUIRED_PRODUCTS = [
        'DEMO-AG-200' => [
            'slug' => 'arabica-gayo-200g',
            'image_path' => 'products/arabica gayo.png',
        ],
        'DEMO-RM-200' => [
            'slug' => 'robusta-mandailing-200g',
            'image_path' => 'products/robusta mandailing.png',
        ],
        'DEMO-HB-200' => [
            'slug' => 'house-blend-200g',
            'image_path' => 'products/house blend.png',
        ],
        'DEMO-DB-001' => [
            'slug' => 'drip-bag-coffee',
            'image_path' => 'products/drip bag.png',
        ],
    ];

    private const PRODUCT_FIELDS = [
        'name', 'slug', 'sku', 'price', 'description', 'product_type',
        'origin', 'weight_grams', 'roast_level', 'stock', 'image_path', 'is_active',
    ];

    public function handle(): int
    {
        try {
            $catalog = $this->readCatalog();
            $this->validateCatalog($catalog);
            $this->validateImages($catalog['products']);

            $plan = $this->buildPlan($catalog);
            $this->reportPlan($plan);

            if ($this->option('dry-run')) {
                $this->info('Dry-run selesai; database tidak diubah.');

                return $plan['has_conflicts'] ? self::FAILURE : self::SUCCESS;
            }

            $result = DB::transaction(fn () => $this->importCatalog($catalog));

            $this->newLine();
            $this->info("Import selesai: {$result['created']} produk dibuat, {$result['existing']} produk dilewati, {$result['conflicts']} konflik.");

            return $result['conflicts'] > 0 ? self::FAILURE : self::SUCCESS;
        } catch (JsonException|\InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } catch (Throwable $exception) {
            $this->error('Import gagal. Transaksi dibatalkan jika sudah dimulai. Periksa error aplikasi tanpa membagikan kredensial.');

            return self::FAILURE;
        }
    }

    /** @return array{version: int, categories: array<int, array<string, mixed>>, products: array<int, array<string, mixed>>} */
    private function readCatalog(): array
    {
        $path = database_path('catalog/initial-catalog.json');

        if (! is_file($path) || ! is_readable($path)) {
            throw new \InvalidArgumentException('File snapshot katalog tidak ditemukan atau tidak dapat dibaca.');
        }

        $catalog = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        if (! is_array($catalog)) {
            throw new \InvalidArgumentException('Format snapshot katalog tidak valid.');
        }

        return $catalog;
    }

    /** @param array<string, mixed> $catalog */
    private function validateCatalog(array $catalog): void
    {
        if (($catalog['version'] ?? null) !== 1
            || ! is_array($catalog['categories'] ?? null)
            || ! is_array($catalog['products'] ?? null)) {
            throw new \InvalidArgumentException('Struktur atau versi snapshot katalog tidak didukung.');
        }

        $categories = collect($catalog['categories'])->keyBy('slug');
        $expectedCategories = [
            'biji-kopi' => 'Biji Kopi',
            'kopi-siap-seduh' => 'Kopi Siap Seduh',
        ];

        if ($categories->count() !== count($expectedCategories)) {
            throw new \InvalidArgumentException('Snapshot harus memuat dua kategori katalog yang telah diverifikasi.');
        }

        foreach ($expectedCategories as $slug => $name) {
            if (($categories->get($slug)['name'] ?? null) !== $name) {
                throw new \InvalidArgumentException("Kategori snapshot tidak cocok: {$slug}.");
            }
        }

        $products = collect($catalog['products'])->keyBy('sku');
        if ($products->count() !== count(self::REQUIRED_PRODUCTS)
            || array_diff(array_keys(self::REQUIRED_PRODUCTS), $products->keys()->all()) !== []) {
            throw new \InvalidArgumentException('Snapshot harus memuat tepat empat SKU katalog yang telah diverifikasi.');
        }

        foreach (self::REQUIRED_PRODUCTS as $sku => $identity) {
            $product = $products->get($sku);

            if (($product['slug'] ?? null) !== $identity['slug']
                || ($product['image_path'] ?? null) !== $identity['image_path']
                || ! $categories->has($product['category_slug'] ?? '')) {
                throw new \InvalidArgumentException("Data SKU {$sku} tidak sesuai snapshot katalog yang diharapkan.");
            }

            foreach (self::PRODUCT_FIELDS as $field) {
                if (! array_key_exists($field, $product)) {
                    throw new \InvalidArgumentException("Field {$field} tidak tersedia pada SKU {$sku}.");
                }
            }
        }
    }

    /** @param array<int, array<string, mixed>> $products */
    private function validateImages(array $products): void
    {
        foreach ($products as $product) {
            if (! Storage::disk('public')->exists($product['image_path'])) {
                throw new \InvalidArgumentException("Foto katalog tidak ditemukan pada storage public: {$product['image_path']}.");
            }
        }
    }

    /** @param array<string, mixed> $catalog
     *  @return array{categories: array<string, string>, products: array<int, array<string, mixed>>, has_conflicts: bool}
     */
    private function buildPlan(array $catalog): array
    {
        $categoryStates = [];
        foreach ($catalog['categories'] as $categoryData) {
            $existing = Category::query()->where('slug', $categoryData['slug'])->first();

            $categoryStates[$categoryData['slug']] = match (true) {
                ! $existing => 'create',
                $existing->name !== $categoryData['name'] => 'conflict',
                default => 'exists',
            };
        }

        $products = [];
        $hasConflicts = in_array('conflict', $categoryStates, true);

        foreach ($catalog['products'] as $productData) {
            $slugMatch = Product::query()->where('slug', $productData['slug'])->first();
            $skuMatch = Product::query()->where('sku', $productData['sku'])->first();
            $categoryConflict = $categoryStates[$productData['category_slug']] === 'conflict';

            $status = match (true) {
                $categoryConflict => 'conflict-category',
                ! $slugMatch && ! $skuMatch => 'create',
                $slugMatch && $skuMatch && $slugMatch->is($skuMatch) => 'exists',
                default => 'conflict-product',
            };

            $products[] = ['data' => $productData, 'status' => $status];
            $hasConflicts = $hasConflicts || str_starts_with($status, 'conflict');
        }

        return [
            'categories' => $categoryStates,
            'products' => $products,
            'has_conflicts' => $hasConflicts,
        ];
    }

    /** @param array{categories: array<string, string>, products: array<int, array<string, mixed>>, has_conflicts: bool} $plan */
    private function reportPlan(array $plan): void
    {
        $this->info($this->option('dry-run') ? 'Simulasi import katalog:' : 'Rencana import katalog:');

        foreach ($plan['categories'] as $slug => $status) {
            $this->line("Kategori {$slug}: {$status}");
        }

        foreach ($plan['products'] as $entry) {
            $product = $entry['data'];
            $this->line("SKU {$product['sku']} ({$product['slug']}): {$entry['status']}");
        }
    }

    /** @param array<string, mixed> $catalog
     *  @return array{created: int, existing: int, conflicts: int}
     */
    private function importCatalog(array $catalog): array
    {
        $categories = [];
        $result = ['created' => 0, 'existing' => 0, 'conflicts' => 0];

        foreach ($catalog['categories'] as $categoryData) {
            $category = Category::query()->firstOrCreate(
                ['slug' => $categoryData['slug']],
                ['name' => $categoryData['name'], 'description' => $categoryData['description'] ?? null],
            );

            if ($category->name !== $categoryData['name']) {
                $result['conflicts']++;
                $this->warn("Konflik kategori {$categoryData['slug']}; kategori dan produk yang menggunakannya dilewati.");
                continue;
            }

            $categories[$categoryData['slug']] = $category;
        }

        foreach ($catalog['products'] as $productData) {
            if (! isset($categories[$productData['category_slug']])) {
                $result['conflicts']++;
                $this->warn("SKU {$productData['sku']} dilewati karena kategori tujuan berkonflik.");
                continue;
            }

            $slugMatch = Product::query()->where('slug', $productData['slug'])->lockForUpdate()->first();
            $skuMatch = Product::query()->where('sku', $productData['sku'])->lockForUpdate()->first();

            if ($slugMatch && $skuMatch && $slugMatch->is($skuMatch)) {
                $result['existing']++;
                $this->line("Lewati SKU {$productData['sku']}: produk sudah ada; tidak ditimpa.");
                continue;
            }

            if ($slugMatch || $skuMatch) {
                $result['conflicts']++;
                $this->warn("Konflik SKU {$productData['sku']} / slug {$productData['slug']}; record ini dilewati.");
                continue;
            }

            $attributes = array_intersect_key($productData, array_flip(self::PRODUCT_FIELDS));
            $attributes['category_id'] = $categories[$productData['category_slug']]->id;

            Product::query()->create($attributes);
            $result['created']++;
            $this->info("Buat SKU {$productData['sku']}.");
        }

        return $result;
    }
}
