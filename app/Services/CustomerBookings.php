<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\JobAssignmentStatus;
use App\Enums\QuoteStatus;
use App\Enums\ServiceRequestStatus;
use App\Models\JobAssignment;
use App\Models\ProviderProfile;
use App\Models\Quote;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Booking\BookingCancellationService;
use App\Services\Payment\BookingPaymentService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A customer's bookings as the web portal shows them, following the app's Bookings tab: status tabs
 * (All, Pending, In progress, Completed, Cancelled), one status and next action per booking, and the
 * detail page (progress, pro, quote, payments, schedule). Business state comes from the backend only.
 */
class CustomerBookings
{
    public const PER_PAGE = 10;

    /**
     * @var array<string, array{label: string, statuses: list<ServiceRequestStatus>}>
     */
    public const TABS = [
        'all' => ['label' => 'All', 'statuses' => []],
        'pending' => ['label' => 'Pending', 'statuses' => [ServiceRequestStatus::PendingPayment, ServiceRequestStatus::Submitted, ServiceRequestStatus::Matching, ServiceRequestStatus::Invited, ServiceRequestStatus::InNegotiation]],
        'in_progress' => ['label' => 'In progress', 'statuses' => [ServiceRequestStatus::Awarded, ServiceRequestStatus::Assigned, ServiceRequestStatus::InProgress]],
        'completed' => ['label' => 'Completed', 'statuses' => [ServiceRequestStatus::Completed]],
        'cancelled' => ['label' => 'Cancelled', 'statuses' => [ServiceRequestStatus::Cancelled]],
    ];

    /**
     * @var array<string, string>
     */
    private const TECHNICIAN_STATUS = [
        'assigned' => 'Assigned to your job',
        'accepted' => 'Accepted the job',
        'en_route' => 'On the way',
        'arrived' => 'Arrived',
        'inspecting' => 'Inspecting',
        'in_progress' => 'Working on it',
        'completed' => 'Finished',
    ];

    public function __construct(private BookingPaymentService $payments) {}

    /**
     * @return array<string, array{label: string, count: int}>
     */
    public function tabs(User $customer): array
    {
        $counts = ServiceRequest::where('customer_id', $customer->id)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return collect(self::TABS)->map(fn (array $tab, string $key): array => [
            'label' => $tab['label'],
            'count' => $key === 'all'
                ? (int) $counts->sum()
                : (int) collect($tab['statuses'])->sum(fn (ServiceRequestStatus $status): int => (int) ($counts[$status->value] ?? 0)),
        ])->all();
    }

