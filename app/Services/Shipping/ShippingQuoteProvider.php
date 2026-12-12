<?php

namespace App\Services\Shipping;

use App\Models\Product;
use App\Models\ShippingSetting;

interface ShippingQuoteProvider
{
    /** @param array<int, array{product: Product, quantity: int}> $items
     * @return array<string, array{courier_code: string, courier_name: string, service_code: string, service_name: string, description: string, duration: ?string, cost_cents: int}>
     */
    public function quote(array $items, string $destinationPostalCode, ShippingSetting $origin): array;
}
