<?php

namespace App\Http\Controllers\Api\V1\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\StoreTechnicianRequest;
use App\Http\Resources\Provider\TechnicianResource;
use App\Services\Provider\ProviderTechnicians;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProviderTechnicianController extends Controller
{
    public function __construct(private ProviderTechnicians $technicians) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate(['search' => ['nullable', 'string', 'max:255']]);

        $technicians = $this->technicians->paginate($request->user(), $request->get('search'));

        return response()->json([
            'success' => true,
            'message' => 'Technicians retrieved.',
            'data' => TechnicianResource::collection($technicians),
            'meta' => [
                'current_page' => $technicians->currentPage(),
                'last_page' => $technicians->lastPage(),
                'total' => $technicians->total(),
            ],
        ]);
    }

    public function store(StoreTechnicianRequest $request): JsonResponse
    {
        $technician = $this->technicians->create($request->user(), $request->validated());

        return response()->json([
            'success' => true,
            'message' => "Technician {$technician->user->name} added successfully to your fleet.",
            'data' => new TechnicianResource($technician),
        ], 201);
    }

    public function toggleStatus(Request $request, int $id): JsonResponse
    {
        $technician = $this->technicians->toggleStatus($request->user(), $id);

        return response()->json([
            'success' => true,
            'message' => "Technician {$technician->user->name} has been ".($technician->is_active ? 'activated.' : 'deactivated.'),
            'data' => new TechnicianResource($technician),
        ]);
    }
}
