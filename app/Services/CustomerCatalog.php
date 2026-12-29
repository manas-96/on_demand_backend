<?php

namespace App\Services;

use App\Models\ServiceCategory;
use Illuminate\Support\Collection;

/**
 * The service catalog as customers browse it on the web: active parent categories and their active
 * services (subcategories), shaped for the portal's cards and rows. Matches what the app shows.
 */
class CustomerCatalog
{
    private const SERVICE_NAMES_ON_CARD = 3;

    private const TAGS_ON_SERVICE = 5;

    private const CATEGORIES_SUGGESTED = 3;

    private const SERVICES_SUGGESTED = 6;

    /**
     * Active parent categories with their active services, in admin order.
     *
     * @return Collection<int, ServiceCategory>
     */
    public function activeCategories(): Collection
    {
        return ServiceCategory::parents()
            ->where('is_active', true)
            ->with(['subcategories' => fn ($query) => $query->where('is_active', true)->orderBy('id')->with('parent')])
            ->orderBy('id')
            ->get();
    }

    public function findCategory(string $slug): ?ServiceCategory
    {
        return $this->activeCategories()->firstWhere('slug', $slug);
    }

    /**
     * An active service (subcategory) whose category is active too.
     */
    public function findService(string $slug): ?ServiceCategory
    {
        return ServiceCategory::onlySubcategories()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->whereHas('parent', fn ($query) => $query->where('is_active', true))
            ->with('parent')
            ->first();
    }

    /**
     * @return array{name: string, slug: string, icon: string, image: ?string, services_count: int, service_names: list<string>, more_services: int, deposit: string, href: string}
     */
    public function categoryCard(ServiceCategory $category): array
    {
        $services = $category->subcategories;

        return [
            'name' => $category->name,
            'slug' => $category->slug,
            'icon' => ServiceCategoryIcon::for($category->name),
            'image' => $category->image_url,
            'services_count' => $services->count(),
            'service_names' => $services->take(self::SERVICE_NAMES_ON_CARD)->pluck('name')->all(),
            'more_services' => max(0, $services->count() - self::SERVICE_NAMES_ON_CARD),
            'deposit' => self::money($category->effective_minimum_booking_charge),
            'href' => route('customer.services.show', $category->slug),
        ];
    }

    /**
     * @return array{name: string, slug: string, parent: string, icon: string, image: ?string, tags: list<string>, deposit: string, href: string}
     */
    public function serviceCard(ServiceCategory $service): array
    {
        return [
            'name' => $service->name,
            'slug' => $service->slug,
            'parent' => $service->parent?->name ?? '',
            'icon' => ServiceCategoryIcon::for($service->name.' '.$service->parent?->name),
            'image' => $service->image_url,
            'tags' => collect($service->tags ?? [])->filter()->take(self::TAGS_ON_SERVICE)->map(fn ($tag): string => (string) $tag)->values()->all(),
            'deposit' => self::money($service->effective_minimum_booking_charge),
            'href' => route('customer.booking.create', $service->slug),
        ];
    }

    /**
     * Same matching as the app: a category matches on its name or tags, or when one of its services does;
     * a service matches on its name, its category's name, or its tags.
     *
     * @param  Collection<int, ServiceCategory>  $categories
     * @return array{categories: list<array<string, mixed>>, services: list<array<string, mixed>>}
     */
    public function search(Collection $categories, string $search): array
    {
        $term = mb_strtolower(trim($search));
        $matches = fn (ServiceCategory $item): bool => str_contains(mb_strtolower($item->name), $term)
            || collect($item->tags ?? [])->contains(fn ($tag): bool => str_contains(mb_strtolower((string) $tag), $term));

        $services = $categories->flatMap->subcategories
            ->filter(fn (ServiceCategory $service): bool => $matches($service) || str_contains(mb_strtolower($service->parent?->name ?? ''), $term));

        $matchingCategories = $categories
            ->filter(fn (ServiceCategory $category): bool => $matches($category) || $category->subcategories->contains($matches));

        return [
            'categories' => $matchingCategories->map(fn (ServiceCategory $category): array => $this->categoryCard($category))->values()->all(),
            'services' => $services->map(fn (ServiceCategory $service): array => $this->serviceCard($service))->values()->all(),
        ];
    }

    /**
     * The first few search matches for the live search field: categories, then services, each with
     * matches on the name itself ahead of matches on tags or the category.
     *
     * @return list<array{name: string, detail: string, href: string}>
     */
    public function suggest(string $search): array
    {
        $search = trim($search);

        if ($search === '') {
            return [];
        }

        $results = $this->search($this->activeCategories(), $search);
        $nameFirst = fn (array $card): int => mb_stripos($card['name'], $search) === false ? 1 : 0;

        $categories = collect($results['categories'])->sortBy($nameFirst)->take(self::CATEGORIES_SUGGESTED)
            ->map(fn (array $card): array => ['name' => $card['name'], 'detail' => 'Category', 'href' => $card['href']]);
        $services = collect($results['services'])->sortBy($nameFirst)->take(self::SERVICES_SUGGESTED)
            ->map(fn (array $card): array => ['name' => $card['name'], 'detail' => $card['parent'], 'href' => $card['href']]);

        return [...$categories->values(), ...$services->values()];
    }

    /**
     * Whole amounts without cents ("$250"), others with ("$49.50"). Prices are in USD.
     */
    public static function money(float|int|string $amount): string
    {
        $amount = (float) $amount;

        return '$'.number_format($amount, fmod($amount, 1.0) === 0.0 ? 0 : 2);
    }
}
