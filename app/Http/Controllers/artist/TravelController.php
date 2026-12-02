<?php

namespace App\Http\Controllers\artist;

use App\Http\Controllers\Controller;
use App\core\travel\TravelInterface;
use App\Models\TravelDestination;
use App\Mail\TravelAnnouncementMail;
use App\Models\User;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

class TravelController extends Controller
{
    protected $travelRepository;

    public function __construct(TravelInterface $travelRepository)
    {
        $this->travelRepository = $travelRepository;
    }

    public function index(Request $request)
    {
        if ($request->ajax() || $request->has('_ajax')) {
            $query = TravelDestination::with('artist');

            // Role-based filtering
            if (Auth::guard('admins')->check()) {
                // Admin - All travels
            }
            elseif (Auth::guard('sales')->check()) {
                $salesId = Auth::guard('sales')->id();
                $artistIds = User::where('created_by', $salesId)->pluck('id');
                $query->whereIn('artist_id', $artistIds);
            }
            else {
                $query->where('artist_id', Auth::guard('artists')->id());
            }

            // Search
            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('destination_name', 'LIKE', "%{$search}%")
                    ->orWhere('city', 'LIKE', "%{$search}%")
                    ->orWhere('state', 'LIKE', "%{$search}%")
                    ->orWhereHas('artist', function($q2) use ($search) {
                        $q2->where('name', 'LIKE', "%{$search}%")
                            ->orWhere('username', 'LIKE', "%{$search}%");
                    });
                });
            }

            // Date filter
            if ($request->filled('start_date') && $request->filled('end_date')) {
                try {
                    // Input type="date" sends YYYY-MM-DD
                    $startDate = Carbon::createFromFormat('Y-m-d', $request->start_date)->format('Y-m-d');
                    $endDate = Carbon::createFromFormat('Y-m-d', $request->end_date)->format('Y-m-d');
                    $query->whereBetween('start_date', [$startDate, $endDate]); // Use start_date column
                } catch (\Throwable $e) {
                    try {
                        $startDate = Carbon::createFromFormat('m/d/Y', $request->start_date)->format('Y-m-d');
                        $endDate = Carbon::createFromFormat('m/d/Y', $request->end_date)->format('Y-m-d');
                        $query->whereBetween('start_date', [$startDate, $endDate]);
                    } catch (\Throwable $e) {
                        try {
                            $startDate = Carbon::createFromFormat('m-d-Y', $request->start_date)->format('Y-m-d');
                            $endDate = Carbon::createFromFormat('m-d-Y', $request->end_date)->format('Y-m-d');
                            $query->whereBetween('start_date', [$startDate, $endDate]);
                        } catch (\Throwable $e) {
                            // Skip date filter if all formats fail
                        }
                    }
                }
            }

            $travels = $query->orderBy('created_at', 'desc')->paginate(10);

            $html = view('artists.travel.travel_ajax_listing', ['travels' => $travels])->render();

            return response()->json([
                'success' => true,
                'html' => $html,
                'pagination' => $travels->links()->toHtml(),
                'total' => $travels->total()
            ]);
        }

        $travels = $this->travelRepository->getAllTravelDestinations($request);
        return view('artists.travel.index', compact('travels'));
    }
    public function create()
    {
        $artists = [];
        if (Auth::guard('admins')->check()) {
            $artists = User::where('type', 'artist')->get();
        } elseif (Auth::guard('sales')->check()) {
            $artists = User::where('type', 'artist')
                ->where('created_by', Auth::guard('sales')->id())
                ->get();
        } else {
            $artists = [Auth::guard('artists')->user()];
        }

        return view('artists.travel.create', compact('artists'));
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'artist_id' => 'required|exists:users,id',
                'destination_name' => 'required|string|max:255',
                'address' => 'required|string',
                'address_line_2' => 'nullable|string',
                'city' => 'required|string',
                'state' => 'required|string',
                'country' => 'required|string',
                'zip_code' => 'required|string',
                'description' => 'nullable|string',
                'start_date' => 'required|date|after_or_equal:today',
                'end_date' => 'required|date|after_or_equal:start_date',
                'show_on_date' => 'nullable|date|after_or_equal:today',
            ]);

            // SET BOOLEAN FIELDS
            $validated['send_email'] = $request->has('send_email') ? 1 : 0;
            $validated['show_on_profile'] = $request->has('show_on_profile') ? 1 : 0;

            // Custom validation for show_on_date
            if ($validated['show_on_profile'] == 1 && empty($request->show_on_date)) {
                return redirect()->back()
                    ->withErrors(['show_on_date' => 'Show on date is required when Show on Profile is checked'])
                    ->withInput();
            }

            // Set show_on_date to null if not needed
            if ($validated['show_on_profile'] == 0) {
                $validated['show_on_date'] = null;
            }

            $travel = $this->travelRepository->storeTravelDestination($validated);

            if ($request->send_email) {
                $this->broadcastEmail($travel);
            }

            return redirect()->route('travel.index')
                ->with('success', 'Travel destination created successfully!');

        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->back()
                ->withErrors($e->validator)
                ->withInput();

        } catch (\Exception $e) {
            \Log::error('Travel Store Error: ' . $e->getMessage());
            return redirect()->back()
                ->with('error', 'Something went wrong: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function edit($id)
    {
        $travelId = decrypt($id); // Decrypt the ID
        $travel = $this->travelRepository->getSingleTravelDestination($travelId);
        $artists = [];
        if (Auth::guard('admins')->check()) {
            $artists = User::where('type', 'artist')->get();
        } elseif (Auth::guard('sales')->check()) {
            $artists = User::where('type', 'artist')
                ->where('created_by', Auth::guard('sales')->id())
                ->get();
        } else {
            $artists = [Auth::guard('artists')->user()];
        }

        return view('artists.travel.edit', compact('travel', 'artists'));
    }

    public function update(Request $request, $id)
    {
        //echo "<pre>";print_r($request->all());exit;
        $travelId = decrypt($id); // Decrypt the ID

        $validated = $request->validate([
            'artist_id' => 'required|exists:users,id',
            'destination_name' => 'required|string|max:255',
            'address' => 'required|string',
            'address_line_2' => 'nullable|string',
            'city' => 'required|string',
            'state' => 'required|string',
            'country' => 'required|string',
            'zip_code' => 'required|string',
            'description' => 'nullable|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            // Only validate show_on_date if checkbox is checked
            'show_on_date' => [
                'nullable',
                function ($attribute, $value, $fail) use ($request) {
                    if ($request->show_on_profile == 1) {
                        if (empty($value)) {
                            $fail('The Show On Artist Page/Email Broadcast field is required when adding a travel banner.');
                        } else {
                            $date = \Carbon\Carbon::parse($value);
                            if ($date->lt(today())) {
                                $fail('The Show On Artist Page/Email Broadcast field must be today or a future date.');
                            }
                        }
                    }
                }
            ],
            //'show_on_date' => 'required_if:show_on_profile,1|date|after_or_equal:today',
            // 'send_email' => 'boolean',
            // 'show_on_profile' => 'boolean'
        ]);

        // EXPLICITLY SET BOOLEAN FIELDS
        $validated['send_email'] = $request->has('send_email') ? 1 : 0;
        $validated['show_on_profile'] = $request->has('show_on_profile') ? 1 : 0;
        $travel = $this->travelRepository->updateTravelDestination($travelId, $validated);

        // if ($request->send_email && !$request->was('send_email', false)) {
        //     $this->broadcastEmail($travel);
        // }
        if ($request->has('send_email') && $request->send_email) {
            $this->broadcastEmail($travel);
        }


        return redirect()->route('travel.index')
            ->with('success', 'Travel destination updated successfully!');
    }

    public function destroy($id)
    {
        \Log::info('Delete ID: ' . $id);

        try {

            $travelId = $id;

            $this->travelRepository->deleteTravelDestination($travelId);

            if (request()->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Travel destination deleted successfully!'
                ]);
            }

            return redirect()->route('travel.index')
                ->with('success', 'Travel destination deleted successfully!');
        } catch (\Exception $e) {
            \Log::error('Delete Error: ' . $e->getMessage());

            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage()
                ]);
            }
            return redirect()->route('travel.index')
                ->with('error', 'Failed to delete travel destination!');
        }
    }

    protected function broadcastEmail($travel)
    {
        $artist = $travel->artist;
        $customers = $this->getArtistCustomers($artist->id);

        foreach ($customers as $customer) {
            Mail::to($customer->email)->send(new TravelAnnouncementMail($travel, $artist, $customer));
        }
    }

    protected function getArtistCustomers($artistId)
    {
        return User::where('type', 'Customer')
            ->whereHas('conversions', function($q) use ($artistId) {
                $q->where('artist_id', $artistId);
            })
            ->get();
    }

    // public function artistsTravelling(Request $request)
    // {
    //     $travels = $this->travelRepository->getAllTravelDestinations($request);
    //     return view('artists.direct-access-page.artist-travelling', compact('travels'));
    // }
    /**
     * Display traveling artists summary with Year/Month/State filters
     */
    public function artistsTravelling(Request $request)
    {
        // Get filter options for dropdowns
        $years = TravelDestination::selectRaw('YEAR(start_date) as year')
            ->distinct()
            ->orderBy('year', 'desc')
            ->pluck('year');

        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $months[date('F', mktime(0, 0, 0, $m, 1))] = $m;
        }

        $states = TravelDestination::select('state')
            ->distinct()
            ->orderBy('state', 'asc')
            ->pluck('state');

        // Build active filters array for display
        $activeFilters = [];
        if ($request->has('year') && $request->year) {
            $activeFilters['year'] = $request->year;
        }
        if ($request->has('month') && $request->month) {
            $activeFilters['month'] = date('F', mktime(0, 0, 0, (int)$request->month, 1));
        }
        if ($request->has('state') && $request->state) {
            $activeFilters['state'] = $request->state;
        }

        // Get paginated travels (sorted by City → Artist Name)
        $travels = $this->travelRepository->getTravelingArtists($request);

        return view('artists.direct-access-page.artist-travelling', compact(
            'travels',
            'years',
            'months',
            'states',
            'activeFilters'
        ));
    }


    /**
     * Load more traveling artists via AJAX
     */
    public function loadMoreTravelingArtists(Request $request)
    {
        $travels = $this->travelRepository->getTravelingArtists($request);

        // Build active filters array (same logic as artistsTravelling)
        $activeFilters = [];
        if ($request->has('year') && $request->year) {
            $activeFilters['year'] = $request->year;
        }
        if ($request->has('month') && $request->month) {
            $activeFilters['month'] = date('F', mktime(0, 0, 0, (int)$request->month, 1));
        }
        if ($request->has('state') && $request->state) {
            $activeFilters['state'] = $request->state;
        }

        return response()->json([
            'travels' => $travels->items(),
            'hasMore' => $travels->hasMorePages(),
            'total' => $travels->total(),
            'activeFilters' => $activeFilters, // Add this line
        ]);
    }
}