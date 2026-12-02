<?php

namespace App\core\carousel;

use App\Models\Carousel;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Illuminate\Support\Facades\Storage;

class CarouselRepository implements CarouselInterface
{

    public function getAllBanners($request, $perPage = 10)
    {
        if (auth()->guard('artists')->check()) {
            return Carousel::where('user_id', auth()->guard('artists')->id())
                ->with('artist')
                ->orderByDesc('id')
                ->paginate($perPage);
        }

        $searchCustomer = trim($request->search_customer ?? '');
        $query = Carousel::with('artist')->orderByDesc('id');

        if ($searchCustomer !== '') {
            $query->whereHas('artist', function ($q) use ($searchCustomer) {
                $q->where('username', 'like', "%{$searchCustomer}%")
                    ->orWhere('name', 'like', "%{$searchCustomer}%")
                    ->orWhere('email', 'like', "%{$searchCustomer}%");
            });
        }

        return $query->paginate($perPage);
    }

    public function getArtistBanners($request = null, $perPage = 10)
    {
        $salespersonId = Auth::guard('sales')->id();
        $artists = User::where('created_by', $salespersonId)->pluck('id');

        $query = Carousel::whereIn('user_id', $artists)
            ->with('artist')
            ->orderByDesc('id');

        if ($request && !empty($request->search_customer)) {
            $searchCustomer = trim($request->search_customer);
            $query->whereHas('artist', function ($q) use ($searchCustomer) {
                $q->where('username', 'like', "%{$searchCustomer}%")
                    ->orWhere('name', 'like', "%{$searchCustomer}%")
                    ->orWhere('email', 'like', "%{$searchCustomer}%");
            });
        }

        return $query->paginate($perPage);
    }
    /**
     * Store a new carousel banner
     */

    public function storeBannerImage($data)
    {
        // Check if 'carousel' exists and is an uploaded file
        if (isset($data['carousel']) && $data['carousel'] != null) {
            $imageFile = $data['carousel'];
            if ($imageFile->isValid()) {
                // Create image manager
                $manager = new ImageManager(new Driver());

                // Read image
                $image = $manager->read($imageFile);

                // Create a unique filename
                $filename = time() . rand(0000, 9999) . "." . $imageFile->getClientOriginalExtension();

                // Ensure storage directory exists
                $directory = public_path('storage/Carousel');
                if (!file_exists($directory)) {
                    mkdir($directory, 0777, true);
                }

                // Save image at 60% quality
                $path = $directory . '/' . $filename;
                $image->save($path, 60);

                // Replace carousel in data with filename
                $data['carousel'] = $filename;
            }
        }

        // Save to DB
        return Carousel::create([
            'user_id' => $data['user_id'],
            'carousel' => $data['carousel'] ?? null,
            'description' => $data['description'] ?? null,
            'from_date' => $data['from_date'] ?? null,
            'to_date' => $data['to_date'] ?? null,
        ]);
    }

    /**
     * Update a carousel banner
     */


    public function updateBannerImage($id, $data)
    {
        // Find the existing banner by ID
        $banner = Carousel::find($id);

        if (!$banner) {
            return false; // Banner not found, return false
        }

        // Handle the new image upload if available
        if (isset($data['carousel']) && $data['carousel'] != null) {
            $imageFile = $data['carousel'];

            if (!empty($imageFile)) {
                $manager = new ImageManager(new Driver());

                // Read and resize the image
                $image = $manager->read($imageFile);

                // Create a unique filename
                $filename = time() . rand(0000, 9999) . "." . $imageFile->getClientOriginalExtension();

                // Save the image to the public directory
                $path = public_path('storage/Carousel/' . $filename);
                $image->save($path, 60); // Save image with 60% quality

                // Remove old image if it exists
                if ($banner->carousel && file_exists(public_path('storage/Carousel/' . $banner->carousel))) {
                    unlink(public_path('storage/Carousel/' . $banner->carousel));
                }

                // Update data array with new image filename
                $data['carousel'] = $filename;
            }
        }

        // Update the banner in the database
        $banner->update($data);

        return true;
    }

    /**
     * Delete a carousel banner
     */
    public function deleteBannerImage($id)
    {
        $banner = Carousel::find($id);
        if (!$banner) return false;

        if ($banner->carousel && Storage::disk('public')->exists('Carousel/' . $banner->carousel)) {
            Storage::disk('public')->delete('Carousel/' . $banner->carousel);
        }

        return $banner->delete();
    }

    /**
     * Get banner by ID
     */
    public function getBannerById($id)
    {
        return Carousel::with('artist')->find($id);
    }

    /**
     * Store uploaded image without resizing
     */
    private function storeImage($imageFile)
    {
        $filename = time() . rand(1000, 9999) . '.' . $imageFile->getClientOriginalExtension();
        $path = $imageFile->storeAs('public/Carousel', $filename); // stores in storage/app/public/Carousel
        return $filename;
    }
}
