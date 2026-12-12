<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PaymentEvent;
use App\Models\Product;
use App\Services\Payments\MidtransSnapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class PaymentController extends Controller
{
    public function __construct(private readonly MidtransSnapService $midtrans) {}

    public function createForCustomer(Request $request, string $orderNumber): RedirectResponse
    {
        $order = $request->user()->orders()->with(['items', 'user'])->where('order_number', $orderNumber)->firstOrFail();

        return $this->startSnap($order, route('orders.show', $order));
    }

    public function createForGuest(string $token): RedirectResponse
    {
        $order = Order::query()->whereNull('user_id')
            ->where('guest_access_token_hash', hash('sha256', $token))
            ->with(['items', 'user'])
            ->firstOrFail();

        return $this->startSnap($order, route('orders.guest.show', $token));
    }

    public function notification(Request $request): JsonResponse
    {
        $payload = $request->json()->all();
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key', 'transaction_status'] as $key) {
            if (! isset($payload[$key]) || ! is_scalar($payload[$key])) {
                return response()->json(['message' => 'Notifikasi tidak valid.'], 422);
            }
        }

        $signatureSecret = (string) config('services.midtrans.signature_key');
        if ($signatureSecret === '') {
            return response()->json(['message' => 'Notifikasi tidak dapat diverifikasi.'], 503);
        }

        $signature = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$signatureSecret);
        if (! hash_equals($signature, (string) $payload['signature_key'])) {
            return response()->json(['message' => 'Notifikasi tidak valid.'], 401);
        }

        $order = Order::query()->where('order_number', (string) $payload['order_id'])->first();
        if (! $order || ! $this->amountMatches((string) $payload['gross_amount'], (string) $order->total)) {
            return response()->json(['message' => 'Notifikasi tidak cocok dengan pesanan.'], 422);
        }

        $status = strtolower((string) $payload['transaction_status']);
        if (! in_array($status, ['settlement', 'capture', 'pending', 'expire', 'cancel', 'deny', 'refund', 'partial_refund'], true)) {
            return response()->json(['message' => 'Status notifikasi tidak didukung.'], 422);
        }

        try {
            DB::transaction(function () use ($order, $payload, $status): void {
                $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
                $transactionId = isset($payload['transaction_id']) ? (string) $payload['transaction_id'] : null;
                $key = hash('sha256', implode('|', [
                    $payload['order_id'], $transactionId ?? '', $status,
                    (string) $payload['status_code'], (string) $payload['signature_key'],
                ]));

                $event = PaymentEvent::query()->firstOrCreate(['event_key' => $key], [
                    'order_id' => $lockedOrder->id,
                    'transaction_id' => $transactionId,
                    'transaction_status' => $status,
                    'payment_type' => isset($payload['payment_type']) ? (string) $payload['payment_type'] : null,
                    'status_code' => (string) $payload['status_code'],
                    'gross_amount' => $this->centsToDecimal($this->decimalCents((string) $payload['gross_amount'])),
                    'details' => array_intersect_key($payload, array_flip([
                        'transaction_time', 'settlement_time', 'status_message', 'fraud_status',
                        'masked_card', 'bank', 'va_numbers', 'payment_amounts',
                    ])),
                ]);

                if (! $event->wasRecentlyCreated) {
                    return;
                }

                $lockedOrder->midtrans_transaction_id = $transactionId ?? $lockedOrder->midtrans_transaction_id;
                $lockedOrder->midtrans_transaction_status = $status;
                $lockedOrder->payment_type = isset($payload['payment_type']) ? (string) $payload['payment_type'] : $lockedOrder->payment_type;

                if (in_array($status, ['settlement', 'capture'], true)
                    && (string) $payload['status_code'] === '200'
                    && (strtolower((string) ($payload['fraud_status'] ?? 'accept')) === 'accept')) {
                    $lockedOrder->payment_status = 'paid';
                    $this->processStock($lockedOrder);
                } elseif ($lockedOrder->payment_status !== 'paid' && $lockedOrder->payment_status !== 'refunded') {
                    $lockedOrder->payment_status = match ($status) {
                        'pending' => 'pending',
                        'expire' => 'expired',
                        'cancel', 'deny' => 'failed',
                        'refund', 'partial_refund' => 'refunded',
                        'capture' => strtolower((string) ($payload['fraud_status'] ?? '')) === 'challenge' ? 'pending' : 'failed',
                        default => $lockedOrder->payment_status,
                    };
                } elseif (in_array($status, ['refund', 'partial_refund'], true)) {
                    $lockedOrder->payment_status = 'refunded';
                }

                $lockedOrder->save();
                $event->forceFill(['processed_at' => now()])->save();
            });
        } catch (Throwable) {
            return response()->json(['message' => 'Notifikasi belum dapat diproses.'], 500);
        }

        return response()->json(['message' => 'OK']);
    }

    private function startSnap(Order $order, string $returnRoute): RedirectResponse
    {
        if ($order->payment_status === 'paid') {
            return redirect($returnRoute)->with('status', 'Pembayaran pesanan ini sudah diterima.');
        }

        if (! in_array($order->payment_status, ['pending'], true)) {
            return redirect($returnRoute)->with('payment_error', 'Pesanan ini tidak tersedia untuk pembayaran. Hubungi admin jika perlu bantuan.');
        }

        try {
            $token = $this->midtrans->createToken($order);
            $order->forceFill(['midtrans_snap_token' => $token])->save();

            return redirect($returnRoute)->with('snap_token', $token)->with('snap_order_number', $order->order_number);
        } catch (RuntimeException) {
            return redirect($returnRoute)->with('payment_error', 'Pembayaran belum dapat dimulai. Coba lagi atau hubungi admin.');
        }
    }

    private function amountMatches(string $received, string $expected): bool
    {
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/', $received)) {
            return false;
        }

        return $this->decimalCents($received) === $this->decimalCents($expected);
    }

    private function decimalCents(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    private function centsToDecimal(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    private function processStock(Order $order): void
    {
        if ($order->stock_processed_at || $order->stock_processing_status === 'manual_review') {
            return;
        }

        $items = $order->items()->orderBy('product_id')->get();
        $productIds = $items->pluck('product_id')->filter()->unique()->values();
        $products = Product::query()->whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        foreach ($items as $item) {
            $product = $item->product_id ? $products->get($item->product_id) : null;
            if (! $product || $product->stock < $item->quantity) {
                $order->status = 'manual_review';
                $order->stock_processing_status = 'manual_review';
                $order->stock_processing_error = 'Pembayaran diterima tetapi stok tidak mencukupi untuk seluruh item. Periksa dan tindak lanjuti secara manual.';

                return;
            }
        }

        foreach ($items as $item) {
            $products->get($item->product_id)->decrement('stock', $item->quantity);
        }

        $order->status = 'processing';
        $order->stock_processing_status = 'processed';
        $order->stock_processed_at = now();
        $order->stock_processing_error = null;
    }
}
