<?php

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Enums\ServiceRequestStatus;
use App\Models\Notification;
use App\Models\ServiceCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerNotificationsPageTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->customer = User::factory()->create();
    }

    private function notify(User $user, NotificationType $type, string $title, array $data = [], bool $read = false): Notification
    {
        return Notification::create([
            'user_id' => $user->id, 'type' => $type, 'title' => $title, 'body' => $title.' body',
            'data' => $data, 'read_at' => $read ? now() : null, 'sent_at' => now(),
        ]);
    }

    private function booking(string $number, User $owner): ServiceRequest
    {
        $category = ServiceCategory::firstOrCreate(['slug' => 'plumbing'], ['name' => 'Plumbing', 'is_active' => true]);

        return ServiceRequest::create([
            'request_number' => $number, 'customer_id' => $owner->id, 'service_category_id' => $category->id, 'request_type' => 'broadcast',
            'description' => 'Leak', 'address_line' => '1 Main St', 'latitude' => 1, 'longitude' => 1,
            'preferred_date' => now()->addDays(3)->toDateString(), 'status' => ServiceRequestStatus::Submitted,
        ]);
    }

    public function test_lists_the_customers_notifications_newest_first(): void
    {
        $this->notify($this->customer, NotificationType::Promotional, 'Spring cleaning week', [], true);
        $this->notify($this->customer, NotificationType::Booking, 'Pro assigned');
        $this->notify(User::factory()->create(), NotificationType::Booking, 'Someone else’s update');

        $this->actingAs($this->customer)->get('/notifications')
            ->assertOk()
            ->assertSee('You have 1 unread update.')
            ->assertSee('Mark all as read')
            ->assertSeeInOrder(['Pro assigned', 'Spring cleaning week'])
            ->assertDontSee('Someone else’s update');

        $this->get('/notifications?filter=unread')->assertSee('Pro assigned')->assertDontSee('Spring cleaning week');
    }

    public function test_empty_states(): void
    {
        $this->actingAs($this->customer)->get('/notifications')->assertSee('No notifications yet');
        $this->get('/notifications?filter=unread')->assertSee('You&#039;re all caught up', false);
    }

    public function test_opening_a_booking_update_marks_it_read_and_opens_the_booking(): void
    {
        $this->booking('SR-MINE-1', $this->customer);
        $notification = $this->notify($this->customer, NotificationType::Booking, 'Pro assigned', ['booking_id' => 'SR-MINE-1', 'screen' => 'booking_details']);

        $this->actingAs($this->customer)->get('/notifications/'.$notification->id)
            ->assertRedirect(route('customer.bookings.show', 'SR-MINE-1'));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_a_message_opens_its_booking_and_a_promotion_opens_home(): void
    {
        $this->booking('SR-MINE-2', $this->customer);
        $message = $this->notify($this->customer, NotificationType::Message, 'Marcus', ['booking_id' => 'SR-MINE-2', 'screen' => 'chat']);
        $promo = $this->notify($this->customer, NotificationType::Promotional, 'Offer', ['screen' => 'home']);

        $this->actingAs($this->customer)->get('/notifications/'.$message->id)->assertRedirect(route('customer.bookings.show', 'SR-MINE-2'));
        $this->get('/notifications/'.$promo->id)->assertRedirect(route('customer.home'));
    }

    public function test_a_booking_that_is_not_theirs_falls_back_to_the_list(): void
    {
        $this->booking('SR-THEIRS', User::factory()->create());
        $notification = $this->notify($this->customer, NotificationType::Booking, 'Odd', ['booking_id' => 'SR-THEIRS', 'screen' => 'booking_details']);

        $this->actingAs($this->customer)->get('/notifications/'.$notification->id)->assertRedirect(route('customer.bookings.index'));
    }

    public function test_cannot_open_someone_elses_notification(): void
    {
        $theirs = $this->notify(User::factory()->create(), NotificationType::Booking, 'Private');

        $this->actingAs($this->customer)->get('/notifications/'.$theirs->id)->assertNotFound();
        $this->assertNull($theirs->fresh()->read_at);
    }

    public function test_mark_all_as_read_only_touches_the_customers_own(): void
    {
        $this->notify($this->customer, NotificationType::Booking, 'One');
        $this->notify($this->customer, NotificationType::Booking, 'Two');
        $theirs = $this->notify(User::factory()->create(), NotificationType::Booking, 'Theirs');

        $this->actingAs($this->customer)->post('/notifications/read-all')->assertSessionHas('status', 'All notifications marked as read.');

        $this->assertSame(0, Notification::where('user_id', $this->customer->id)->whereNull('read_at')->count());
        $this->assertNull($theirs->fresh()->read_at);
        $this->get('/notifications')->assertSee('No unread updates.')->assertDontSee('Mark all as read');
    }

    public function test_header_bell_shows_the_unread_count(): void
    {
        $this->notify($this->customer, NotificationType::Booking, 'One');

        $this->actingAs($this->customer)->get('/notifications')->assertSee('Notifications, 1 unread');
    }
}
