<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\CustomerAddressResource;
use App\Models\CustomerAddress;
use App\Services\CustomerAddressBook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerAddressController extends Controller
{
    public function __construct(private CustomerAddressBook $addressBook) {}

    /**
     * Display a listing of customer's saved addresses.
     */
    public function index(Request $request): JsonResponse
    {
        $addresses = CustomerAddress::where('user_id', $request->user()->id)
            ->orderBy('is_default', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Customer addresses retrieved successfully.',
            'data' => CustomerAddressResource::collection($addresses),
        ]);
    }

    /**
     * Store a newly created customer address.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'label' => ['nullable', 'string', 'max:100'],
            'house_no' => ['nullable', 'string', 'max:255'],
            'street_address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:255'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'pincode' => ['nullable', 'string', 'max:50'],
            'address_line' => ['nullable', 'string'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        $address = $this->addressBook->add($request->user(), $validated);

        return response()->json([
            'success' => true,
            'message' => 'Address added successfully.',
            'data' => new CustomerAddressResource($address),
        ], 201);
    }

    /**
     * Update the specified customer address.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $address = CustomerAddress::where('user_id', $request->user()->id)->findOrFail($id);

        $validated = $request->validate([
            'label' => ['nullable', 'string', 'max:100'],
            'house_no' => ['nullable', 'string', 'max:255'],
            'street_address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:255'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'pincode' => ['nullable', 'string', 'max:50'],
            'address_line' => ['nullable', 'string'],
            'latitude' => ['sometimes', 'required', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'required', 'numeric', 'between:-180,180'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        if (isset($validated['is_default']) && $validated['is_default']) {
            CustomerAddress::where('user_id', $request->user()->id)
                ->where('id', '!=', $address->id)
                ->update(['is_default' => false]);
        }

        $address->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Address updated successfully.',
            'data' => new CustomerAddressResource($address),
        ]);
    }

    /**
     * Remove the specified customer address.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->addressBook->remove(CustomerAddress::where('user_id', $request->user()->id)->findOrFail($id));

        return response()->json([
            'success' => true,
            'message' => 'Address deleted successfully.',
        ]);
    }

    /**
     * Set a specific address as default.
     */
    public function setDefault(Request $request, int $id): JsonResponse
    {
        $address = $this->addressBook->makeDefault(CustomerAddress::where('user_id', $request->user()->id)->findOrFail($id));

        return response()->json([
            'success' => true,
            'message' => 'Default address set successfully.',
            'data' => new CustomerAddressResource($address->fresh()),
        ]);
    }
}
