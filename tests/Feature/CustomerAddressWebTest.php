<?php

namespace Tests\Feature;

use App\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CustomerAddressWebTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->customer = User::factory()->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function addressInput(array $overrides = []): array
    {
        return $overrides + [
            'label' => 'Home',
            'address_line' => '24 Maple Ave, Springfield, IL 62704, USA',
            'latitude' => 39.78,
            'longitude' => -89.65,
            'house_no' => 'Apt 3B',
            'landmark' => 'Opposite the park',
        ];
    }

    private function address(User $owner, bool $isDefault = false, string $line = '1 Main St'): CustomerAddress
    {
        return CustomerAddress::create([
            'user_id' => $owner->id, 'label' => 'Work', 'address_line' => $line, 'latitude' => 1, 'longitude' => 1, 'is_default' => $isDefault,
        ]);
    }

    public function test_addresses_page_lists_only_the_customers_addresses(): void
    {
        $this->address($this->customer, true, '1 Main St');
        $this->address(User::factory()->create(), true, 'Somebody else’s street');

        $this->actingAs($this->customer)->get('/account/addresses')
            ->assertOk()
            ->assertSee('1 Main St')
            ->assertDontSee('Somebody else’s street')
            ->assertSee('Add a new address');
    }

    public function test_map_picker_opens_on_the_default_saved_address(): void
    {
        CustomerAddress::create([
            'user_id' => $this->customer->id, 'label' => 'Home', 'address_line' => '24 Maple Ave', 'latitude' => 39.78, 'longitude' => -89.65, 'is_default' => true,
        ]);

        $this->actingAs($this->customer)->get('/account/addresses')
            ->assertOk()
            ->assertSee('Choose address from map')
            ->assertSee('\u0022lat\u0022:39.78', false)
            ->assertSee('\u0022lng\u0022:-89.65', false);
    }

    public function test_map_picker_falls_back_to_the_configured_area_without_saved_addresses(): void
    {
        config(['services.google.map_default_center' => ['lat' => 12.5, 'lng' => 77.25, 'zoom' => 5]]);

        $this->actingAs($this->customer)->get('/account/addresses')
            ->assertOk()
            ->assertSee('\u0022center\u0022:{\u0022lat\u0022:12.5,\u0022lng\u0022:77.25,\u0022zoom\u0022:5}', false);
    }

    public function test_empty_address_book_says_so(): void
    {
        $this->actingAs($this->customer)->get('/account/addresses')->assertSee('No saved addresses yet');
    }

    public function test_first_address_becomes_the_default(): void
    {
        $this->actingAs($this->customer)->post('/account/addresses', $this->addressInput())
            ->assertRedirect('/account/addresses')
            ->assertSessionHas('status', 'Address saved.');

        $address = $this->customer->customerAddresses()->sole();
        $this->assertTrue($address->is_default);
        $this->assertSame('Apt 3B', $address->house_no);

        $this->get('/account/addresses')->assertSee('Apt 3B, 24 Maple Ave, Springfield, IL 62704, USA')->assertSee('Near Opposite the park');
    }

    public function test_booking_dialog_saves_over_json_and_gets_the_card_back(): void
    {
        $this->address($this->customer, true);

        $this->actingAs($this->customer)
            ->postJson('/account/addresses', $this->addressInput(['label' => 'Other', 'is_default' => true]))
            ->assertCreated()
            ->assertJsonPath('address.label', 'Other')
            ->assertJsonPath('address.line1', 'Apt 3B, 24 Maple Ave, Springfield, IL 62704, USA')
            ->assertJsonPath('address.is_default', true);

        $this->assertSame(1, $this->customer->customerAddresses()->where('is_default', true)->count());
    }

    public function test_an_address_must_be_picked_from_the_search(): void
    {
        $this->actingAs($this->customer)->postJson('/account/addresses', $this->addressInput(['latitude' => null, 'longitude' => null]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.latitude.0', 'Search for your address and pick it from the list.');
    }

    public function test_setting_a_default_and_deleting_the_default_promotes_another(): void
    {
        $first = $this->address($this->customer, true, 'First');
        $second = $this->address($this->customer, false, 'Second');

        $this->actingAs($this->customer)->post("/account/addresses/{$second->id}/default")->assertSessionHas('status', 'Default address updated.');
        $this->assertTrue($second->fresh()->is_default);
        $this->assertFalse($first->fresh()->is_default);

        $this->delete("/account/addresses/{$second->id}")->assertSessionHas('status', 'Address deleted.');
        $this->assertSoftDeleted($second);
        $this->assertTrue($first->fresh()->is_default);
    }

    public function test_other_customers_addresses_cannot_be_changed(): void
    {
        $theirs = $this->address(User::factory()->create(), true);

        $this->actingAs($this->customer)->delete("/account/addresses/{$theirs->id}")->assertNotFound();
        $this->post("/account/addresses/{$theirs->id}/default")->assertNotFound();
        $this->assertModelExists($theirs);
    }

    public function test_address_search_proxies_google_places(): void
    {
        Http::fake([
            'places.googleapis.com/v1/places:autocomplete' => Http::response(['suggestions' => [[
                'placePrediction' => [
                    'placeId' => 'place-1',
                    'text' => ['text' => '24 Maple Ave, Springfield, IL, USA'],
                    'structuredFormat' => ['mainText' => ['text' => '24 Maple Ave'], 'secondaryText' => ['text' => 'Springfield, IL, USA']],
                ],
            ]]]),
            'places.googleapis.com/v1/places/place-1' => Http::response([
                'formattedAddress' => '24 Maple Ave, Springfield, IL 62704, USA',
                'location' => ['latitude' => 39.78, 'longitude' => -89.65],
            ]),
            'maps.googleapis.com/maps/api/geocode/json*' => Http::response(['results' => [[
                'formatted_address' => '10 Elm St, Springfield, IL, USA',
                'geometry' => ['location' => ['lat' => 39.7, 'lng' => -89.6]],
            ]]]),
        ]);

        $this->actingAs($this->customer)->getJson('/account/places/autocomplete?query=24 Maple')
            ->assertOk()
            ->assertJsonPath('0.place_id', 'place-1')
            ->assertJsonPath('0.main_text', '24 Maple Ave');

        $this->getJson('/account/places/details?place_id=place-1')
            ->assertOk()
            ->assertJsonPath('formatted_address', '24 Maple Ave, Springfield, IL 62704, USA')
            ->assertJsonPath('lat', 39.78);

        // Current location keeps the device's exact point.
        $this->getJson('/account/places/reverse?lat=39.7012&lng=-89.6034')
            ->assertOk()
            ->assertJsonPath('formatted_address', '10 Elm St, Springfield, IL, USA')
            ->assertJsonPath('lat', 39.7012);
    }

    public function test_address_search_needs_a_signed_in_customer(): void
    {
        $this->getJson('/account/places/autocomplete?query=24 Maple')->assertRedirect('/login');
    }
}
