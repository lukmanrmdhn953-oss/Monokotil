<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingSetting extends Model
{
    protected $fillable = [
        'origin_name', 'origin_phone', 'origin_address', 'origin_district',
        'origin_city', 'origin_province', 'origin_postal_code',
    ];

    public static function current(): self
    {
        return static::query()->firstOrCreate(['id' => 1], [
            'origin_name' => 'Monokotil',
            'origin_city' => 'Medan',
            'origin_province' => 'Sumatera Utara',
        ]);
    }
}
