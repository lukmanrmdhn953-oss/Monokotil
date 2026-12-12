<?php

namespace App\Services\Shipping;

use App\Models\Product;
use App\Models\ShippingSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class BiteshipShippingQuoteService implements ShippingQuoteProvider
{
    public function quote(array $items, string $destinationPostalCode, ShippingSetting $origin): array
    {
        $apiKey = (string) config('services.biteship.api_key');
        $baseUrl = rtrim((string) config('services.biteship.base_url'), '/');
        if ($apiKey === '' || $baseUrl === '') {
            throw new RuntimeException('Layanan tarif pengiriman belum dikonfigurasi.');
        }

        if (! $origin->origin_address || ! $origin->origin_postal_code) {
            throw new RuntimeException('Alamat dan kode pos gudang Medan perlu dilengkapi admin sebelum tarif dapat dihitung.');
        }

        try {
            $client = Http::baseUrl($baseUrl)
                ->withHeaders(['Authorization' => $apiKey, 'Accept' => 'application/json'])
                ->timeout((int) config('services.biteship.timeout', 10))
                ->connectTimeout(5);

            $courierResponse = $client->get('/v1/couriers');
            if (! $courierResponse->successful()) {
                throw new RuntimeException('Biteship tidak dapat menyediakan daftar kurir saat ini.');
            }

            $couriers = collect($courierResponse->json('couriers', []))
                ->pluck('courier_code')
                ->filter(fn ($code) => is_string($code) && $code !== '')
                ->unique()
                ->values()
                ->all();

            if ($couriers === []) {
                throw new RuntimeException('Belum ada kurir Biteship yang aktif pada akun ini.');
            }

            $rateResponse = $client->post('/v1/rates/couriers', [
                'origin_postal_code' => (int) $origin->origin_postal_code,
                'destination_postal_code' => (int) $destinationPostalCode,
                'couriers' => implode(',', $couriers),
                'items' => array_map(fn (array $item) => $this->toBiteshipItem(
                    $item['product'],
                    $item['quantity'],
                ), $items),
            ]);
        } catch (ConnectionException) {
            throw new RuntimeException('Biteship tidak merespons. Periksa koneksi lalu coba hitung ulang ongkir.');
        }

        if (! $rateResponse->successful()) {
            $code = $rateResponse->json('code');
            $message = match ((string) $code) {
                '40001001' => 'Kode pos asal atau tujuan tidak valid atau tidak didukung Biteship.',
                '40001010' => 'Tidak ada layanan kurir untuk lokasi tujuan ini.',
                '40001070' => 'Kurir yang diminta belum diaktifkan pada akun Biteship.',
                '42200000', '40200000' => 'Kuota Rates API Biteship tidak tersedia pada paket akun ini.',
                default => 'Biteship belum dapat menghitung ongkir. Coba lagi nanti.',
            };

            throw new RuntimeException($message);
        }

        $pricing = $rateResponse->json('pricing', []);
        if (! is_array($pricing)) {
            throw new RuntimeException('Respons tarif Biteship tidak valid.');
        }

        $options = [];
        foreach ($pricing as $rate) {
            if (! is_array($rate) || ! is_numeric($rate['price'] ?? null) || (int) $rate['price'] < 0) {
                continue;
            }
            $courierCode = (string) ($rate['courier_code'] ?? $rate['company'] ?? '');
            $serviceCode = (string) ($rate['courier_service_code'] ?? '');
            $courierName = (string) ($rate['courier_name'] ?? $courierCode);
            $serviceName = (string) ($rate['courier_service_name'] ?? $serviceCode);
            if ($courierCode === '' || $serviceCode === '') {
                continue;
            }

            $id = 'bs_'.substr(hash('sha256', $courierCode.'|'.$serviceCode), 0, 32);
            $options[$id] = [
                'courier_code' => $courierCode,
                'courier_name' => $courierName,
                'service_code' => $serviceCode,
                'service_name' => $serviceName,
                'description' => (string) ($rate['description'] ?? ''),
                'duration' => isset($rate['shipment_duration_range'])
                    ? trim((string) $rate['shipment_duration_range'].' '.(string) ($rate['shipment_duration_unit'] ?? ''))
                    : (isset($rate['duration']) ? (string) $rate['duration'] : null),
                'cost_cents' => (int) $rate['price'] * 100,
            ];
        }

        if ($options === []) {
            throw new RuntimeException('Tidak ada pilihan layanan pengiriman untuk alamat ini.');
        }

        return $options;
    }

    private function toBiteshipItem(Product $product, int $quantity): array
    {
        return [
            'name' => $product->name,
            'value' => (int) round((float) $product->price),
            'weight' => max(1, (int) $product->weight_grams),
            'quantity' => $quantity,
        ];
    }
}
