<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_settings', function (Blueprint $table) {
            $table->id();
            $table->string('origin_name')->default('Monokotil');
            $table->string('origin_phone', 30)->nullable();
            $table->text('origin_address')->nullable();
            $table->string('origin_district')->nullable();
            $table->string('origin_city')->default('Medan');
            $table->string('origin_province')->default('Sumatera Utara');
            $table->string('origin_postal_code', 12)->nullable();
            $table->timestamps();
        });

        DB::table('shipping_settings')->insert([
            'id' => 1,
            'origin_name' => 'Monokotil',
            'origin_city' => 'Medan',
            'origin_province' => 'Sumatera Utara',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_settings');
    }
};
