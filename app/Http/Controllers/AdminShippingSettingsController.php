<?php

namespace App\Http\Controllers;

use App\Models\ShippingSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminShippingSettingsController extends Controller
{
    public function edit(): View
    {
        return view('admin.shipping-settings.edit', ['settings' => ShippingSetting::current()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'origin_name' => ['required', 'string', 'max:255'],
            'origin_phone' => ['required', 'string', 'max:30', 'regex:/^\\+?[0-9\\s().-]{8,30}$/'],
            'origin_address' => ['required', 'string', 'max:3000'],
            'origin_district' => ['required', 'string', 'max:255'],
            'origin_postal_code' => ['required', 'string', 'regex:/^[0-9]{5}$/'],
        ]);

        $settings = ShippingSetting::current();
        $settings->fill($validated);
        $settings->origin_city = 'Medan';
        $settings->origin_province = 'Sumatera Utara';
        $settings->save();

        return back()->with('status', 'Alamat asal pengiriman berhasil disimpan.');
    }
}
