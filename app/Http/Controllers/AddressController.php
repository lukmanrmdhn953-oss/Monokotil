<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function index(Request $request): View
    {
        return view('customer.addresses.index', [
            'addresses' => $request->user()->addresses()->orderByDesc('is_primary')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('customer.addresses.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $userId = $request->user()->id;

        DB::transaction(function () use ($request, $data, $userId): void {
            $user = User::query()->whereKey($userId)->lockForUpdate()->firstOrFail();
            $hasPrimary = $user->addresses()->where('is_primary', true)->exists();
            $isPrimary = $request->boolean('is_primary') || $hasPrimary === false;

            if ($isPrimary) {
                $user->addresses()->update(['is_primary' => false]);
            }

            $user->addresses()->create([...$data, 'is_primary' => $isPrimary]);
        });

        return redirect()->route('addresses.index')->with('status', 'Alamat berhasil ditambahkan.');
    }

    public function edit(Request $request, int $address): View
    {
        return view('customer.addresses.edit', ['address' => $this->ownedAddress($request, $address)]);
    }

    public function update(Request $request, int $address): RedirectResponse
    {
        $data = $this->validatedData($request);
        $userId = $request->user()->id;

        DB::transaction(function () use ($request, $data, $userId, $address): void {
            $user = User::query()->whereKey($userId)->lockForUpdate()->firstOrFail();
            $ownedAddress = $user->addresses()->whereKey($address)->firstOrFail();
            $isPrimary = $request->boolean('is_primary') || $ownedAddress->is_primary;

            if ($isPrimary) {
                $user->addresses()->whereKeyNot($ownedAddress->id)->update(['is_primary' => false]);
            }

            $ownedAddress->update([...$data, 'is_primary' => $isPrimary]);
        });

        return redirect()->route('addresses.index')->with('status', 'Alamat berhasil diperbarui.');
    }

    public function makePrimary(Request $request, int $address): RedirectResponse
    {
        $userId = $request->user()->id;

        DB::transaction(function () use ($userId, $address): void {
            $user = User::query()->whereKey($userId)->lockForUpdate()->firstOrFail();
            $ownedAddress = $user->addresses()->whereKey($address)->firstOrFail();
            $user->addresses()->update(['is_primary' => false]);
            $ownedAddress->update(['is_primary' => true]);
        });

        return redirect()->route('addresses.index')->with('status', 'Alamat utama diperbarui.');
    }

    public function destroy(Request $request, int $address): RedirectResponse
    {
        $userId = $request->user()->id;

        DB::transaction(function () use ($userId, $address): void {
            $user = User::query()->whereKey($userId)->lockForUpdate()->firstOrFail();
            $ownedAddress = $user->addresses()->whereKey($address)->firstOrFail();
            $wasPrimary = $ownedAddress->is_primary;
            $ownedAddress->delete();

            if ($wasPrimary) {
                $nextAddress = $user->addresses()->orderBy('id')->first();
                $nextAddress?->update(['is_primary' => true]);
            }
        });

        return redirect()->route('addresses.index')->with('status', 'Alamat berhasil dihapus.');
    }

    private function ownedAddress(Request $request, int $address): Address
    {
        return $request->user()->addresses()->whereKey($address)->firstOrFail();
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9\s().-]{8,30}$/'],
            'province' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'district' => ['required', 'string', 'max:255'],
            'postal_code' => ['required', 'string', 'max:12', 'regex:/^[0-9A-Za-z -]{3,12}$/'],
            'full_address' => ['required', 'string', 'max:3000'],
            'note' => ['nullable', 'string', 'max:1000'],
            'is_primary' => ['sometimes', 'boolean'],
        ]);
    }
}