    public function list(User $customer, string $tab, string $search): LengthAwarePaginator
    {
        $statuses = self::TABS[$tab]['statuses'] ?? [];

        return $this->query($customer)
            ->when($statuses, fn (Builder $query) => $query->whereIn('status', $statuses))
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where('request_number', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhereHas('subCategory', fn (Builder $category) => $category->where('name', 'like', $like))
                    ->orWhereHas('category', fn (Builder $category) => $category->where('name', 'like', $like));
            }))
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (ServiceRequest $booking): array => $this->card($booking));
    }

    public function find(User $customer, string $requestNumber): ServiceRequest
    {
        return $this->query($customer)
            ->with(['photos', 'review', 'quotes.items', 'customer'])
            ->where('request_number', $requestNumber)
            ->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    public function card(ServiceRequest $booking): array
    {
        $state = $this->state($booking);
        $pro = $this->pro($booking);

        return [
            'reference' => $booking->request_number,
            'title' => $this->title($booking),
            'category' => $booking->category?->name ?? '',
            'icon' => ServiceCategoryIcon::for($this->title($booking).' '.$booking->category?->name),
            'status' => $state['label'],
            'tone' => $state['tone'],
            'when' => BookingOptions::scheduleLabel($booking),
            'where' => Str::limit((string) $booking->address_line, 60),
            'pro' => $pro['name'] ?? ($booking->status === ServiceRequestStatus::Cancelled ? 'Not assigned' : 'Not assigned yet'),
            'money' => $this->moneyLine($booking),
            'action' => $state['action'],
            'href' => $state['href'],
            'primary' => $state['primary'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(ServiceRequest $booking): array
    {
        $state = $this->state($booking);
        $quote = $this->visibleQuote($booking);
        $summary = $this->payments->summary($booking);
        $assignment = $this->assignment($booking);
        $timezone = $booking->localTimezone();

        return [
            'reference' => $booking->request_number,
            'title' => $this->title($booking),
            'category' => $booking->category?->name ?? '',
            'icon' => ServiceCategoryIcon::for($this->title($booking).' '.$booking->category?->name),
            'status' => $state['label'],
            'tone' => $state['tone'],
            'stage' => $state['stage'],
            'booked_on' => $booking->created_at?->copy()->setTimezone($timezone)->format('M j, Y'),
            'is_cancelled' => $booking->status === ServiceRequestStatus::Cancelled,
            'steps' => $this->steps($booking, $assignment, $quote, $summary['is_paid']),
            'sent_to' => $booking->target_provider_id
                ? 'Sent only to '.($this->companyName($booking->targetProvider) ?? 'your chosen pro')
                : 'Sent to all nearby pros',
            'pro' => $this->pro($booking),
            'pro_accepted' => $assignment !== null || in_array($booking->status, [ServiceRequestStatus::Awarded, ServiceRequestStatus::Assigned, ServiceRequestStatus::InProgress, ServiceRequestStatus::Completed], true),
            'technician' => $assignment?->technician ? [
                'name' => $assignment->technician->name,
                'initials' => self::initials($assignment->technician->name),
                'phone' => $assignment->technician->phone,
                'status' => self::TECHNICIAN_STATUS[$assignment->status?->value] ?? null,
            ] : null,
            'description' => $booking->description,
            'photos' => $booking->photos->map(fn ($photo): string => self::photoUrl($photo->file_path))->all(),
            'schedule' => [
                'date' => $booking->preferred_date?->format('l, M j, Y') ?? 'Date to be confirmed',
                'window' => $booking->preferred_start_time
                    ? ($booking->preferred_end_time ? BookingOptions::range($booking->preferred_start_time, $booking->preferred_end_time) : BookingOptions::time($booking->preferred_start_time))
                    : 'Time to be confirmed',
                'can_reschedule' => $booking->canBeRescheduled(),
                'reschedule_until' => $booking->rescheduleDeadline()?->copy()->setTimezone($timezone)->format('D, M j \a\t g:i A'),
                'current_date' => $booking->preferred_date?->toDateString(),
                'current_time' => $booking->preferred_start_time ? substr((string) $booking->preferred_start_time, 0, 5) : null,
                'timezone' => $booking->localTimezone(),
            ],
            'address' => $booking->address_line,
            'booked_for' => $booking->is_for_other ? $booking->contact_name.' · '.$booking->contact_phone : null,
            'urgency' => BookingOptions::priorityLabel($booking->priority),
            'quote' => $quote ? $this->quote($quote, (float) $booking->deposit_amount) : null,
            'payments' => [
                'deposit' => CustomerCatalog::money($booking->deposit_amount),
                'deposit_paid' => (bool) $booking->deposit_paid_at,
                'deposit_paid_on' => $booking->deposit_paid_at?->copy()->setTimezone($timezone)->format('M j, Y'),
                'invoice_total' => $summary['invoice_id'] ? CustomerCatalog::money($summary['invoice_total']) : null,
                'balance_due' => (float) $summary['balance_due'],
                'balance_label' => CustomerCatalog::money($summary['balance_due']),
                'can_pay_balance' => (bool) $summary['can_pay_balance'],
                'is_paid' => (bool) $summary['is_paid'],
                'has_invoice' => (bool) $summary['invoice_id'],
            ],
            'can_cancel' => BookingCancellationService::canCancel($booking),
            'can_review' => $booking->status === ServiceRequestStatus::Completed,
            'review' => $booking->review ? ['rating' => (int) $booking->review->rating, 'comment' => $booking->review->comment] : null,
            'tip_options' => [0, 5, 10, 20],
        ];
    }

    /**
     * The quote the customer can see: the latest one the provider has signed off.
     */
    public function visibleQuote(ServiceRequest $booking): ?Quote
    {
        $quotes = $booking->relationLoaded('quotes') ? $booking->quotes : $booking->quotes()->with('items')->get();

        return $quotes->where('is_approved_by_provider', true)->sortByDesc('id')->first();
    }

    /**
     * @return Builder<ServiceRequest>
     */
    private function query(User $customer): Builder
    {
        return ServiceRequest::where('customer_id', $customer->id)->with([
            'category', 'subCategory', 'invoices', 'quotes',
            'targetProvider.providerProfile',
            'jobAssignments.provider.providerProfile', 'jobAssignments.technician',
        ]);
    }

    /**
     * Status label, colour, list action and progress stage, in the order the app checks them.
     *
     * @return array{label: string, tone: string, action: string, href: string, primary: bool, stage: int}
     */
    private function state(ServiceRequest $booking): array
    {
        $show = route('customer.bookings.show', $booking->request_number);
        $quote = $this->visibleQuote($booking);
        $isPaid = $booking->invoices->contains('status', InvoiceStatus::Paid);
        $assignment = $this->assignment($booking);

        return match (true) {
            $booking->status === ServiceRequestStatus::Cancelled => ['label' => 'Cancelled', 'tone' => 'red', 'action' => 'View details', 'href' => $show, 'primary' => false, 'stage' => 0],
            $booking->status === ServiceRequestStatus::PendingPayment => ['label' => 'Deposit due', 'tone' => 'orange', 'action' => 'Pay deposit', 'href' => route('customer.booking.checkout', $booking->request_number), 'primary' => true, 'stage' => 0],
            $booking->status === ServiceRequestStatus::Completed && $isPaid => ['label' => 'Paid', 'tone' => 'green', 'action' => 'View details', 'href' => $show, 'primary' => false, 'stage' => 5],
            $booking->status === ServiceRequestStatus::Completed => ['label' => 'Balance due', 'tone' => 'orange', 'action' => 'Pay balance', 'href' => $show.'#pay', 'primary' => true, 'stage' => 4],
            $quote?->status === QuoteStatus::Pending => ['label' => 'Quote to approve', 'tone' => 'amber', 'action' => 'Review quote', 'href' => $show.'#quote', 'primary' => true, 'stage' => 2],
            $booking->status === ServiceRequestStatus::InProgress => ['label' => 'Work in progress', 'tone' => 'blue', 'action' => 'View details', 'href' => $show, 'primary' => false, 'stage' => 3],
            in_array($booking->status, [ServiceRequestStatus::Assigned, ServiceRequestStatus::Awarded], true) => ['label' => $this->proStepLabel($booking, $assignment), 'tone' => 'blue', 'action' => 'View details', 'href' => $show, 'primary' => false, 'stage' => 2],
            (bool) $booking->target_provider_id => ['label' => 'Waiting for your pro', 'tone' => 'slate', 'action' => 'View details', 'href' => $show, 'primary' => false, 'stage' => 1],
            default => ['label' => 'Finding a pro', 'tone' => 'slate', 'action' => 'View details', 'href' => $show, 'primary' => false, 'stage' => 1],
        };
    }

    private function moneyLine(ServiceRequest $booking): string
    {
        $paidInvoice = $booking->invoices->firstWhere('status', InvoiceStatus::Paid);
        $quote = $this->visibleQuote($booking);

        return match (true) {
            $booking->status === ServiceRequestStatus::PendingPayment => 'Deposit due '.CustomerCatalog::money($booking->deposit_amount),
            (bool) $paidInvoice => 'Paid '.CustomerCatalog::money($paidInvoice->total),
            $booking->status === ServiceRequestStatus::Completed => 'Balance '.CustomerCatalog::money($this->payments->summary($booking)['balance_due']),
            $booking->status === ServiceRequestStatus::Cancelled => $booking->deposit_paid_at ? 'Deposit '.CustomerCatalog::money($booking->deposit_amount) : 'Not charged',
            (bool) $quote => 'Quote '.CustomerCatalog::money($quote->total),
            default => 'Deposit paid '.CustomerCatalog::money($booking->deposit_amount),
        };
    }

    /**
     * A pro who accepted has not assigned anyone yet, so "assigned" is only used once that is true.
     */
    private function proStepLabel(ServiceRequest $booking, ?JobAssignment $assignment): string
    {
        return match (true) {
            (bool) $assignment?->technician => 'Technician assigned',
            $booking->status === ServiceRequestStatus::Awarded => 'Pro accepted',
            default => 'Pro assigned',
        };
    }

    /**
     * @return list<array{label: string, time: ?string, state: string}>
     */
    private function steps(ServiceRequest $booking, ?JobAssignment $assignment, ?Quote $quote, bool $isPaid): array
    {
        $timezone = $booking->localTimezone();
        $at = fn (?Carbon $time): ?string => $time?->copy()->setTimezone($timezone)->format('M j, g:i A');
        $stage = $this->state($booking)['stage'];

        $steps = [
            ['Request placed', $at($booking->created_at)],
            ['Deposit paid', $at($booking->deposit_paid_at)],
            [$stage >= 2 ? $this->proStepLabel($booking, $assignment) : ($booking->target_provider_id ? 'Waiting for your pro' : 'Finding a pro'), $at($assignment?->assigned_at ?? $assignment?->created_at)],
            ['Quote approved, work started', $at($assignment?->started_at)],
            ['Job completed', $at($assignment?->completed_at)],
            ['Paid in full', $isPaid ? $at($booking->invoices->firstWhere('status', InvoiceStatus::Paid)?->updated_at) : null],
        ];

        $cancelled = $booking->status === ServiceRequestStatus::Cancelled;
        // Progress index: how many steps are done (deposit paid = 2, assigned = 3, quote approved = 4, completed = 5, paid = 6).
        $done = match (true) {
            $cancelled => $booking->deposit_paid_at ? 2 : 1,
            $isPaid => 6,
            $booking->status === ServiceRequestStatus::Completed => 5,
            $booking->status === ServiceRequestStatus::InProgress || $quote?->status === QuoteStatus::Approved => 4,
            $stage >= 2 => 3,
            (bool) $booking->deposit_paid_at => 2,
            default => 1,
        };

        return collect($steps)->map(fn (array $step, int $index): array => [
            'label' => $step[0],
            'time' => $index < $done ? $step[1] : null,
            'state' => $index < $done ? 'done' : ($index === $done && ! $cancelled ? 'current' : 'upcoming'),
        ])->all();
    }

    /**
     * @return array{name: string, company: ?string, owner: ?string, initials: string, phone: ?string, rating: ?string, reviews: int}|null
     */
    private function pro(ServiceRequest $booking): ?array
    {
        $provider = $this->assignment($booking)?->provider ?? $booking->targetProvider;

        // A direct request names the chosen pro once the deposit is paid; a broadcast only once one is assigned.
        if (! $provider || $booking->status === ServiceRequestStatus::PendingPayment) {
            return null;
        }

        $stats = app(NearbyProviders::class)->stats(ProviderProfile::where('user_id', $provider->id)->get());
        $name = $this->companyName($provider) ?? $provider->name;

        return [
            'name' => $name,
            'company' => $provider->providerProfile?->company_name,
            'owner' => $provider->name,
            'initials' => self::initials($name),
            'phone' => $this->assignment($booking) ? $provider->phone : null,
            'rating' => $stats[$provider->id]['rating'] ?? null,
            'reviews' => $stats[$provider->id]['reviews'] ?? 0,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function quote(Quote $quote, float $deposit): array
    {
        $total = (float) $quote->total;

        return [
            'status' => $quote->status?->value,
            'awaiting_approval' => $quote->status === QuoteStatus::Pending,
            'notes' => $quote->notes,
            'items' => $quote->items->map(fn ($item): array => [
                'description' => $item->description,
                'type' => Str::ucfirst((string) $item->type),
                'quantity' => (float) $item->quantity,
                'amount' => CustomerCatalog::money($item->total_price),
            ])->all(),
            'labor' => (float) $quote->labor_subtotal > 0 ? CustomerCatalog::money($quote->labor_subtotal) : null,
            'materials' => (float) $quote->material_subtotal > 0 ? CustomerCatalog::money($quote->material_subtotal) : null,
            'tax' => (float) $quote->tax > 0 ? CustomerCatalog::money($quote->tax) : null,
            'discount' => (float) $quote->discount > 0 ? CustomerCatalog::money($quote->discount) : null,
            'total' => CustomerCatalog::money($total),
            'deposit' => CustomerCatalog::money(min($deposit, $total)),
            'balance' => CustomerCatalog::money(max(0, $total - $deposit)),
        ];
    }

    private function assignment(ServiceRequest $booking): ?JobAssignment
    {
        return $booking->jobAssignments
            ->where('is_primary', true)
            ->reject(fn (JobAssignment $assignment): bool => $assignment->status === JobAssignmentStatus::Declined)
            ->sortByDesc('id')
            ->first();
    }

    private function title(ServiceRequest $booking): string
    {
        return $booking->subCategory?->name ?? $booking->category?->name ?? 'Service booking';
    }

    private function companyName(?User $provider): ?string
    {
        return $provider ? ($provider->providerProfile?->company_name ?: $provider->name) : null;
    }

    private static function initials(string $name): string
    {
        return Str::upper(collect(preg_split('/\s+/', trim($name)))->take(2)->map(fn (string $word): string => mb_substr($word, 0, 1))->implode(''));
    }

    /**
     * Same rules as the API resource: full URLs as-is, stored paths served from /storage.
     */
    private static function photoUrl(string $path): string
    {
        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        $path = ltrim($path, '/');
        $path = Str::startsWith($path, 'storage/') ? Str::after($path, 'storage/') : (Str::startsWith($path, 'public/') ? Str::after($path, 'public/') : $path);

        return asset('storage/'.$path);
    }
}
