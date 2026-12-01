<?php

namespace App\Services;

use Illuminate\Support\Carbon;

/**
 * Sample data for the customer web portal views while they are design-only.
 *
 * Each method returns the exact variables a page expects, so a future controller
 * can replace a method one-for-one with real models. Delete this class once every
 * customer page is backed by a controller.
 */
class CustomerPortalPreview
{
    /**
     * @return array{name: string, first_name: string, initials: string, email: string, phone: string, member_since: string, bookings_count: int, unread_notifications: int}
     */
    public static function customer(): array
    {
        return [
            'name' => 'Jordan Lee',
            'first_name' => 'Jordan',
            'initials' => 'JL',
            'email' => 'jordan.lee@example.com',
            'phone' => '(555) 010-2030',
            'member_since' => 'March 2026',
            'bookings_count' => 7,
            'unread_notifications' => 3,
        ];
    }

    /**
     * @return list<array{slug: string, name: string, icon: string, blurb: string, services_count: int, deposit_from: string, tags: list<string>, group: string}>
     */
    public static function categories(): array
    {
        $rows = [
            ['plumbing', 'Plumbing', 'plumbing', 'Leaks, drains, water heaters', 8, '$49', ['Leak repair', 'Drain unclogging', 'Water heater'], 'repairs'],
            ['electrical', 'Electrical', 'electrical', 'Outlets, lighting, panels', 7, '$49', ['Outlet repair', 'Light fixtures', 'Panel upgrade'], 'repairs'],
            ['cleaning', 'Cleaning', 'cleaning', 'Deep, move-out, carpets', 6, '$39', ['Deep cleaning', 'Move-out', 'Carpet'], 'cleaning'],
            ['ac-heating', 'AC & heating', 'hvac', 'Tune-ups, repairs, furnaces', 6, '$59', ['AC tune-up', 'Furnace repair', 'Duct cleaning'], 'repairs'],
            ['painting', 'Painting', 'painting', 'Interior, exterior, touch-ups', 5, '$49', ['Interior walls', 'Exterior', 'Cabinets'], 'install'],
            ['handyman', 'Handyman', 'handyman', 'Assembly, mounting, fixes', 9, '$39', ['Furniture assembly', 'TV mounting', 'Door repair'], 'install'],
            ['appliance-repair', 'Appliance repair', 'appliance', 'Washers, fridges, ovens', 6, '$49', ['Washer & dryer', 'Refrigerator', 'Oven'], 'repairs'],
            ['lawn-garden', 'Lawn & garden', 'garden', 'Mowing, cleanup, landscaping', 5, '$39', ['Lawn mowing', 'Yard cleanup', 'Landscaping'], 'outdoor'],
            ['locksmith', 'Locksmith', 'locksmith', 'Lockouts, lock changes', 4, '$49', ['Lockout', 'Lock change', 'Smart locks'], 'repairs'],
            ['moving', 'Moving & junk removal', 'moving', 'Local moves, junk haul', 4, '$59', ['Local move', 'Junk haul', 'Packing help'], 'outdoor'],
            ['carpentry', 'Carpentry & flooring', 'carpentry', 'Floors, shelving, trim', 6, '$59', ['Floor install', 'Shelving', 'Trim work'], 'install'],
            ['garage-doors', 'Garage doors', 'garage', 'Openers, springs, installs', 3, '$59', ['Opener repair', 'Spring repair', 'New install'], 'install'],
        ];

        return array_map(fn (array $r): array => [
            'slug' => $r[0], 'name' => $r[1], 'icon' => $r[2], 'blurb' => $r[3],
            'services_count' => $r[4], 'deposit_from' => $r[5], 'tags' => $r[6], 'group' => $r[7],
        ], $rows);
    }

