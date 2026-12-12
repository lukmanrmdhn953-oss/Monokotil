<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_admin_can_create_update_and_delete_categories(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.categories.store'), [
            'name' => 'Biji Kopi',
            'slug' => '',
            'description' => 'Kategori biji pilihan.',
        ])->assertRedirect(route('admin.categories.index'));

        $category = Category::where('name', 'Biji Kopi')->firstOrFail();
        $this->assertSame('biji-kopi', $category->slug);

        $this->put(route('admin.categories.update', $category), [
            'name' => 'Biji Pilihan',
            'slug' => 'biji-pilihan',
            'description' => 'Deskripsi baru.',
        ])->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'slug' => 'biji-pilihan']);

        $this->delete(route('admin.categories.destroy', $category))->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_category_in_use_cannot_be_deleted_and_duplicate_slugs_are_rejected(): void
    {
        $this->actingAs($this->admin());
        $category = Category::create(['name' => 'Biji', 'slug' => 'biji']);
        $product = $this->createProduct($category, ['slug' => 'gayo-1', 'sku' => 'GAYO-1']);

        $this->delete(route('admin.categories.destroy', $category))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'category_id' => $category->id]);

        $this->post(route('admin.categories.store'), ['name' => 'Biji Lagi', 'slug' => 'biji'])
            ->assertSessionHasErrors('slug');

        $this->post(route('admin.products.store'), $this->productInput($category, [
            'name' => 'Nama lain',
            'slug' => 'gayo-1',
            'sku' => 'SKU-LAIN',
        ]))->assertSessionHasErrors('slug');
    }

    public function test_admin_can_create_update_and_delete_product_with_uploaded_image(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());
        $category = Category::create(['name' => 'Kopi', 'slug' => 'kopi']);

        $this->post(route('admin.products.store'), $this->productInput($category) + [
            'slug' => 'kopi-uji',
            'image' => UploadedFile::fake()->image('kopi.jpg', 800, 600),
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::where('sku', 'TEST-KOPI-1')->firstOrFail();
        $this->assertSame('kopi-uji', $product->slug);
        $this->assertNotNull($product->image_path);
        Storage::disk('public')->assertExists($product->image_path);

        $oldImage = $product->image_path;
        $this->put(route('admin.products.update', $product), $this->productInput($category, [
            'name' => 'Kopi Uji Baru',
            'slug' => 'kopi-uji-baru',
            'sku' => 'TEST-KOPI-1',
            'stock' => 7,
            'is_active' => '1',
        ]) + ['image' => UploadedFile::fake()->image('kopi-baru.png', 800, 600)])
            ->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $this->assertSame('kopi-uji-baru', $product->slug);
        $this->assertSame(7, $product->stock);
        Storage::disk('public')->assertMissing($oldImage);
        Storage::disk('public')->assertExists($product->image_path);

        $image = $product->image_path;
        $this->delete(route('admin.products.destroy', $product))->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        Storage::disk('public')->assertMissing($image);
    }

    public function test_product_validation_rejects_duplicate_sku_and_invalid_image(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());
        $category = Category::create(['name' => 'Kopi', 'slug' => 'kopi']);
        $this->createProduct($category, ['slug' => 'kopi-lama', 'sku' => 'DUPLICATE']);

        $this->from(route('admin.products.create'))
            ->post(route('admin.products.store'), $this->productInput($category, ['sku' => 'DUPLICATE']))
            ->assertRedirect(route('admin.products.create'))
            ->assertSessionHasErrors('sku');

        $this->from(route('admin.products.create'))
            ->post(route('admin.products.store'), $this->productInput($category) + [
                'image' => UploadedFile::fake()->create('not-an-image.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect(route('admin.products.create'))
            ->assertSessionHasErrors('image');
    }

    public function test_catalog_search_filter_detail_and_visibility_rules(): void
    {
        $gayo = Category::create(['name' => 'Biji Kopi', 'slug' => 'biji-kopi']);
        $brew = Category::create(['name' => 'Seduh', 'slug' => 'seduh']);
        $visible = $this->createProduct($gayo, ['name' => 'Arabica Gayo', 'slug' => 'arabica-gayo', 'sku' => 'GAYO', 'stock' => 4]);
        $this->createProduct($brew, ['name' => 'House Blend', 'slug' => 'house-blend', 'sku' => 'BLEND']);
        $inactive = $this->createProduct($gayo, ['name' => 'Kopi Nonaktif', 'slug' => 'kopi-nonaktif', 'sku' => 'OFF', 'is_active' => false]);
        $outOfStock = $this->createProduct($gayo, ['name' => 'Kopi Kosong', 'slug' => 'kopi-kosong', 'sku' => 'EMPTY', 'stock' => 0]);

        $this->get(route('catalog.index', ['q' => 'Arabica', 'category' => 'biji-kopi']))
            ->assertOk()
            ->assertSee('Arabica Gayo')
            ->assertDontSee('House Blend')
            ->assertDontSee('Kopi Nonaktif');
        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('Arabica Gayo')
            ->assertDontSee('Kopi Nonaktif')
            ->assertDontSee('Kopi Kosong');
        $this->get(route('catalog.show', $visible->slug))->assertOk()->assertSee('GAYO');
        $this->get(route('catalog.show', $inactive->slug))->assertNotFound();
        $this->get(route('catalog.show', $outOfStock->slug))->assertNotFound();
    }

    public function test_product_image_and_fallback_render_on_catalog_detail_cart_and_checkout(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/arabica gayo.png', UploadedFile::fake()->image('arabica gayo.png')->getContent());
        $category = Category::create(['name' => 'Biji Kopi', 'slug' => 'biji-kopi']);
        $product = $this->createProduct($category, [
            'name' => 'Arabica Gayo 200g',
            'slug' => 'arabica-gayo-200g',
            'sku' => 'ARABICA-GAYO-200',
            'image_path' => 'products/arabica gayo.png',
        ]);
        $withoutImage = $this->createProduct($category, [
            'name' => 'House Blend Tanpa Foto',
            'slug' => 'house-blend-tanpa-foto',
            'sku' => 'HOUSE-BLEND-NO-IMAGE',
            'image_path' => null,
        ]);
        $imageUrl = str_replace(' ', '%20', Storage::disk('public')->url($product->image_path));

        $this->get(route('catalog.index'))
            ->assertOk()->assertSee($imageUrl, false)->assertSee('Monokotil · Biji kopi');
        $this->get(route('catalog.show', $product->slug))->assertOk()->assertSee($imageUrl, false);
        $this->get(route('catalog.show', $withoutImage->slug))->assertOk()->assertSee('Monokotil · Biji kopi');
        $this->withSession(['cart.items' => [$product->id => 1]])
            ->get(route('cart.index'))->assertOk()->assertSee($imageUrl, false);
        $this->withSession(['cart.items' => [$product->id => 1]])
            ->get(route('checkout.index'))->assertOk()->assertSee($imageUrl, false);
    }

    public function test_only_admin_can_access_category_and_product_management_pages(): void
    {
        $this->get(route('admin.products.index'))->assertRedirect(route('login'));
        $this->get(route('admin.categories.index'))->assertRedirect(route('login'));

        $customer = User::factory()->create();
        $this->actingAs($customer)->get(route('admin.products.index'))->assertForbidden();
        $this->get(route('admin.categories.index'))->assertForbidden();

        $this->actingAs($this->admin())
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('Foto produk');
        $this->get(route('admin.categories.create'))->assertOk()->assertSee('Nama kategori');
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->role = 'admin';
        $admin->save();

        return $admin;
    }

    private function productInput(Category $category, array $overrides = []): array
    {
        return array_merge([
            'category_id' => $category->id,
            'name' => 'Kopi Uji',
            'sku' => 'TEST-KOPI-1',
            'price' => '72000',
            'description' => 'Deskripsi kopi untuk pengujian.',
            'product_type' => 'Biji Arabica',
            'origin' => 'Gayo',
            'weight_grams' => '200',
            'roast_level' => 'Medium',
            'stock' => '10',
            'is_active' => '1',
        ], $overrides);
    }

    private function createProduct(Category $category, array $overrides = []): Product
    {
        return Product::create(array_merge([
            'category_id' => $category->id,
            'name' => 'Produk Uji',
            'slug' => 'produk-uji',
            'sku' => 'PRODUK-UJI',
            'price' => 50000,
            'description' => 'Data produk untuk pengujian.',
            'product_type' => 'Biji kopi',
            'stock' => 10,
            'is_active' => true,
        ], $overrides));
    }
}
