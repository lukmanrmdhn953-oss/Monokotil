<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('midtrans_snap_token')->nullable();
            $table->string('midtrans_transaction_id')->nullable()->index();
            $table->string('midtrans_transaction_status', 40)->nullable();
            $table->string('payment_type', 60)->nullable();
            $table->string('shipping_courier_code', 60)->nullable();
            $table->string('shipping_courier_name', 120)->nullable();
            $table->string('shipping_service_code', 80)->nullable();
            $table->string('shipping_duration', 80)->nullable();
            $table->string('shipping_quote_id', 80)->nullable();
            $table->timestamp('stock_processed_at')->nullable();
            $table->string('stock_processing_status', 40)->default('pending');
            $table->text('stock_processing_error')->nullable();
        });

        Schema::create('payment_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('event_key', 64)->unique();
            $table->string('transaction_id')->nullable();
            $table->string('transaction_status', 40);
            $table->string('payment_type', 60)->nullable();
            $table->string('status_code', 12)->nullable();
            $table->decimal('gross_amount', 18, 2)->nullable();
            $table->json('details')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_events');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'midtrans_snap_token', 'midtrans_transaction_id',
                'midtrans_transaction_status', 'payment_type',
                'shipping_courier_code', 'shipping_courier_name',
                'shipping_service_code', 'shipping_duration', 'shipping_quote_id',
                'stock_processed_at', 'stock_processing_status', 'stock_processing_error',
            ]);
        });
    }
};
