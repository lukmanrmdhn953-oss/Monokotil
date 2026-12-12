<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShoppingFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guest_cart_can_add_update_and_remove_items_using_current_database_price(): void
    {
        $product = $this->product(['price' => '12500.00', 'stock' => 5]);

        $this->post(route('cart.store', $product), ['quantity' => 2, 'price' => 1, 'total' => 1])
            ->assertRedirect(route('cart.index'));
        $this->assertSame(2, session('cart.items')[$product->id]);
        $this->assertDatabaseCount('carts', 0);
        $this->get(route('cart.index'))->assertOk()->assertSee('Rp25.000')->assertSee($product->name);

        $product->update(['price' => '15000.00']);
        $this->get(route('cart.index'))->assertSee('Rp30.000');

        $this->patch(route('cart.update', $product), ['quantity' => 3, 'price' => 1])
            ->assertRedirect(route('cart.index'));
        $this->get(route('cart.index'))->assertSee('Rp45.000');
        $this->assertSame(5, $product->fresh()->stock);

        $this->delete(route('cart.destroy', $product))->assertRedirect(route('cart.index'));
        $this->get(route('cart.index'))->assertSee('Keranjangmu masih kosong.');
    }

    public function test_logged_in_cart_is_isolated_and_rejects_quantities_above_stock(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $product = $this->product(['price' => '15000.00', 'stock' => 3]);

        $this->actingAs($owner)->post(route('cart.store', $product), ['quantity' => 2, 'price' => 1])
            ->assertRedirect(route('cart.index'));
        $cart = Cart::where('user_id', $owner->id)->firstOrFail();
        $this->assertDatabaseHas('cart_items', ['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => 2]);
        $this->assertSame(3, $product->fresh()->stock);

        $this->actingAs($otherUser)->get(route('cart.index'))->assertOk()->assertDontSee($product->name);
        $this->delete(route('cart.destroy', $product))->assertNotFound();
        $this->patch(route('cart.update', $product), ['quantity' => 1])->assertNotFound();

        $this->actingAs($owner)->post(route('cart.store', $product), ['quantity' => 1])->assertRedirect(route('cart.index'));
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseHas('cart_items', ['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => 3]);

        $this->patch(route('cart.update', $product), ['quantity' => 4])
            ->assertSessionHasErrors('quantity');
        $this->assertDatabaseHas('cart_items', ['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => 3]);
        $this->assertSame(3, $product->fresh()->stock);

        $this->post(route('cart.store', $product), ['quantity' => 2])->assertSessionHasErrors('quantity');
        $this->patch(route('cart.update', $product), ['quantity' => 3])->assertRedirect(route('cart.index'));
        $this->get(route('cart.index'))->assertSee('Rp45.000');
        $this->delete(route('cart.destroy', $product))->assertRedirect(route('cart.index'));
        $this->assertDatabaseMissing('cart_items', ['cart_id' => $cart->id, 'product_id' => $product->id]);
    }

    public function test_inactive_product_cannot_be_added_to_cart_or_wishlist(): void
    {
        $customer = User::factory()->create();
        $product = $this->product(['is_active' => false]);

        $this->post(route('cart.store', $product), ['quantity' => 1])->assertNotFound();
        $this->actingAs($customer)->post(route('wishlist.store', $product))->assertNotFound();
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertDatabaseCount('wishlist_items', 0);
    }

    public function test_wishlist_requires_login_is_unique_and_only_accessible_to_its_owner(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $product = $this->product();

        $this->get(route('wishlist.index'))->assertRedirect(route('login'));
        $this->post(route('wishlist.store', $product))->assertRedirect(route('login'));

        $this->actingAs($owner)->post(route('wishlist.store', $product))->assertRedirect();
        $this->post(route('wishlist.store', $product))->assertRedirect();
        $wishlist = Wishlist::where('user_id', $owner->id)->firstOrFail();
        $this->assertDatabaseCount('wishlist_items', 1);

        $this->actingAs($otherUser)->get(route('wishlist.index'))->assertOk()->assertDontSee($product->name);
        $itemId = $wishlist->items()->firstOrFail()->id;
        $this->delete(route('wishlist.destroy', $itemId))->assertNotFound();

        $this->actingAs($owner)->get(route('wishlist.index'))->assertOk()->assertSee($product->name);
        $this->delete(route('wishlist.destroy', $itemId))->assertRedirect(route('wishlist.index'));
        $this->assertDatabaseMissing('wishlist_items', ['id' => $itemId]);
    }

    public function test_customer_can_manage_addresses_and_primary_address_is_unique(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get(route('addresses.index'))->assertOk();
        $this->get(route('addresses.create'))->assertOk()->assertSee('Nama penerima');
        $this->post(route('addresses.store'), $this->addressInput())->assertRedirect(route('addresses.index'));
        $first = Address::where('user_id', $user->id)->firstOrFail();
        $this->assertTrue($first->is_primary, 'The first saved address becomes the primary address.');
        $this->get(route('addresses.edit', $first))->assertOk()->assertSee('Alamat lengkap');

        $this->post(route('addresses.store'), $this->addressInput([
            'recipient_name' => 'Penerima Kedua',
            'is_primary' => '0',
        ]))->assertRedirect(route('addresses.index'));
        $second = Address::where('user_id', $user->id)->where('recipient_name', 'Penerima Kedua')->firstOrFail();
        $this->assertFalse($second->is_primary);

        $this->post(route('addresses.primary', $second))->assertRedirect(route('addresses.index'));
        $this->assertTrue($second->fresh()->is_primary);
        $this->assertFalse($first->fresh()->is_primary);
        $this->assertSame(1, Address::where('user_id', $user->id)->where('is_primary', true)->count());

        $this->put(route('addresses.update', $second), $this->addressInput([
            'recipient_name' => 'Penerima Diperbarui',
            'phone' => '+62 811 2222 3333',
            'is_primary' => '1',
        ]))->assertRedirect(route('addresses.index'));
        $this->assertDatabaseHas('addresses', ['id' => $second->id, 'recipient_name' => 'Penerima Diperbarui']);

        $this->delete(route('addresses.destroy', $second))->assertRedirect(route('addresses.index'));
        $this->assertDatabaseMissing('addresses', ['id' => $second->id]);
        $this->assertTrue($first->fresh()->is_primary, 'Deleting the primary address promotes the next saved address.');
    }

    public function test_addresses_are_private_and_validated(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $address = $this->actingAs($owner)->post(route('addresses.store'), $this->addressInput([
            'user_id' => $otherUser->id,
        ]))->assertRedirect(route('addresses.index'));
        $savedAddress = Address::where('user_id', $owner->id)->firstOrFail();
        $this->assertNotSame($otherUser->id, $savedAddress->user_id);

        $this->actingAs($otherUser)->get(route('addresses.edit', $savedAddress))->assertNotFound();
        $this->put(route('addresses.update', $savedAddress), $this->addressInput())->assertNotFound();
        $this->post(route('addresses.primary', $savedAddress))->assertNotFound();
        $this->delete(route('addresses.destroy', $savedAddress))->assertNotFound();

        $this->actingAs($owner)->from(route('addresses.create'))
            ->post(route('addresses.store'), $this->addressInput(['phone' => 'abc']))
            ->assertRedirect(route('addresses.create'))
            ->assertSessionHasErrors('phone');
        $this->assertDatabaseCount('addresses', 1);
    }

    private function product(array $overrides = []): Product
    {
        $category = Category::create(['name' => 'Kopi Pilihan', 'slug' => 'kopi-pilihan']);

        return Product::create(array_merge([
            'category_id' => $category->id,
            'name' => 'Arabica Uji',
            'slug' => 'arabica-uji',
            'sku' => 'ARABICA-UJI',
            'price' => 85000,
            'description' => 'Produk untuk pengujian.',
            'product_type' => 'Biji Arabica',
            'stock' => 10,
            'is_active' => true,
        ], $overrides));
    }

    private function addressInput(array $overrides = []): array
    {
        return array_merge([
            'recipient_name' => 'Penerima Utama',
            'phone' => '+62 812 3456 7890',
            'province' => 'Sumatera Utara',
            'city' => 'Medan',
            'district' => 'Medan Baru',
            'postal_code' => '20154',
            'full_address' => 'Jl. Contoh Nomor 1, Medan',
            'note' => 'Rumah warna putih',
            'is_primary' => '0',
        ], $overrides);
    }
}
