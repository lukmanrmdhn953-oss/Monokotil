<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerOrderController extends Controller
{
    public function index(Request $request): View
    {
        return view('customer.orders.index', [
            'orders' => $request->user()->orders()->latest()->paginate(10),
        ]);
    }

    public function show(Request $request, string $orderNumber): View
    {
        $order = $request->user()->orders()
            ->with('items')
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        return view('customer.orders.show', ['order' => $order, 'guestAccess' => false]);
    }

    public function showGuest(string $token): View
    {
        $order = Order::query()
            ->whereNull('user_id')
            ->where('guest_access_token_hash', hash('sha256', $token))
            ->with('items')
            ->firstOrFail();

        return view('customer.orders.show', ['order' => $order, 'guestAccess' => true]);
    }
}
