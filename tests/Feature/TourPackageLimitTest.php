<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\TourPackage;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TourPackageLimitTest extends TestCase
{
    use RefreshDatabase;

    private function createDestination(): Destination
    {
        return Destination::create([
            'name' => 'Sri Lanka',
            'slug' => 'sri-lanka',
            'type' => 'inbound',
            'is_active' => true,
        ]);
    }

    private function seedPackages(Destination $destination, int $activeCount, int $inactiveCount): void
    {
        $index = 1;

        for ($i = 0; $i < $activeCount; $i++) {
            TourPackage::create([
                'destination_id' => $destination->id,
                'title' => "Active Package {$index}",
                'slug' => "active-package-{$index}",
                'category' => 'srilanka-inbound',
                'duration_days' => 5,
                'duration_nights' => 4,
                'is_active' => true,
            ]);
            $index++;
        }

        for ($i = 0; $i < $inactiveCount; $i++) {
            TourPackage::create([
                'destination_id' => $destination->id,
                'title' => "Draft Package {$index}",
                'slug' => "draft-package-{$index}",
                'category' => 'global-outbound',
                'duration_days' => 3,
                'duration_nights' => 2,
                'is_active' => false,
            ]);
            $index++;
        }
    }

    public function test_default_max_tour_packages_limit_is_35(): void
    {
        $this->assertSame(35, config('app.max_tour_packages'));
    }

    public function test_allows_creating_up_to_35_packages_and_blocks_36th_counting_active_and_inactive(): void
    {
        $admin = User::factory()->create();
        $destination = $this->createDestination();

        // 20 active + 14 inactive = 34 total packages
        $this->seedPackages($destination, 20, 14);
        $this->assertSame(34, TourPackage::count());

        // 35th package should succeed
        $response35 = $this->actingAs($admin)->post(route('admin.packages.store'), [
            'destination_id' => $destination->id,
            'title' => 'Package Number 35',
            'category' => 'srilanka-inbound',
            'duration_days' => 5,
            'is_active' => true,
        ]);

        $response35->assertSessionHasNoErrors();
        $this->assertSame(35, TourPackage::count());

        // 36th package must be blocked
        $response36 = $this->actingAs($admin)->post(route('admin.packages.store'), [
            'destination_id' => $destination->id,
            'title' => 'Package Number 36',
            'category' => 'srilanka-inbound',
            'duration_days' => 5,
            'is_active' => false,
        ]);

        $response36->assertSessionHasErrors('limit');
        $this->assertSame(35, TourPackage::count());
        $this->assertDatabaseMissing('tour_packages', ['title' => 'Package Number 36']);
    }

    public function test_cannot_bypass_limit_with_nonexistent_package_id(): void
    {
        $admin = User::factory()->create();
        $destination = $this->createDestination();
        $this->seedPackages($destination, 35, 0);

        $response = $this->actingAs($admin)->post(route('admin.packages.store'), [
            'id' => 999999,
            'destination_id' => $destination->id,
            'title' => 'Bypass Attempt',
            'category' => 'srilanka-inbound',
            'duration_days' => 4,
        ]);

        $response->assertSessionHasErrors('id');
        $this->assertSame(35, TourPackage::count());
    }

    public function test_editing_existing_package_and_itineraries_still_works_at_limit(): void
    {
        $admin = User::factory()->create();
        $destination = $this->createDestination();
        $this->seedPackages($destination, 25, 10);

        $existing = TourPackage::first();

        $response = $this->actingAs($admin)->post(route('admin.packages.store'), [
            'id' => $existing->id,
            'destination_id' => $destination->id,
            'title' => 'Updated Package Title',
            'category' => 'srilanka-inbound',
            'is_active' => false,
            'days' => [
                ['day_number' => 1, 'title' => 'Arrival', 'description' => 'Airport pickup'],
                ['day_number' => 2, 'title' => 'City Tour', 'description' => 'Sightseeing'],
            ],
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertSame(35, TourPackage::count());
        $existing->refresh();
        $this->assertSame('Updated Package Title', $existing->title);
        $this->assertFalse($existing->is_active);
        $this->assertSame(2, $existing->itineraryDays()->count());
    }

    public function test_deleting_a_package_allows_creating_a_new_one_again(): void
    {
        $admin = User::factory()->create();
        $destination = $this->createDestination();
        $this->seedPackages($destination, 35, 0);

        $toDelete = TourPackage::first();
        $this->actingAs($admin)->delete(route('admin.packages.destroy', $toDelete));
        $this->assertSame(34, TourPackage::count());

        $response = $this->actingAs($admin)->post(route('admin.packages.store'), [
            'destination_id' => $destination->id,
            'title' => 'Replacement Package',
            'category' => 'global-outbound',
            'duration_days' => 6,
            'is_active' => true,
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertSame(35, TourPackage::count());
        $this->assertDatabaseHas('tour_packages', ['title' => 'Replacement Package']);
    }

    public function test_admin_pages_receive_max_packages_prop(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.packages.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Backend/Pages/Packages/Index', false)
                ->where('maxPackages', 35)
            );

        $this->actingAs($admin)
            ->get(route('admin.destinations.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Backend/Pages/Destinations/Index', false)
                ->where('maxPackages', 35)
            );
    }

    public function test_guest_cannot_create_tour_packages(): void
    {
        $destination = $this->createDestination();

        $this->post(route('admin.packages.store'), [
            'destination_id' => $destination->id,
            'title' => 'Unauthorized Package',
            'category' => 'srilanka-inbound',
            'duration_days' => 3,
        ])->assertRedirect(route('login'));

        $this->assertSame(0, TourPackage::count());
    }

    public function test_public_and_admin_pages_render_without_errors(): void
    {
        $admin = User::factory()->create();
        $destination = $this->createDestination();
        $this->seedPackages($destination, 1, 0);
        $package = TourPackage::first();

        foreach (['/', '/srilanka', '/destinations', '/services', '/contact', "/tours/{$package->slug}"] as $url) {
            $this->get($url)->assertStatus(200);
        }

        foreach (['/dashboard', '/admin/destinations', '/admin/packages', '/admin/itineraries', '/admin/bookings', '/admin/testimonials', '/admin/contact'] as $url) {
            $this->actingAs($admin)->get($url)->assertStatus(200);
        }
    }

    public function test_database_seeder_only_inserts_new_admin_without_modifying_existing_records(): void
    {
        $existingUser = User::factory()->create([
            'name' => 'Existing Admin',
            'email' => 'existing@worldine.com',
            'password' => Hash::make('keep-me-secret'),
        ]);
        $destination = $this->createDestination();
        $this->seedPackages($destination, 2, 1);

        // Run seeder first time
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(2, User::count());
        $this->assertSame(3, TourPackage::count());
        $this->assertSame(1, Destination::count());

        $newAdmin = User::where('email', 'naveen.de@hoomansdigital.com')->first();
        $this->assertNotNull($newAdmin);
        $this->assertSame('Hoomans', $newAdmin->name);
        $this->assertNotNull($newAdmin->email_verified_at);
        $this->assertTrue(Hash::check('password@123', $newAdmin->password));

        // Modify new admin's name/password and re-run seeder to confirm idempotency
        $newAdmin->update(['name' => 'Hoomans Renamed']);
        $this->seed(DatabaseSeeder::class);

        $newAdmin->refresh();
        $existingUser->refresh();
        $this->assertSame('Hoomans Renamed', $newAdmin->name);
        $this->assertSame('Existing Admin', $existingUser->name);
        $this->assertTrue(Hash::check('keep-me-secret', $existingUser->password));
        $this->assertSame(2, User::count());
    }

    public function test_duplicate_package_titles_generate_unique_slugs_without_errors(): void
    {
        $admin = User::factory()->create();
        $destination = $this->createDestination();

        // Create two packages with the exact same title
        $this->actingAs($admin)->post(route('admin.packages.store'), [
            'destination_id' => $destination->id,
            'title' => 'Classic Heritage Tour',
            'category' => 'srilanka-inbound',
            'duration_days' => 5,
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->post(route('admin.packages.store'), [
            'destination_id' => $destination->id,
            'title' => 'Classic Heritage Tour',
            'category' => 'srilanka-inbound',
            'duration_days' => 7,
        ])->assertSessionHasNoErrors();

        $slugs = TourPackage::orderBy('id')->pluck('slug')->all();
        $this->assertSame(['classic-heritage-tour', 'classic-heritage-tour-2'], $slugs);

        // Re-saving the first package with the same title keeps its original slug
        $first = TourPackage::orderBy('id')->first();
        $this->actingAs($admin)->post(route('admin.packages.store'), [
            'id' => $first->id,
            'destination_id' => $destination->id,
            'title' => 'Classic Heritage Tour',
            'category' => 'srilanka-inbound',
            'duration_days' => 6,
        ])->assertSessionHasNoErrors();

        $this->assertSame('classic-heritage-tour', $first->fresh()->slug);
    }

    public function test_duplicate_destination_names_generate_unique_slugs_without_errors(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->post(route('admin.destinations.store'), [
            'name' => 'Japan',
            'type' => 'outbound',
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->post(route('admin.destinations.store'), [
            'name' => 'Japan',
            'type' => 'outbound',
        ])->assertSessionHasNoErrors();

        $slugs = Destination::orderBy('id')->pluck('slug')->all();
        $this->assertSame(['japan', 'japan-2'], $slugs);

        $first = Destination::orderBy('id')->first();
        $this->actingAs($admin)->put(route('admin.destinations.update', $first), [
            'name' => 'Japan',
            'type' => 'outbound',
        ])->assertSessionHasNoErrors();

        $this->assertSame('japan', $first->fresh()->slug);
    }
}
