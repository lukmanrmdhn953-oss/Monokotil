<?php

use App\Http\Controllers\AddressController;
use App\Http\Controllers\AdminOrderController;
use App\Http\Controllers\AdminShippingSettingsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'customer.home')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::view('/dashboard', 'customer.dashboard')->middleware('auth')->name('customer.dashboard');
Route::get('/katalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/produk/{product:slug}', [CatalogController::class, 'show'])->name('catalog.show');
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/{product}', [CartController::class, 'store'])->name('cart.store');
Route::patch('/cart/{product}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/{product}', [CartController::class, 'destroy'])->name('cart.destroy');
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout/shipping-rates', [CheckoutController::class, 'shippingRates'])->name('checkout.shipping-rates');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::post('/webhooks/midtrans', [PaymentController::class, 'notification'])->name('webhooks.midtrans');
Route::get('/pesanan/tamu/{token}', [CustomerOrderController::class, 'showGuest'])
    ->where('token', '[a-f0-9]{64}')
    ->name('orders.guest.show');
Route::post('/pesanan/tamu/{token}/bayar', [PaymentController::class, 'createForGuest'])
    ->where('token', '[a-f0-9]{64}')
    ->name('orders.guest.pay');

Route::middleware('auth')->group(function () {
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/{product}', [WishlistController::class, 'store'])->name('wishlist.store');
    Route::delete('/wishlist/items/{wishlistItem}', [WishlistController::class, 'destroy'])->name('wishlist.destroy');

    Route::get('/akun/alamat', [AddressController::class, 'index'])->name('addresses.index');
    Route::get('/akun/alamat/create', [AddressController::class, 'create'])->name('addresses.create');
    Route::post('/akun/alamat', [AddressController::class, 'store'])->name('addresses.store');
    Route::get('/akun/alamat/{address}/edit', [AddressController::class, 'edit'])->name('addresses.edit');
    Route::put('/akun/alamat/{address}', [AddressController::class, 'update'])->name('addresses.update');
    Route::post('/akun/alamat/{address}/utama', [AddressController::class, 'makePrimary'])->name('addresses.primary');
    Route::delete('/akun/alamat/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy');
    Route::get('/pesanan', [CustomerOrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{orderNumber}', [CustomerOrderController::class, 'show'])->name('orders.show');
    Route::post('/pesanan/{orderNumber}/bayar', [PaymentController::class, 'createForCustomer'])->name('orders.pay');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::view('/', 'admin.dashboard')->name('dashboard');
    Route::get('/pesanan', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{orderNumber}', [AdminOrderController::class, 'show'])->name('orders.show');
    Route::get('/pengiriman', [AdminShippingSettingsController::class, 'edit'])->name('shipping-settings.edit');
    Route::put('/pengiriman', [AdminShippingSettingsController::class, 'update'])->name('shipping-settings.update');
    Route::resource('produk', ProductController::class)->except('show')->parameters(['produk' => 'product'])->names('products');
    Route::resource('kategori', CategoryController::class)->except('show')->parameters(['kategori' => 'category'])->names('categories');
});
