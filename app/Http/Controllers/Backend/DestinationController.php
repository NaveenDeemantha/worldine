<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use App\Models\TourPackage;
use App\Models\PackageItineraryDay;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class DestinationController extends Controller
{
    /**
     * Display Dedicated Admin Destinations & Carousel Management
     */
    public function index(): Response
    {
        $destinations = Destination::with(['packages'])->orderBy('name', 'asc')->get();
        $packages = TourPackage::with(['destination', 'itineraryDays'])->orderBy('sort_order')->get();

        return Inertia::render('Backend/Pages/Destinations/Index', [
            'destinations' => $destinations,
            'packages' => $packages,
            'maxPackages' => (int) config('app.max_tour_packages', 35),
        ]);
    }

    /**
     * Display Dedicated Tour Packages Management Page
     */
    public function indexPackages(): Response
    {
        $destinations = Destination::orderBy('name', 'asc')->get();
        $packages = TourPackage::with(['destination', 'itineraryDays'])->orderBy('sort_order')->get();

        return Inertia::render('Backend/Pages/Packages/Index', [
            'destinations' => $destinations,
            'packages' => $packages,
            'maxPackages' => (int) config('app.max_tour_packages', 35),
        ]);
    }

    /**
     * Display Dedicated Day-by-Day Itineraries Builder Page
     */
    public function indexItineraries(): Response
    {
        $packages = TourPackage::with(['destination', 'itineraryDays'])->orderBy('sort_order')->get();

        return Inertia::render('Backend/Pages/Itineraries/Index', [
            'packages' => $packages,
        ]);
    }

    /**
     * Display Dedicated Customer Bookings & Inquiry Leads Page
     */
    public function indexBookings(): Response
    {
        $bookings = \App\Models\Inquiry::latest()->get()->map(function ($inq) {
            return [
                'id' => $inq->reference_id,
                'db_id' => $inq->id,
                'type' => $inq->type === 'package_inquiry' ? 'Tour Package Booking' : 'Contact Form Lead',
                'customer_name' => $inq->customer_name,
                'email' => $inq->email,
                'phone' => $inq->phone,
                'package_title' => $inq->package_title ?: ($inq->destination_name ?: 'General Inquiry'),
                'inquiry_type' => $inq->inquiry_type ?: 'General Lead',
                'travel_date' => $inq->travel_date ?: 'Flexible',
                'guests' => $inq->guests,
                'message' => $inq->message,
                'status' => $inq->status,
                'created_at' => $inq->created_at ? $inq->created_at->diffForHumans() : 'Recent',
            ];
        });

        return Inertia::render('Backend/Pages/Bookings/Index', [
            'bookings' => $bookings,
        ]);
    }

    /**
     * Delete an Inquiry / Booking Lead
     */
    public function destroyInquiry(\App\Models\Inquiry $inquiry)
    {
        $inquiry->delete();
        return redirect()->back()->with('success', 'Inquiry lead deleted successfully!');
    }

    /**
     * Bulk Delete Inquiries / Booking Leads
     */
    public function bulkDestroyInquiries(Request $request)
    {
        $ids = $request->input('ids', []);
        if (!empty($ids) && is_array($ids)) {
            \App\Models\Inquiry::whereIn('id', $ids)->delete();
            return redirect()->back()->with('success', count($ids) . ' leads deleted successfully!');
        }
        return redirect()->back()->with('error', 'No leads selected for deletion.');
    }

    /**
     * Store a newly created Destination
     */
    public function storeDestination(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:inbound,outbound',
            'subtitle' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'image' => 'nullable',
            'badge' => 'nullable|string|max:255',
            'is_glimpse' => 'boolean',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = \App\Services\ImageOptimizerService::storeOptimized(
                $request->file('image'),
                'images/destinations',
                $validated['name']
            );
        }

        $validated['slug'] = $this->generateUniqueSlug(
            Destination::class,
            $validated['name'],
            null,
            'destination'
        );

        Destination::create($validated);

        return redirect()->back()->with('success', 'Destination created successfully!');
    }

    /**
     * Update an existing Destination
     */
    public function updateDestination(Request $request, Destination $destination)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:inbound,outbound',
            'subtitle' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'image' => 'nullable',
            'badge' => 'nullable|string|max:255',
            'is_glimpse' => 'boolean',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = \App\Services\ImageOptimizerService::storeOptimized(
                $request->file('image'),
                'images/destinations',
                $validated['name']
            );
        }

        $validated['slug'] = $this->generateUniqueSlug(
            Destination::class,
            $validated['name'],
            $destination->id,
            'destination'
        );

        $destination->update($validated);

        return redirect()->back()->with('success', 'Destination updated successfully!');
    }

    /**
     * Delete a Destination
     */
    public function destroyDestination(Destination $destination)
    {
        $destination->delete();
        return redirect()->back()->with('success', 'Destination deleted successfully!');
    }

    /**
     * Store or Update a Tour Package with Itinerary Days
     */
    public function storePackage(Request $request)
    {
        $isUpdate = $request->filled('id');

        if (!$isUpdate) {
            $maxPackages = (int) config('app.max_tour_packages', 35);
            if (TourPackage::count() >= $maxPackages) {
                return redirect()->back()->withErrors([
                    'limit' => "Maximum limit of {$maxPackages} tour packages reached. Please delete an existing package before creating a new one.",
                ]);
            }
        }

        $validated = $request->validate([
            'id' => 'nullable|exists:tour_packages,id',
            'destination_id' => $isUpdate ? 'nullable|exists:destinations,id' : 'required|exists:destinations,id',
            'title' => $isUpdate ? 'nullable|string|max:255' : 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'category' => $isUpdate ? 'nullable|string' : 'required|string',
            'price' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|in:USD,LKR,usd,lkr',
            'duration_days' => 'nullable|integer|min:1',
            'duration_nights' => 'nullable|integer|min:0',
            'badge' => 'nullable|string|max:255',
            'main_image' => 'nullable',
            'overview' => 'nullable|string',
            'inclusions' => 'nullable|array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'days' => 'nullable|array',
            'days.*.day_number' => 'required|integer',
            'days.*.title' => 'required|string|max:255',
            'days.*.description' => 'nullable|string',
            'days.*.image' => 'nullable',
            'days.*.image_file' => 'nullable',
            'days.*.accommodation' => 'nullable|string',
            'days.*.meals' => 'nullable|string',
        ]);

        if (isset($validated['currency'])) {
            $validated['currency'] = strtoupper($validated['currency']);
        } elseif (!$isUpdate) {
            $validated['currency'] = 'USD';
        }

        if ($request->hasFile('main_image')) {
            $validated['main_image'] = \App\Services\ImageOptimizerService::storeOptimized(
                $request->file('main_image'),
                'images/packages',
                $validated['title'] ?? 'package'
            );
        } elseif (isset($validated['main_image']) && is_string($validated['main_image']) && $validated['main_image'] === '[object File]') {
            unset($validated['main_image']);
        }

        $days = $validated['days'] ?? [];
        unset($validated['days']);

        if (!empty($validated['id'])) {
            $package = TourPackage::findOrFail($validated['id']);
            
            $updateData = array_filter($validated, function ($val) {
                return $val !== null;
            });

            if (isset($days) && count($days) > 0) {
                $updateData['duration_days'] = count($days);
                $updateData['duration_nights'] = max(0, count($days) - 1);
            } elseif (isset($updateData['duration_days'])) {
                $updateData['duration_nights'] = max(0, (int)$updateData['duration_days'] - 1);
            }

            if (!empty($updateData['title'])) {
                $updateData['slug'] = $this->generateUniqueSlug(
                    TourPackage::class,
                    $updateData['title'],
                    $package->id,
                    'package'
                );
            }

            $package->update($updateData);
        } else {
            $validated['slug'] = $this->generateUniqueSlug(
                TourPackage::class,
                $validated['title'],
                null,
                'package'
            );
            if (isset($days) && count($days) > 0) {
                $validated['duration_days'] = count($days);
                $validated['duration_nights'] = max(0, count($days) - 1);
            } else {
                $daysCount = $validated['duration_days'] ?? 1;
                $validated['duration_nights'] = max(0, (int)$daysCount - 1);
            }
            $package = TourPackage::create($validated);
        }

        // Sync itinerary days if provided
        if ($request->has('days')) {
            $package->itineraryDays()->delete();
            foreach ($days as $index => $dayData) {
                $dayImage = $dayData['image'] ?? null;
                
                if ($request->hasFile("days.{$index}.image_file")) {
                    $dayImage = \App\Services\ImageOptimizerService::storeOptimized(
                        $request->file("days.{$index}.image_file"),
                        'images/packages',
                        "day_" . ($index + 1) . '_' . ($package->title ?? 'tour')
                    );
                } elseif ($request->hasFile("days.{$index}.image")) {
                    $dayImage = \App\Services\ImageOptimizerService::storeOptimized(
                        $request->file("days.{$index}.image"),
                        'images/packages',
                        "day_" . ($index + 1) . '_' . ($package->title ?? 'tour')
                    );
                } elseif (is_string($dayImage) && $dayImage === '[object File]') {
                    $dayImage = null;
                }

                $package->itineraryDays()->create([
                    'day_number' => $dayData['day_number'],
                    'title' => $dayData['title'],
                    'description' => $dayData['description'] ?? null,
                    'image' => $dayImage,
                    'accommodation' => !empty($dayData['accommodation']) ? $dayData['accommodation'] : null,
                    'meals' => !empty($dayData['meals']) ? $dayData['meals'] : null,
                ]);
            }
        }

        return redirect()->back()->with('success', 'Tour Package saved successfully!');
    }

    /**
     * Delete a Tour Package
     */
    public function destroyPackage(TourPackage $package)
    {
        $package->delete();
        return redirect()->back()->with('success', 'Tour Package deleted successfully!');
    }

    /**
     * Generate a unique URL slug for the given model table.
     */
    private function generateUniqueSlug(string $modelClass, string $source, ?int $ignoreId = null, string $fallbackPrefix = 'item'): string
    {
        $baseSlug = Str::slug($source) ?: ($fallbackPrefix . '-' . time());
        $slug = $baseSlug;
        $counter = 2;

        while (
            $modelClass::where('slug', $slug)
                ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
