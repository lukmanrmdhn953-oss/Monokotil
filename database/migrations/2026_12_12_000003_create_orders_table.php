<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 40)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('guest_access_token_hash', 64)->nullable()->unique();
            $table->string('recipient_name');
            $table->string('phone', 30);
            $table->text('full_address');
            $table->string('district');
            $table->string('city');
            $table->string('province');
            $table->string('postal_code', 12);
            $table->text('address_note')->nullable();
            $table->string('shipping_origin', 255);
            $table->string('shipping_service', 100);
            $table->decimal('subtotal', 18, 2);
            $table->decimal('shipping_cost', 18, 2);
            $table->decimal('total', 18, 2);
            $table->string('status', 30)->default('pending')->index();
            $table->string('payment_status', 30)->default('pending')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
