<?php

namespace App\Http\Controllers\Provider;

use App\Exceptions\ProviderActionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\StoreTechnicianRequest;
use App\Services\Provider\ProviderTechnicians;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProviderTechnicianController extends Controller
{
    public function __construct(private ProviderTechnicians $technicians) {}

    /**
     * Display technicians belonging exclusively to the authenticated provider.
     */
    public function index(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectIndependentPro($request)) {
            return $redirect;
        }

        $technicians = $this->technicians->paginate($request->user(), $request->get('search'));

        return view('provider.technicians.index', compact('technicians'));
    }

    /**
     * Show form to add a new technician for this provider.
     */
    public function create(Request $request): View|RedirectResponse
    {
        return $this->redirectIndependentPro($request) ?? view('provider.technicians.create');
    }

    /**
     * Store a new technician under the authenticated provider.
     */
    public function store(StoreTechnicianRequest $request): RedirectResponse
    {
        try {
            $technician = $this->technicians->create($request->user(), $request->validated());
        } catch (ProviderActionException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('provider.technicians.index')
            ->with('success', "Technician {$technician->user->name} added successfully to your fleet.");
    }

    /**
     * Toggle active status of a technician belonging to this provider.
     */
    public function toggleStatus(Request $request, int $id): RedirectResponse
    {
        $technician = $this->technicians->toggleStatus($request->user(), $id);

        $statusStr = $technician->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "Technician {$technician->user->name} has been {$statusStr}.");
    }

    /**
     * Independent pros have no team: send them to the profile page, where they can switch to a company.
     */
    private function redirectIndependentPro(Request $request): ?RedirectResponse
    {
        if (! $request->user()->providerProfile?->isIndividual()) {
            return null;
        }

        return redirect()->route('provider.profile.show')
            ->with('error', 'Independent pros do the jobs themselves. Switch to a company account to add technicians.');
    }
}
