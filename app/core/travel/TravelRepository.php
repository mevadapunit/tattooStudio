<?php

namespace App\core\travel;

use App\Models\TravelDestination;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class TravelRepository implements TravelInterface
{
    public function getAllTravelDestinations($request)
    {
        $query = TravelDestination::with('artist')
            ->orderBy('start_date', 'desc');

        if (Auth::guard('admins')->check()) {
            // Admins see all
        } elseif (Auth::guard('sales')->check()) {
            $query->whereHas('artist', function($q) {
                $q->where('created_by', Auth::guard('sales')->id());
            });
        } else {
            $query->where('artist_id', Auth::guard('artists')->id());
        }

        if ($request->has('search') && $request->search) {
            $query->where(function($q) use ($request) {
                $q->where('destination_name', 'like', '%' . $request->search . '%')
                  ->orWhere('city', 'like', '%' . $request->search . '%')
                  ->orWhere('country', 'like', '%' . $request->search . '%');
            });
        }
        $query->orderBy('id', 'desc');
        return $query->paginate(10);
    }
    public function getAllTravelDestinations_search_filter($request)
    {
        $perPage = $request->get('per_page', 10); // Allow custom per_page

        $query = TravelDestination::with('artist')
            ->orderBy('start_date', 'desc');

        // Apply artist filtering based on user role
        if (Auth::guard('admins')->check()) {
            // Admins see all
        } elseif (Auth::guard('sales')->check()) {
            $query->whereHas('artist', function($q) {
                $q->where('created_by', Auth::guard('sales')->id());
            });
        } else {
            $query->where('artist_id', Auth::guard('artists')->id());
        }

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('destination_name', 'like', "%{$search}%")
                ->orWhere('city', 'like', "%{$search}%")
                ->orWhere('country', 'like', "%{$search}%")
                ->orWhereHas('artist', function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%");
                });
            });
        }

        // Return paginated results
        return $query->paginate($perPage)->appends($request->query());
    }

    public function getTravelDestinationsByArtist($artistId)
    {
        return TravelDestination::where('artist_id', $artistId)
            ->orderBy('start_date', 'desc')
            ->get();
    }

    public function storeTravelDestination(array $data)
    {
        return TravelDestination::create($data);
    }

    public function getSingleTravelDestination($id)
    {
        return TravelDestination::findOrFail($id);
    }

    public function updateTravelDestination($id, array $data)
    {
        $travel = TravelDestination::findOrFail($id);
        $travel->update($data);
        return $travel;
    }

    public function deleteTravelDestination($id)
    {
        return TravelDestination::findOrFail($id)->delete();
    }

    public function getActiveTravelDestinations($artistId)
    {
        return TravelDestination::where('artist_id', $artistId)
            ->where('show_on_profile', true)
            //->where('start_date', '<=', now()->toDateString())
            ->where(function($query) {
                $query->whereNull('show_on_date')
                    ->orWhere('show_on_date', '<=', now('America/Los_Angeles')->toDateString());
            })
            ->where('end_date', '>=', now('America/Los_Angeles')->toDateString())
            ->orderBy('start_date')
            ->get();

    }
    public function getTravelingArtists($request)
    {
        $query = TravelDestination::with(['artist' => function($q) {
            $q->select('id', 'name', 'username', 'profile_image');
        }])
        ->orderBy('city', 'asc');

        // Apply filters
        if ($request->has('year') && $request->year) {
            $query->whereYear('start_date', $request->year);
        }

        if ($request->has('month') && $request->month) {
            $query->whereMonth('start_date', $request->month);
        }

        if ($request->has('state') && $request->state) {
            $query->where('state', $request->state);
        }

        // Pagination (12 per page to match your profile-list)
        $perPage = $request->get('per_page', 12);
        return $query->paginate($perPage);
    }
}