<?php

namespace App\Services;

use App\Enums\ServiceRequestStatus;
use App\Models\Banner;
use App\Models\PromotionalVideo;
use App\Models\ServiceCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Everything the customer portal home page shows, built from the same data the customer app's home
 * screen uses: active banners (led by the customer's ongoing bookings), parent categories, demo videos,
 * and a search across categories and their services (names and tags).
 */
class CustomerHomeFeed
{
    private const ONGOING_BOOKINGS_SHOWN = 5;

    private const POPULAR_SERVICES_SHOWN = 5;

    public function __construct(private CustomerCatalog $catalog) {}

    /**
     * @return array{search: string, location: ?string, slides: list<array<string, mixed>>, categories: list<array<string, mixed>>, popular: list<array{label: string, href: string, category: string, icon: string, deposit: string}>, videos: list<array<string, mixed>>, results: array{categories: list<array<string, mixed>>, services: list<array<string, mixed>>}|null}
     */
    public function build(?User $customer, ?string $search = null): array
    {
        $search = trim((string) $search);
        $categories = $this->catalog->activeCategories();

        return [
            'search' => $search,
            'location' => $customer ? $this->defaultLocation($customer) : null,
            'slides' => $search === '' ? [...$this->bookingSlides($customer), ...$this->bannerSlides()] : [],
            'categories' => $categories->map(fn (ServiceCategory $category): array => $this->catalog->categoryCard($category))->all(),
            'popular' => $search === '' ? $this->popularServices($categories) : [],
            'videos' => $search === '' ? $this->videos() : [],
            'results' => $search === '' ? null : $this->catalog->search($categories, $search),
        ];
    }

    /**
     * The customer's open bookings lead the carousel, as in the app.
     *
     * @return list<array<string, mixed>>
     */
    private function bookingSlides(?User $customer): array
    {
        if (! $customer) {
            return [];
        }

        return ServiceRequest::where('customer_id', $customer->id)
            ->whereNotIn('status', [ServiceRequestStatus::Completed, ServiceRequestStatus::Cancelled])
            ->with(['category', 'subCategory'])
            ->latest()
            ->take(self::ONGOING_BOOKINGS_SHOWN)
            ->get()
            ->map(fn (ServiceRequest $booking): array => [
                'kind' => 'booking',
                'badge' => 'Active booking',
                'title' => $booking->subCategory?->name ?? $booking->category?->name ?? 'Service booking',
                'subtitle' => collect([
                    $booking->status->label(),
                    $booking->preferred_date?->format('D, M j'),
                ])->filter()->implode(' · '),
                'cta' => 'View details',
                'href' => route('customer.bookings.show', $booking->request_number),
                'image' => null,
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function bannerSlides(): array
    {
        return Banner::active()
            ->with(['category', 'subCategory'])
            ->ordered()
            ->get()
            ->map(fn (Banner $banner): array => [
                'kind' => 'promo',
                'badge' => filled($banner->highlight_text) ? trim($banner->highlight_text) : null,
                'title' => $banner->title,
                'subtitle' => $banner->subtitle,
                'cta' => filled($banner->button_text) ? trim($banner->button_text) : 'Book now',
                'href' => match (true) {
                    (bool) $banner->subCategory => route('customer.booking.create', $banner->subCategory->slug),
                    (bool) $banner->category => route('customer.services.show', $banner->category->slug),
                    default => route('customer.services.index'),
                },
                'image' => $banner->image_url,
            ])
            ->all();
    }

    /**
     * Most-booked services, topped up with the first services of each category when there is little history.
     *
     * @param  Collection<int, ServiceCategory>  $categories
     * @return list<array{label: string, href: string, category: string, icon: string, deposit: string}>
     */
    private function popularServices(Collection $categories): array
    {
        $services = $categories->flatMap->subcategories->keyBy('id');
        $parents = $categories->keyBy('id');

        $mostBooked = ServiceRequest::whereIn('sub_category_id', $services->keys())
            ->selectRaw('sub_category_id, count(*) as bookings')
            ->groupBy('sub_category_id')
            ->orderByDesc('bookings')
            ->limit(self::POPULAR_SERVICES_SHOWN)
            ->pluck('sub_category_id');

        $firstOfEachCategory = $categories->map(fn (ServiceCategory $category) => $category->subcategories->first()?->id)->filter();

        return $mostBooked->merge($firstOfEachCategory)
            ->unique()
            ->take(self::POPULAR_SERVICES_SHOWN)
            ->map(function (int $id) use ($services, $parents): array {
                $service = $services[$id];
                $parent = $parents[$service->parent_id];
                $service->setRelation('parent', $parent);

                return [
                    'label' => $service->name,
                    'href' => route('customer.booking.create', $service->slug),
                    'category' => $parent->name,
                    'icon' => ServiceCategoryIcon::for($service->name.' '.$parent->name),
                    'deposit' => CustomerCatalog::money($service->effective_minimum_booking_charge),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return list<array{title: string, category: string, thumbnail: ?string, youtube_id: ?string, src: ?string}>
     */
    private function videos(): array
    {
        return PromotionalVideo::active()
            ->with('category')
            ->ordered()
            ->get()
            ->map(function (PromotionalVideo $video): array {
                $youtubeId = $video->youtube_id ?: null;

                return [
                    'title' => $video->title,
                    'category' => $video->category?->name ?? 'General service',
                    'thumbnail' => $video->thumbnail_url ?? ($youtubeId ? "https://i.ytimg.com/vi/{$youtubeId}/hqdefault.jpg" : null),
                    'youtube_id' => $youtubeId,
                    'src' => $youtubeId || ! $video->video
                        ? null
                        : (Str::startsWith($video->video, ['http://', 'https://']) ? $video->video : Storage::disk('public')->url($video->video)),
                ];
            })
            ->filter(fn (array $video): bool => $video['youtube_id'] || $video['src'])
            ->values()
            ->all();
    }

    /**
     * The customer's default saved address, shown under the greeting like the app's location line.
     */
    private function defaultLocation(User $customer): ?string
    {
        $address = $customer->customerAddresses()->orderByDesc('is_default')->latest()->first();

        if (! $address) {
            return null;
        }

        return collect([$address->label, $address->city ?: $address->address_line])->filter()->implode(' · ');
    }
}
