<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\ServiceCategory;
use App\Services\CustomerCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Browse the catalog, like the app's Services tab (all categories) and its "select a specific service"
 * screen (one category's services). Open to guests.
 */
class CustomerServiceController extends Controller
{
    public function __construct(private CustomerCatalog $catalog) {}

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'view' => ['nullable', 'string', 'in:grid,list'],
        ]);

        $search = trim($validated['q'] ?? '');
        $categories = $this->catalog->activeCategories();

        return view('customer.services.index', [
            'search' => $search,
            'view' => $validated['view'] ?? 'grid',
            'categories' => $categories->map(fn (ServiceCategory $category): array => $this->catalog->categoryCard($category))->all(),
            'servicesTotal' => $categories->sum(fn (ServiceCategory $category): int => $category->subcategories->count()),
            'results' => $search === '' ? null : $this->catalog->search($categories, $search),
        ]);
    }

    /**
     * Matches shown under the home page search field while the visitor types.
     */
    public function suggestions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        return response()->json(['suggestions' => $this->catalog->suggest($validated['q'] ?? '')]);
    }

    /**
     * One category and its services. A service's own slug goes straight to its booking form.
     */
    public function show(string $category): View|RedirectResponse
    {
        $parent = $this->catalog->findCategory($category);

        if (! $parent) {
            $service = $this->catalog->findService($category);

            abort_unless($service, 404);

            return to_route('customer.booking.create', $service->slug);
        }

        $services = $parent->subcategories->map(fn (ServiceCategory $service): array => $this->catalog->serviceCard($service));

        // A catch-all service (e.g. "General Contracting") is suggested for people unsure what to pick.
        $fallbackService = $services->first(fn (array $service): bool => (bool) preg_match('/\b(general|other|handyman)\b/i', $service['name']));

        // Services may set their own deposit; otherwise they use the category's.
        $deposits = $parent->subcategories->map(fn (ServiceCategory $service): float => $service->effective_minimum_booking_charge);
        $lowestDeposit = $deposits->min() ?? $parent->effective_minimum_booking_charge;

        return view('customer.services.show', [
            'category' => $this->catalog->categoryCard($parent),
            'deposit' => CustomerCatalog::money($lowestDeposit),
            'depositVaries' => $deposits->unique()->count() > 1,
            'services' => $services->all(),
            'fallbackService' => $fallbackService,
        ]);
    }
}
