<?php

namespace App\Services\Payments;

use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransSnapService
{
    public function createToken(Order $order): string
    {
        if ((bool) config('services.midtrans.is_production')) {
            throw new RuntimeException('Pembayaran hanya tersedia pada lingkungan Sandbox.');
        }

        if ($order->midtrans_snap_token) {
            return $order->midtrans_snap_token;
        }

        $serverKey = (string) config('services.midtrans.server_key');
        if ($serverKey === '') {
            throw new RuntimeException('Pembayaran belum dapat dimulai. Konfigurasi Sandbox belum lengkap.');
        }

        $amountValue = (string) $order->getRawOriginal('total');
        if (! preg_match('/^\d+\.00$/', $amountValue) || (int) strstr($amountValue, '.', true) < 1) {
            throw new RuntimeException('Nominal pesanan tidak memenuhi format pembayaran. Hubungi admin.');
        }
        $amount = (int) strstr($amountValue, '.', true);

        $customer = [
            'first_name' => mb_substr($order->recipient_name, 0, 50),
            'phone' => $order->phone,
            'shipping_address' => [
                'first_name' => mb_substr($order->recipient_name, 0, 50),
                'phone' => $order->phone,
                'address' => mb_substr($order->full_address, 0, 200),
                'city' => mb_substr($order->city, 0, 50),
                'postal_code' => $order->postal_code,
                'country_code' => 'IDN',
            ],
        ];
        if ($order->user?->email) {
            $customer['email'] = $order->user->email;
        }

        try {
            $response = Http::acceptJson()
                ->withBasicAuth($serverKey, '')
                ->timeout(15)
                ->connectTimeout(5)
                ->post((string) config('services.midtrans.snap_url'), [
                    'transaction_details' => [
                        'order_id' => $order->order_number,
                        'gross_amount' => $amount,
                    ],
                    'enabled_payments' => ['bank_transfer', 'gopay', 'shopeepay'],
                    'customer_details' => $customer,
                ]);
        } catch (ConnectionException) {
            throw new RuntimeException('Layanan pembayaran tidak merespons. Coba lagi beberapa saat.');
        }

        if (! $response->successful() || ! is_string($response->json('token'))) {
            throw new RuntimeException('Pembayaran belum dapat dibuat. Coba lagi beberapa saat atau hubungi admin.');
        }

        return $response->json('token');
    }
}
