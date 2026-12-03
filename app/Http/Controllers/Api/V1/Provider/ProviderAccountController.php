<?php

namespace App\Http\Controllers\Api\V1\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\UpdateProviderPasswordRequest;
use App\Http\Requests\Provider\UpdateProviderProfileRequest;
use App\Http\Resources\Provider\ProviderAccountResource;
use App\Services\Provider\ProviderAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProviderAccountController extends Controller
{
    public function __construct(private ProviderAccount $account) {}

    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Provider profile retrieved.',
            'data' => new ProviderAccountResource($request->user()->load('providerProfile')),
        ]);
    }

    public function update(UpdateProviderProfileRequest $request): JsonResponse
    {
        $this->account->update($request->user(), $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Company profile and account details updated successfully.',
            'data' => new ProviderAccountResource($request->user()->fresh('providerProfile')),
        ]);
    }

    public function updatePassword(UpdateProviderPasswordRequest $request): JsonResponse
    {
        $this->account->updatePassword($request->user(), $request->validated('password'));

        return response()->json([
            'success' => true,
            'message' => 'Password updated successfully.',
        ]);
    }
}