    /**
     * @return array<string, mixed>
     */
    public static function home(): array
    {
        return [
            'categories' => array_slice(self::categories(), 0, 8),
            'popular' => [
                ['Leak repair', 'plumbing'], ['AC service', 'ac-heating'], ['Deep cleaning', 'cleaning'],
                ['Wall painting', 'painting'], ['Furniture assembly', 'handyman'],
            ],
            'banner' => [
                'eyebrow' => 'Seasonal',
                'title' => 'Get your AC summer-ready',
                'body' => 'Book a full tune-up before the heat arrives: filter change, coil clean and a performance check.',
                'cta' => 'Book AC service',
                'category' => 'ac-heating',
            ],
            'videos' => [
                ['title' => 'Fixing a leaking pipe under the sink', 'category' => 'Plumbing', 'duration' => '2:14', 'tone' => 'blue', 'url' => '#'],
                ['title' => 'What happens during an AC tune-up', 'category' => 'AC & heating', 'duration' => '3:40', 'tone' => 'peach', 'url' => '#'],
                ['title' => 'Prepping a room for painting', 'category' => 'Painting', 'duration' => '1:58', 'tone' => 'green', 'url' => '#'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function services(?string $group): array
    {
        $categories = self::categories();
        $group = in_array($group, ['repairs', 'cleaning', 'outdoor', 'install'], true) ? $group : 'all';

        return [
            'group' => $group,
            'groups' => ['all' => 'All', 'repairs' => 'Repairs', 'cleaning' => 'Cleaning', 'outdoor' => 'Outdoor', 'install' => 'Installation'],
            'total' => count($categories),
            'categories' => $group === 'all' ? $categories : array_values(array_filter($categories, fn (array $c): bool => $c['group'] === $group)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function category(string $slug): array
    {
        $category = collect(self::categories())->firstWhere('slug', $slug) ?? self::categories()[0];

        return [
            'category' => $category + [
                'description' => 'From dripping taps to burst pipes and water heaters. Licensed plumbers inspect first and send a quote for you to approve.',
                'deposit' => '$49.00',
                'deposit_short' => '$49',
                'fallback_service' => ['slug' => 'general-plumbing', 'name' => 'General plumbing'],
            ],
            'services' => [
                ['slug' => 'leak-repair', 'name' => 'Leak repair', 'description' => 'Dripping taps, leaking pipes and under-sink leaks.', 'deposit' => '$49'],
                ['slug' => 'drain-unclogging', 'name' => 'Drain unclogging', 'description' => 'Slow or blocked sinks, showers, tubs and floor drains.', 'deposit' => '$49'],
                ['slug' => 'water-heater', 'name' => 'Water heater', 'description' => 'No hot water, leaks, pilot issues or a full replacement.', 'deposit' => '$69'],
                ['slug' => 'toilet-repair', 'name' => 'Toilet repair', 'description' => 'Running, clogged or wobbly toilets and new installs.', 'deposit' => '$49'],
                ['slug' => 'faucet-install', 'name' => 'Faucet & fixture install', 'description' => 'Fit new kitchen or bathroom taps, showerheads and fixtures.', 'deposit' => '$49'],
                ['slug' => 'pipe-replacement', 'name' => 'Pipe replacement', 'description' => 'Corroded, burst or frozen pipes replaced and pressure tested.', 'deposit' => '$79'],
                ['slug' => 'garbage-disposal', 'name' => 'Garbage disposal', 'description' => 'Jammed or humming disposals repaired or replaced.', 'deposit' => '$49'],
                ['slug' => 'general-plumbing', 'name' => 'General plumbing', 'description' => 'Not sure what is wrong? A plumber will diagnose it on site.', 'deposit' => '$49'],
            ],
            'pros' => [
                ['initials' => 'MR', 'name' => 'Marcus R.', 'company' => 'FlowRight Plumbing', 'rating' => '4.9', 'reviews' => 212, 'jobs' => 480, 'tone' => 'peach'],
                ['initials' => 'AS', 'name' => 'Aisha S.', 'company' => 'Independent', 'rating' => '4.8', 'reviews' => 96, 'jobs' => 150, 'tone' => 'blue'],
                ['initials' => 'DK', 'name' => 'Daniel K.', 'company' => 'Kline & Sons', 'rating' => '4.7', 'reviews' => 140, 'jobs' => 310, 'tone' => 'green'],
            ],
        ];
    }

    /**
     * @return list<array{id: int, label: string, icon: string, line1: string, line2: string, is_default: bool}>
     */
    public static function addresses(): array
    {
        return [
            ['id' => 1, 'label' => 'Home', 'icon' => 'house', 'line1' => '24 Maple Avenue, Apt 3B', 'line2' => 'Springfield, IL 62704', 'is_default' => true],
            ['id' => 2, 'label' => 'Office', 'icon' => 'building', 'line1' => '410 Market Street, Suite 200', 'line2' => 'Springfield, IL 62701', 'is_default' => false],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function bookingForm(string $serviceSlug): array
    {
        $days = collect(range(1, 7))->map(function (int $offset): array {
            $date = Carbon::today()->addDays($offset);

            return ['value' => $date->toDateString(), 'dow' => $date->format('D'), 'day' => $date->format('j'), 'month' => $date->format('M'), 'label' => $date->format('D, M j')];
        })->all();

        return [
            'service' => [
                'slug' => $serviceSlug, 'name' => 'Leak repair', 'category' => 'Plumbing',
                'category_slug' => 'plumbing', 'icon' => 'plumbing', 'deposit' => '$49.00',
            ],
            'addresses' => self::addresses(),
            'days' => $days,
            'urgencies' => [
                ['value' => 'low', 'label' => 'Flexible', 'hint' => 'Within the week'],
                ['value' => 'medium', 'label' => 'Soon', 'hint' => 'In the next few days'],
                ['value' => 'high', 'label' => 'Urgent', 'hint' => 'As soon as possible'],
            ],
            'slots' => [
                ['value' => 'morning', 'label' => 'Morning', 'range' => '8:00 AM – 12:00 PM'],
                ['value' => 'afternoon', 'label' => 'Afternoon', 'range' => '12:00 PM – 4:00 PM'],
                ['value' => 'evening', 'label' => 'Evening', 'range' => '4:00 PM – 8:00 PM'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function checkout(string $reference): array
    {
        return [
            'booking' => [
                'reference' => $reference, 'service' => 'Leak repair', 'category' => 'Plumbing', 'icon' => 'plumbing',
                'when' => 'Wed, Dec 3 · 12–4 PM', 'where' => '24 Maple Ave, Apt 3B', 'urgency' => 'Soon', 'deposit' => '$49.00',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function confirmed(string $reference): array
    {
        return [
            'booking' => [
                'reference' => $reference, 'deposit' => '$49.00', 'trade' => 'plumber',
                'summary' => 'Leak repair, Wed Dec 3, 12–4 PM.',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function bookings(?string $tab): array
    {
        $tab = in_array($tab, ['active', 'completed', 'cancelled'], true) ? $tab : 'active';
        $all = [
            'active' => [
                ['reference' => 'GAH-10482', 'title' => 'Leak repair', 'category' => 'Plumbing', 'status' => 'Quote to approve', 'tone' => 'amber', 'when' => 'Wed, Dec 3 · 12–4 PM', 'where' => '24 Maple Ave', 'pro' => 'Marcus R.', 'money' => 'Quote $186.00', 'action' => 'Review quote', 'href' => route('customer.bookings.show', 'GAH-10482'), 'primary' => true],
                ['reference' => 'GAH-10469', 'title' => 'TV mounting', 'category' => 'Handyman', 'status' => 'Pro on the way', 'tone' => 'blue', 'when' => 'Today · 4–8 PM', 'where' => '24 Maple Ave', 'pro' => 'Aisha S.', 'money' => 'Deposit paid $39.00', 'action' => 'Track', 'href' => route('customer.bookings.show', 'GAH-10469'), 'primary' => false],
                ['reference' => 'GAH-10477', 'title' => 'Deep cleaning', 'category' => 'Cleaning', 'status' => 'Finding a pro', 'tone' => 'blue', 'when' => 'Sat, Dec 6 · 8 AM–12 PM', 'where' => '410 Market St', 'pro' => 'Not assigned yet', 'money' => 'Deposit paid $39.00', 'action' => 'View details', 'href' => route('customer.bookings.show', 'GAH-10477'), 'primary' => false],
                ['reference' => 'GAH-10455', 'title' => 'Light fixtures', 'category' => 'Electrical', 'status' => 'Deposit pending', 'tone' => 'slate', 'when' => 'Mon, Dec 8 · 4–8 PM', 'where' => '24 Maple Ave', 'pro' => 'Not assigned yet', 'money' => 'Deposit due $49.00', 'action' => 'Pay deposit', 'href' => route('customer.booking.checkout', 'GAH-10455'), 'primary' => true],
            ],
            'completed' => [
                ['reference' => 'GAH-10421', 'title' => 'Faucet replacement', 'category' => 'Plumbing', 'status' => 'Balance due', 'tone' => 'orange', 'when' => 'Mon, Dec 1 · 8 AM–12 PM', 'where' => '24 Maple Ave', 'pro' => 'Marcus R.', 'money' => 'Balance $179.00', 'action' => 'Pay balance', 'href' => route('customer.bookings.show', 'GAH-10421'), 'primary' => true],
                ['reference' => 'GAH-10398', 'title' => 'AC tune-up', 'category' => 'AC & heating', 'status' => 'Paid', 'tone' => 'green', 'when' => 'Thu, Nov 20 · 12–4 PM', 'where' => '24 Maple Ave', 'pro' => 'Daniel K.', 'money' => 'Total $164.00', 'action' => 'View invoice', 'href' => route('customer.bookings.invoice', 'GAH-10398'), 'primary' => false],
            ],
            'cancelled' => [
                ['reference' => 'GAH-10311', 'title' => 'Gutter cleaning', 'category' => 'Lawn & garden', 'status' => 'Cancelled', 'tone' => 'red', 'when' => 'Sat, Nov 8 · 8 AM–12 PM', 'where' => '24 Maple Ave', 'pro' => 'Not assigned', 'money' => 'Deposit refunded', 'action' => 'View details', 'href' => route('customer.bookings.show', 'GAH-10311'), 'primary' => false],
            ],
        ];

        return [
            'tab' => $tab,
            'tabs' => ['active' => ['Active', count($all['active'])], 'completed' => ['Completed', count($all['completed'])], 'cancelled' => ['Cancelled', count($all['cancelled'])]],
            'bookings' => $all[$tab],
        ];
    }

    /**
     * In-progress booking. $quoteStatus is pending, approved or rejected.
     *
     * @return array<string, mixed>
     */
    public static function booking(string $reference, string $quoteStatus = 'pending'): array
    {
        $quoteStatus = in_array($quoteStatus, ['pending', 'approved', 'rejected'], true) ? $quoteStatus : 'pending';
        $current = $quoteStatus === 'approved' ? 4 : 3;
        $steps = [
            ['Requested', 'Nov 30, 6:12 PM'],
            ['Pro assigned', 'Nov 30, 7:02 PM'],
            ['Arrived', 'Dec 3, 12:40 PM'],
            ['Quote', $quoteStatus === 'pending' ? 'Waiting for you' : 'Dec 3, 1:05 PM'],
            ['Work in progress', $quoteStatus === 'approved' ? 'Started just now' : '—'],
            ['Completed', '—'],
        ];

        return [
            'booking' => [
                'reference' => $reference, 'title' => 'Leak repair', 'category' => 'Plumbing', 'booked_on' => 'Nov 30, 2026',
                'status' => ['pending' => ['Quote to approve', 'amber'], 'approved' => ['Work in progress', 'blue'], 'rejected' => ['Quote rejected', 'red']][$quoteStatus],
                'steps' => array_map(fn (array $s, int $i): array => [
                    'label' => $s[0], 'time' => $s[1], 'number' => $i + 1,
                    'state' => $i < $current ? 'done' : ($i === $current ? 'current' : 'upcoming'),
                ], $steps, array_keys($steps)),
                'pro' => ['initials' => 'MR', 'name' => 'Marcus R.', 'company' => 'FlowRight Plumbing', 'rating' => '4.9', 'reviews' => 212, 'presence' => 'On site since 12:40 PM', 'phone' => '+15550102099'],
                'quote' => [
                    'status' => $quoteStatus,
                    'sent' => 'Sent by Marcus at 1:05 PM after inspecting the job',
                    'note' => 'The slip-joint nut on the P-trap is cracked and the trap is corroded. I recommend replacing the full trap assembly and resealing the tailpiece.',
                    'items' => [['P-trap assembly (1¼") · parts', '$58.00'], ['Labour · 1.5 h × $60', '$90.00'], ['Sealant & fittings', '$38.00']],
                    'total' => '$186.00', 'deposit' => '$49.00', 'balance' => '$137.00',
                    'pdf_url' => '#',
                ],
                'description' => "Water is dripping from the pipe joint under the sink whenever the tap runs. There's a small puddle in the cabinet every morning.",
                'photos' => [['tone' => 'bg-sky', 'url' => null], ['tone' => 'bg-peach', 'url' => null]],
                'schedule' => ['date' => 'Wed, Dec 3', 'window' => 'Afternoon · 12–4 PM'],
                'address' => ['label' => 'Home', 'line' => '24 Maple Avenue, Apt 3B, Springfield, IL 62704'],
                'payments' => ['deposit' => '$49.00', 'card' => 'Visa •••• 4242', 'paid_on' => 'Nov 30'],
                'cancel_note' => 'A pro is already on site, so a cancellation fee may apply.',
            ],
        ];
    }

    /**
     * Completed booking awaiting (or after) the balance payment.
     *
     * @return array<string, mixed>
     */
    public static function completedBooking(string $reference, bool $paid = false): array
    {
        return [
            'booking' => [
                'reference' => $reference, 'title' => 'Faucet replacement', 'category' => 'Plumbing',
                'completed_at' => 'Mon, Dec 1 at 11:20 AM', 'is_paid' => $paid,
                'charges' => [
                    ['label' => 'Approved quote', 'amount' => '$186.00', 'badge' => null],
                    ['label' => 'Additional: replace shut-off valve', 'amount' => '$42.00', 'badge' => 'Approved by you'],
                ],
                'deposit' => ['label' => 'Deposit paid Nov 28', 'amount' => '−$49.00'],
                'balance' => 179.00,
                'tip_options' => [0, 10, 20, 30],
                'default_tip' => 20,
                'paid_total' => '$199.00',
                'card' => 'Visa •••• 4242',
                'pro' => ['initials' => 'MR', 'name' => 'Marcus R.', 'first_name' => 'Marcus', 'company' => 'FlowRight Plumbing'],
                'timeline' => [['Requested', 'Nov 28', false], ['Quote approved', 'Dec 1, 9:15 AM', false], ['Extra charge approved', 'Dec 1, 10:02 AM', false], ['Completed', 'Dec 1, 11:20 AM', true]],
                'review_tags' => ['On time', 'Professional', 'Clean work', 'Fair price', 'Friendly'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function invoice(string $reference): array
    {
        return [
            'booking' => ['reference' => $reference],
            'invoice' => [
                'number' => 'INV-2026-00482', 'is_paid' => true,
                'billed_to' => ['name' => 'Jordan Lee', 'lines' => ['24 Maple Avenue, Apt 3B', 'Springfield, IL 62704', 'jordan.lee@example.com']],
                'provider' => 'FlowRight Plumbing', 'technician' => 'Marcus R.',
                'service_date' => 'Dec 1, 2026', 'issued' => 'Dec 1, 2026',
                'lines' => [
                    ['Kitchen faucet, single-handle · parts', null, '1', '$96.00'],
                    ['Labour', null, '1.5 h', '$90.00'],
                    ['Shut-off valve replacement', 'additional, approved', '1', '$42.00'],
                    ['Tip for technician', null, '—', '$20.00'],
                ],
                'payments' => [['Booking deposit · Visa •••• 4242', 'Nov 28, 2026', '$49.00'], ['Balance + tip · Visa •••• 4242', 'Dec 1, 2026', '$199.00']],
                'subtotal' => '$228.00', 'tip' => '$20.00', 'total' => '$248.00', 'paid' => '−$248.00', 'due' => '$0.00',
                'pdf_url' => '#',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function chat(string $reference): array
    {
        return [
            'booking' => [
                'reference' => $reference, 'title' => 'Leak repair', 'category' => 'Plumbing',
                'status' => ['Quote to approve', 'amber'], 'when' => 'Wed, Dec 3 · 12–4 PM', 'where' => '24 Maple Avenue, Apt 3B',
                'pro' => ['initials' => 'MR', 'name' => 'Marcus R.', 'first_name' => 'Marcus', 'online' => true, 'phone' => '+15550102099'],
            ],
            'messages' => [
                ['mine' => false, 'text' => 'Hi Jordan, I’m on my way. Should be there in about 15 minutes.', 'time' => '12:22 PM'],
                ['mine' => true, 'text' => 'Great, thanks! Parking is on the street, buzz 3B when you arrive.', 'time' => '12:24 PM'],
                ['mine' => false, 'text' => 'I’ve had a look. The P-trap is corroded and the nut is cracked. Just sent you a quote to replace the assembly.', 'time' => '1:05 PM'],
                ['mine' => true, 'text' => 'Thanks. Does that include the sealing for the tailpiece?', 'time' => '1:08 PM'],
                ['mine' => false, 'text' => 'Yes, sealant and fittings are on the quote as a separate line.', 'time' => '1:09 PM'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function notifications(?string $filter): array
    {
        $filter = $filter === 'unread' ? 'unread' : 'all';
        $all = [
            ['kind' => 'quote', 'title' => 'Your quote is ready', 'body' => 'Marcus sent a $186.00 quote for Leak repair (#GAH-10482). Review and approve to start work.', 'time' => '12 min ago', 'href' => route('customer.bookings.show', 'GAH-10482'), 'unread' => true],
            ['kind' => 'message', 'title' => 'New message from Marcus', 'body' => '“Yes, sealant and fittings are on the quote as a separate line.”', 'time' => '15 min ago', 'href' => route('customer.bookings.chat', 'GAH-10482'), 'unread' => true],
            ['kind' => 'pro', 'title' => 'Aisha is on the way', 'body' => 'Your pro for TV mounting (#GAH-10469) will arrive in about 20 minutes.', 'time' => '1 h ago', 'href' => route('customer.bookings.show', 'GAH-10469'), 'unread' => true],
            ['kind' => 'done', 'title' => 'Job completed, balance due', 'body' => 'Faucet replacement (#GAH-10421) is done. Pay the $179.00 balance and rate your pro.', 'time' => 'Today, 11:20 AM', 'href' => route('customer.bookings.show', 'GAH-10421'), 'unread' => false],
            ['kind' => 'payment', 'title' => 'Deposit received', 'body' => 'We received your $39.00 deposit for Deep cleaning (#GAH-10477). We’re finding your pro.', 'time' => 'Yesterday', 'href' => route('customer.bookings.index'), 'unread' => false],
            ['kind' => 'pro', 'title' => 'Pro assigned', 'body' => 'Marcus R. from FlowRight Plumbing accepted your Leak repair request.', 'time' => 'Nov 30', 'href' => route('customer.bookings.show', 'GAH-10482'), 'unread' => false],
        ];
        $unread = count(array_filter($all, fn (array $n): bool => $n['unread']));

        return [
            'filter' => $filter,
            'unreadCount' => $unread,
            'notifications' => $filter === 'unread' ? array_values(array_filter($all, fn (array $n): bool => $n['unread'])) : $all,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function profile(): array
    {
        return [
            'preferences' => [
                ['key' => 'booking_updates', 'label' => 'Booking updates', 'hint' => 'Pro assigned, quotes, arrival and completion', 'enabled' => true],
                ['key' => 'email_receipts', 'label' => 'Email receipts', 'hint' => 'Deposit and balance payment receipts', 'enabled' => true],
                ['key' => 'offers', 'label' => 'Offers & seasonal tips', 'hint' => 'Occasional emails about services', 'enabled' => false],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function support(): array
    {
        return [
            'tickets' => [
                ['reference' => 'TKT-2208', 'subject' => 'Question about the extra charge on my faucet job', 'meta' => '#TKT-2208 · Booking #GAH-10421 · Billing', 'preview' => 'Support: “The shut-off valve was approved in the app at 10:02 AM…”', 'status' => 'Awaiting your reply', 'tone' => 'blue', 'time' => '10 min ago'],
                ['reference' => 'TKT-2201', 'subject' => 'Need to reschedule deep cleaning', 'meta' => '#TKT-2201 · Booking #GAH-10477 · Scheduling', 'preview' => 'You: “Can we move it to Sunday morning instead?”', 'status' => 'Open', 'tone' => 'amber', 'time' => 'Yesterday'],
                ['reference' => 'TKT-2154', 'subject' => 'Deposit refund for cancelled booking', 'meta' => '#TKT-2154 · Booking #GAH-10311 · Payments', 'preview' => 'Support: “Your $39.00 refund has been issued.”', 'status' => 'Closed', 'tone' => 'slate', 'time' => 'Nov 10'],
            ],
            'bookingOptions' => [['GAH-10482', '#GAH-10482 · Leak repair'], ['GAH-10469', '#GAH-10469 · TV mounting'], ['', 'No specific booking']],
            'topics' => ['quote' => 'Quote or pricing', 'payments' => 'Payments & refunds', 'scheduling' => 'Scheduling', 'work' => 'Issue with the work', 'account' => 'Account'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function ticket(string $reference): array
    {
        return [
            'ticket' => [
                'reference' => $reference, 'subject' => 'Question about the extra charge on my faucet job',
                'opened' => 'Opened today at 11:42 AM', 'opened_short' => 'Dec 1, 11:42 AM',
                'status' => ['Awaiting your reply', 'blue'], 'topic' => 'Billing', 'booking' => 'GAH-10421', 'is_closed' => false,
                'entries' => [
                    ['type' => 'mine', 'text' => "Hi, my invoice shows a \$42 shut-off valve. I don't remember agreeing to that. Can you check?", 'meta' => 'You · 11:42 AM'],
                    ['type' => 'agent', 'text' => 'Hi Jordan, thanks for reaching out. The shut-off valve was requested by Marcus as an additional charge and approved in your account at 10:02 AM. The old valve was seized and couldn\'t be reused. If that wasn\'t you, let us know and we\'ll look into it right away.', 'meta' => 'Priya · Grab A Hand Support · 11:58 AM'],
                    ['type' => 'event', 'text' => 'Additional charge approved · Shut-off valve replacement · $42.00 · Dec 1, 10:02 AM', 'meta' => null],
                ],
            ],
        ];
    }
}
