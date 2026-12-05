<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\CustomerAddress;
use App\Services\CustomerAddressBook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerAddressController extends Controller
{
    public function __construct(private CustomerAddressBook $addressBook) {}

    public function index(Request $request): View
    {
        return view('customer.account.addresses', [
            'addresses' => $request->user()->customerAddresses()
                ->orderByDesc('is_default')->latest()->get()
                ->map(fn (CustomerAddress $address): array => CustomerAddressBook::card($address))
                ->all(),
        ]);
    }

    /**
     * Save an address picked through the address search. The booking form adds addresses in a dialog
     * and gets the new address back as JSON, so the details already typed there are kept.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'in:Home,Work,Other'],
            'address_line' => ['required', 'string', 'max:500'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'house_no' => ['nullable', 'string', 'max:255'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'is_default' => ['nullable', 'boolean'],
        ], [
            'address_line.required' => 'Search for your address and pick it from the list.',
            'latitude.required' => 'Search for your address and pick it from the list.',
        ]);

        $address = $this->addressBook->add($request->user(), $validated);

        if ($request->wantsJson()) {
            return response()->json(['address' => CustomerAddressBook::card($address)], 201);
        }

        return to_route('customer.addresses.index')->with('status', 'Address saved.');
    }

    public function makeDefault(Request $request, int $address): RedirectResponse
    {
        $this->addressBook->makeDefault($this->ownAddress($request, $address));

        return back()->with('status', 'Default address updated.');
    }

    public function destroy(Request $request, int $address): RedirectResponse
    {
        $this->addressBook->remove($this->ownAddress($request, $address));

        return back()->with('status', 'Address deleted.');
    }

    private function ownAddress(Request $request, int $id): CustomerAddress
    {
        return $request->user()->customerAddresses()->findOrFail($id);
    }
}
