<?php

namespace App\Http\Controllers\Admin\Artist;

use Illuminate\Support\Facades\Auth;
use App\core\artist\ArtistInterface;
use App\core\style\StyleInterface;
use App\core\placement\PlacementInterface;
use App\core\subject\SubjectInterface;
use App\core\notification\NotificationInterface;
use App\core\artwork\ArtworkInterface;
use App\core\travel\TravelInterface;
use App\Http\Controllers\Controller;
use App\Mail\ArtistRegisterSuccessMail;
use App\Models\SubscriptionSuccessLog;
use App\Mail\ArtistResetPasswordMail;
use App\Mail\ReferralCreditMail;
use App\Mail\ReferralSignupMail;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Style;
use App\Models\ArtistData;
use App\Models\CustomerConversion;
use App\Models\Customers;
use App\Models\Referral;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Helper\UserHelper;
use App\Helper\ImageHelper;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Services\CertificateOcrService;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use App\Services\DateExtractionService;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ArtistReportExport;
use Barryvdh\DomPDF\Facade\Pdf;
use DateTime;


class ArtistController extends Controller
{
    private $artistInterface;
    private $styleInterface;
    private $placementInterface;
    private $subjectInterface;
    private $notificationInterface;
    private $artworkInterface;
    private $travelInterface;

    /*public function __construct(ArtistInterface $artistInterface)
    {
        $this->artistInterface = $artistInterface;
    }*/
    public function __construct(
        ArtistInterface $artistInterface,
        StyleInterface $styleInterface,
        PlacementInterface $placementInterface,
        SubjectInterface $subjectInterface,
        NotificationInterface $notificationInterface,
        ArtworkInterface $artworkInterface,
        TravelInterface $travelInterface
    ) {
        $this->artistInterface = $artistInterface;
        $this->styleInterface = $styleInterface;
        $this->placementInterface = $placementInterface;
        $this->subjectInterface = $subjectInterface;
        $this->notificationInterface = $notificationInterface;
        $this->artworkInterface = $artworkInterface;
        $this->travelInterface = $travelInterface;
    }
    /**
     * Display a listing of the resource.
     */

    public function index(Request $request)
    {
        $query = User::where('type', 'artist')
            ->whereNotIn('id', [1]);

        if (Auth::guard('sales')->check()) {
            $salesId = Auth::guard('sales')->id();
            $query->where('created_by', $salesId);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                ->orWhere('email', 'like', '%' . $search . '%')
                ->orWhere('username', 'like', '%' . $search . '%');
            });
        }

        $artists = $query->orderBy('id', 'DESC')->paginate(10);
        $totalArtists = $artists->total();

        if ($request->ajax()) {
            return response()->json([
                'data' => view('admin.artist.partials.artist_rows', compact('artists'))->render(),
                'pagination' => $artists->links()->render(),
                'total' => $totalArtists
            ]);
        }

        return view('admin.artist.index', compact('artists', 'totalArtists'));
    }

    /**
     * Display a listing of the customers.
     */
    // public function customers(Request $request)
    // {
    //     $searchCustomer = trim($request->search_customer);

    //     if (Auth::guard('admins')->check()) {
    //         // Admin can view all customers
    //         $customerQuery = User::select('users.*', 'creator.name as creator_name')
    //             ->leftJoin('users as creator', 'users.created_by', '=', 'creator.id')
    //             ->where('users.type', 'Customer')
    //             ->orderBy('users.id', 'DESC');

    //         if (!empty($searchCustomer)) {
    //             $customerQuery->where(function ($query) use ($searchCustomer) {
    //                 $query->where('users.username', 'LIKE', "%{$searchCustomer}%")
    //                     ->orWhere('users.name', 'LIKE', "%{$searchCustomer}%")
    //                     ->orWhere('users.email', 'LIKE', "%{$searchCustomer}%");
    //             });
    //         }

    //         $data['customers'] = $customerQuery->get();
    //     } elseif (Auth::guard('sales')->check()) {
    //         $salesUserId = Auth::guard('sales')->id();

    //         // Get customers created by this sales user
    //         $customerQuery = User::select('users.*', 'creator.name as creator_name')
    //             ->leftJoin('users as creator', 'users.created_by', '=', 'creator.id')
    //             ->where('users.type', 'Customer')
    //             ->where(function ($query) use ($salesUserId) {
    //                 $query->where('users.created_by', $salesUserId)
    //                     ->orWhereIn('users.created_by', function ($subQuery) use ($salesUserId) {
    //                         $subQuery->select('id')
    //                             ->from('users')
    //                             ->where('created_by', $salesUserId);
    //                     });
    //             })
    //             ->orderBy('users.id', 'DESC');

    //         if (!empty($searchCustomer)) {
    //             $customerQuery->where(function ($query) use ($searchCustomer) {
    //                 $query->where('users.username', 'LIKE', "%{$searchCustomer}%")
    //                     ->orWhere('users.name', 'LIKE', "%{$searchCustomer}%")
    //                     ->orWhere('users.email', 'LIKE', "%{$searchCustomer}%");
    //             });
    //         }

    //         $data['customers'] = $customerQuery->get();
    //     } else {
    //         // For other users (like artists), just fetch their own created customers
    //         $data['customers'] = User::where('type', 'Customer')
    //             ->where('created_by', Auth::guard('artists')->id())
    //             ->orderBy('id', 'DESC')
    //             ->get();
    //     }

    //     return view('admin.customers.index', $data);
    // }

    public function customers_old(Request $request)
    {
        $searchCustomer = trim($request->search_customer);
        $perPage = 10;

        if (Auth::guard('admins')->check()) {
            $customerQuery = User::select('users.*', 'creator.name as creator_name')
                ->leftJoin('users as creator', 'users.created_by', '=', 'creator.id')
                ->where('users.type', 'Customer')
                ->orderBy('users.id', 'DESC');

            if (!empty($searchCustomer)) {
                if (is_numeric($searchCustomer)) {
                    $customerQuery->where('users.id', $searchCustomer);
                } else {
                    $customerQuery->where(function ($query) use ($searchCustomer) {
                        $query->where('users.username', 'LIKE', "%{$searchCustomer}%")
                            ->orWhere('users.name', 'LIKE', "%{$searchCustomer}%")
                            ->orWhere('users.email', 'LIKE', "%{$searchCustomer}%");
                    });
                }
            }

            $data['customers'] = $customerQuery->paginate($perPage)->withQueryString();

            $data['allCustomers'] = User::where('type', 'Customer')
                ->select('id', 'name', 'email')
                ->orderBy('name')
                ->get();

        } elseif (Auth::guard('sales')->check()) {
            $salesUserId = Auth::guard('sales')->id();

            $customerQuery = User::select('users.*', 'creator.name as creator_name')
                ->leftJoin('users as creator', 'users.created_by', '=', 'creator.id')
                ->where('users.type', 'Customer')
                ->where(function ($query) use ($salesUserId) {
                    $query->where('users.created_by', $salesUserId)
                        ->orWhereIn('users.created_by', function ($subQuery) use ($salesUserId) {
                            $subQuery->select('id')->from('users')->where('created_by', $salesUserId);
                        });
                })
                ->orderBy('users.id', 'DESC');

            if (!empty($searchCustomer)) {
                if (is_numeric($searchCustomer)) {
                    $customerQuery->where('users.id', $searchCustomer);
                } else {
                    $customerQuery->where(function ($query) use ($searchCustomer) {
                        $query->where('users.username', 'LIKE', "%{$searchCustomer}%")
                            ->orWhere('users.name', 'LIKE', "%{$searchCustomer}%")
                            ->orWhere('users.email', 'LIKE', "%{$searchCustomer}%");
                    });
                }
            }

            $data['customers'] = $customerQuery->paginate($perPage)->withQueryString();

            $data['allCustomers'] = User::where('type', 'Customer')
                ->where(function ($query) use ($salesUserId) {
                    $query->where('users.created_by', $salesUserId)
                        ->orWhereIn('users.created_by', function ($subQuery) use ($salesUserId) {
                            $subQuery->select('id')->from('users')->where('created_by', $salesUserId);
                        });
                })
                ->select('id', 'name', 'email')
                ->orderBy('name')
                ->get();

        } else {
            $artistId = Auth::guard('artists')->id();

            $customerQuery = User::select('users.*')
                ->join('customer_conversions', 'users.id', '=', 'customer_conversions.user_id')
                ->where('customer_conversions.artist_id', $artistId)
                ->where('users.type', 'Customer')
                ->orderBy('users.id', 'DESC');

            if (!empty($searchCustomer)) {
                if (is_numeric($searchCustomer)) {
                    $customerQuery->where('users.id', $searchCustomer);
                } else {
                    $customerQuery->where(function ($query) use ($searchCustomer) {
                        $query->where('users.username', 'LIKE', "%{$searchCustomer}%")
                            ->orWhere('users.name', 'LIKE', "%{$searchCustomer}%")
                            ->orWhere('users.email', 'LIKE', "%{$searchCustomer}%");
                    });
                }
            }

            $data['customers'] = $customerQuery->paginate($perPage)->withQueryString();

            $data['allCustomers'] = User::select('users.id', 'users.name', 'users.email')
                ->join('customer_conversions', 'users.id', '=', 'customer_conversions.user_id')
                ->where('customer_conversions.artist_id', $artistId)
                ->where('users.type', 'Customer')
                ->orderBy('users.name')
                ->get();
        }

        return view('admin.customers.index', $data);
    }

    public function customers(Request $request)
    {
        $searchCustomer = trim($request->search_customer);
        $perPage = 10;

        if (Auth::guard('admins')->check()) {
            $customerQuery = User::select('users.*', 'creator.name as creator_name')
                ->leftJoin('users as creator', 'users.created_by', '=', 'creator.id')
                ->where('users.type', 'Customer')
                ->orderBy('users.id', 'DESC');

            if (!empty($searchCustomer)) {
                if (is_numeric($searchCustomer)) {
                    $customerQuery->where('users.id', $searchCustomer);
                } else {
                    $customerQuery->where(function ($query) use ($searchCustomer) {
                        $query->where('users.username', 'LIKE', "%{$searchCustomer}%")
                            ->orWhere('users.name', 'LIKE', "%{$searchCustomer}%")
                            ->orWhere('users.email', 'LIKE', "%{$searchCustomer}%");
                    });
                }
            }

            $customers = $customerQuery->paginate($perPage)->withQueryString();

            $allCustomers = User::where('type', 'Customer')
                ->select('id', 'name', 'email')
                ->orderBy('name')
                ->get();

        } elseif (Auth::guard('sales')->check()) {
            $salesUserId = Auth::guard('sales')->id();

            $customerQuery = User::select('users.*', 'creator.name as creator_name')
                ->leftJoin('users as creator', 'users.created_by', '=', 'creator.id')
                ->where('users.type', 'Customer')
                ->where(function ($query) use ($salesUserId) {
                    $query->where('users.created_by', $salesUserId)
                        ->orWhereIn('users.created_by', function ($subQuery) use ($salesUserId) {
                            $subQuery->select('id')->from('users')->where('created_by', $salesUserId);
                        });
                })
                ->orderBy('users.id', 'DESC');

            if (!empty($searchCustomer)) {
                if (is_numeric($searchCustomer)) {
                    $customerQuery->where('users.id', $searchCustomer);
                } else {
                    $customerQuery->where(function ($query) use ($searchCustomer) {
                        $query->where('users.username', 'LIKE', "%{$searchCustomer}%")
                            ->orWhere('users.name', 'LIKE', "%{$searchCustomer}%")
                            ->orWhere('users.email', 'LIKE', "%{$searchCustomer}%");
                    });
                }
            }

            $customers = $customerQuery->paginate($perPage)->withQueryString();

            $allCustomers = User::where('type', 'Customer')
                ->where(function ($query) use ($salesUserId) {
                    $query->where('users.created_by', $salesUserId)
                        ->orWhereIn('users.created_by', function ($subQuery) use ($salesUserId) {
                            $subQuery->select('id')->from('users')->where('created_by', $salesUserId);
                        });
                })
                ->select('id', 'name', 'email')
                ->orderBy('name')
                ->get();

        } else {
            $artistId = Auth::guard('artists')->id();

            $customerQuery = User::select('users.*', 'creator.name as creator_name')
                ->join('customer_conversions', 'users.id', '=', 'customer_conversions.user_id')
                ->leftJoin('users as creator', 'users.created_by', '=', 'creator.id')
                ->where('customer_conversions.artist_id', $artistId)
                ->where('users.type', 'customer')
                ->orderBy('users.id', 'DESC');

            if (!empty($searchCustomer)) {
                if (is_numeric($searchCustomer)) {
                    $customerQuery->where('users.id', $searchCustomer);
                } else {
                    $customerQuery->where(function ($query) use ($searchCustomer) {
                        $query->where('users.username', 'LIKE', "%{$searchCustomer}%")
                            ->orWhere('users.name', 'LIKE', "%{$searchCustomer}%")
                            ->orWhere('users.email', 'LIKE', "%{$searchCustomer}%");
                    });
                }
            }

            $customers = $customerQuery->paginate($perPage)->withQueryString();

            $allCustomers = User::select('users.id', 'users.name', 'users.email', 'creator.name as creator_name')
                ->join('customer_conversions', 'users.id', '=', 'customer_conversions.user_id')
                ->leftJoin('users as creator', 'users.created_by', '=', 'creator.id')
                ->where('customer_conversions.artist_id', $artistId)
                ->where('users.type', 'customer')
                ->orderBy('users.name')
                ->get();
        }

        // Handle AJAX request
        if ($request->ajax()) {
            return response()->json([
                'data' => view('admin.customers.partials.customer_ajax', compact('customers'))->render(),
                'pagination' => $customers->links()->render(),
                'total' => $customers->total()
            ]);
        }

        return view('admin.customers.index', compact('customers', 'allCustomers'));
    }

    public function addCustomer()
    {

        return view('admin.customers.add');
    }
    public function storeCustomer(Request $request)
    {
        if ($request->has('email')) {
            $request->merge([
                'email' => strtolower(trim($request->email))
            ]);
        }

        $request->validate([
            'name' => 'required',
            'username' => 'required|unique:users',
            'phone' => 'required',
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')->where(function ($query) {
                    return $query->where('type', '!=', 'artist');
                }),
                function ($attribute, $value, $fail) {
                    $existsInSales = \App\Models\Sales::where('email', $value)->exists();
                    if ($existsInSales) {
                        $fail('This email is already registered in Sales table.');
                    }
                },
            ],
            'password' => 'min:6',
        ]);

        $data = $request->only('name', 'username', 'phone', 'email');
        $this->createCus($data);

        return redirect()->route('admin.customers')->with('msg', 'Customer added successfully');
    }
    public function createCus($data)
    {
        $data['password'] = Hash::make($data["email"]);
        $data['type'] = 'customer';
        $data['walkin'] = '1';
        if (Auth::guard('admins')->check()) {
            $data['created_by'] = 0;
        } elseif (Auth::guard('sales')->check()) {
            $data['created_by'] = Auth::guard('sales')->id();
        } else {
            $data['created_by'] = Auth::guard('artists')->id();
        }

        $user = User::create($data);

        Customers::create([
            'user_id' => $user->id,
            'email'   => $user->email,
            'status'  => 1,
        ]);

        return $user;
    }

    public function checkCustomerEmail(Request $request)
    {
        $email = $request->input('email');

        // Check users table - allow artist emails (artist can become customer)
        $existingUser = User::where('email', $email)
            ->where('type', '!=', 'artist')
            ->first();
        if ($existingUser) {
            $typeLabel = ucfirst($existingUser->type);
            return response()->json(['exists' => true, 'message' => "This email is already registered as a {$typeLabel} account."]);
        }

        // Check sales table
        $existsInSales = \App\Models\Sales::where('email', $email)->exists();
        if ($existsInSales) {
            return response()->json(['exists' => true, 'message' => 'This email is already registered in Sales table.']);
        }

        return response()->json(['exists' => false]);
    }

    public function editCustomer($id)
    {
        $data['customer'] = User::where('id', $id)->first();
        return view('admin.customers.edit', $data);
    }

    public function updateCustomer(Request $request, $id)
    {
        // dd($request->all());
        // Convert email to lowercase before validation
        if ($request->has('email')) {
            $request->merge([
                'email' => strtolower(trim($request->email))
            ]);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'string',
            // 'email' => 'required|string|email|max:255|unique:users,email,' . $id, // Unique with ignore current
            'address' => 'required|string|max:255',
            'password' => 'nullable|string|min:6|confirmed'
        ]);

        $data = $request->only('name', 'username', 'phone', 'email', 'address');

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        User::where('id', $id)->update($data);

        if (isset($data['email'])) {
            Customers::where('user_id', $id)->update(['email' => $data['email']]);
        }

        return redirect()->route('admin.customers')->with('msg', 'Data updated successfully');
    }


    // public function destroyCustomer($id)
    // {
    //     User::where('id', $id)->update(['status' => 0]);
    //     return redirect()->route('admin.customers')->with('msg', 'Data blocked successfully');
    // }

   public function destroyCustomer($id)
    {
        try {
            $customer = User::find($id);

            if ($customer) {
                Customers::where('user_id', $id)->delete();

                $customer->delete();

                if (request()->ajax()) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Customer deleted successfully.'
                    ]);
                }

                return redirect()->route('admin.customers')->with('msg', 'Data deleted successfully');
            }

            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Customer not found.'
                ], 404);
            }

            return redirect()->route('admin.customers')->with('msg', 'Customer not found');

        } catch (\Exception $e) {
            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 500);
            }

            return redirect()->route('admin.customers')->with('msg', 'Error deleting customer: ' . $e->getMessage());
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $data['styles'] = Style::orderBy('id', 'asc')->get();
        // Find the ID of the "Traditional" style
        $traditionalStyle = Style::where('title', 'Traditional')->first();
        $data['defaultSpecialtyId'] = $traditionalStyle ? $traditionalStyle->id : null;
        return view('admin.artist.create', $data);
    }


    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Map BBP Expiration
        if (empty($request->bbp_expiration) && !empty($request->bbp_expiration_display)) {
            $request->merge(['bbp_expiration' => $request->bbp_expiration_display]);
        }

        if (empty($request->license_expiration_month) && !empty($request->license_expiration_month_display)) {
            $request->merge(['license_expiration_month' => $request->license_expiration_month_display]);
        }

        if (empty($request->license_expiration_year) && !empty($request->license_expiration_year_display)) {
            $request->merge(['license_expiration_year' => $request->license_expiration_year_display]);
        }

        if (!empty($request->bbp_expiration)) {
        $bbpDate = \DateTime::createFromFormat('m-d-Y', $request->bbp_expiration);
            if ($bbpDate) {
                $request->merge(['bbp_expiration' => $bbpDate->format('Y-m-d')]);
            }
        }

        // ===== 2. NORMALIZE PHONE NUMBERS =====
        $request->merge([
            'phone' => preg_replace('/\D/', '', $request->phone),
            'zelle_phone' => $request->zelle_phone ? preg_replace('/\D/', '', $request->zelle_phone) : null,
        ]);

        // ===== 3. BUILD LICENSE EXPIRATION DATE =====
        if (empty($request->license_expiration) &&
            !empty($request->license_expiration_month) &&
            !empty($request->license_expiration_year)) {
            $lastDay = date('t', mktime(0, 0, 0, $request->license_expiration_month, 1, $request->license_expiration_year));
            $licenseExpiration = $request->license_expiration_year . '-' .
                                 str_pad($request->license_expiration_month, 2, '0', STR_PAD_LEFT) . '-' .
                                 str_pad($lastDay, 2, '0', STR_PAD_LEFT);
            $request->merge(['license_expiration' => $licenseExpiration]);
        }
        // ===== 4. NORMALIZE EMAILS =====
        if ($request->has('email')) {
            $request->merge([
                'email' => strtolower(trim($request->email)),
                'shop_email' => isset($request->shop_email) ? strtolower(trim($request->shop_email)) : null,
                'zelle_email' => isset($request->zelle_email) ? strtolower(trim($request->zelle_email)) : null,
                'referred_by_email' => isset($request->referred_by_email) ? strtolower(trim($request->referred_by_email)) : null
            ]);
        }

        // ===== 5. VALIDATION =====
       $request->validate([
        'name' => 'required|string',
        'username' => 'required|string|unique:users',
        'email' => [
            'required',
            'email',
            Rule::unique('users', 'email'),
            function ($attribute, $value, $fail) {
                $existingUser = User::where('email', $value)->first();
                if ($existingUser) {
                    $typeLabel = ucfirst($existingUser->type);
                    $fail("This email is already registered as a {$typeLabel} account.");
                    return;
                }
                $existsInSales = \App\Models\Sales::where('email', $value)->exists();
                if ($existsInSales) {
                    $fail('This email is already registered in Sales table.');
                }
            },
        ],
        'password' => 'required|string|min:8',
            'zipcode' => 'required',
            'phone' => ['required', 'regex:/^\d{10}$/'],
            'artist_verified' => 'Pending',

            'profile_image' => 'nullable|image|mimes:jpg,jpeg,png',
            'banner_image' => 'nullable|image|mimes:jpg,jpeg,png',
            'blood_borne' => 'nullable|file|mimes:pdf,jpg,jpeg,png',
            'bbp_expiration' => 'nullable|date|required_if:blood_borne,!=,null',

            'language_spoken' => 'required|array|min:1',
            'payment_method' => 'required|array|min:1',
            'shop_website' => 'nullable|url',
            'license_expiration_month' => 'nullable|string|size:2',
            'license_expiration_year' => 'nullable|integer|min:2000|max:2040',
            'license_expiration' => 'nullable|date',

            'introduction_video_type' => 'nullable|in:upload,link',
            'introduction_video_file' => [
                'nullable',
                'file',
                'mimes:mp4,mov,avi,wmv,mpeg,webm',
            ],
            'introduction_video' => 'nullable|string|max:2000',
        ], [
            'phone.regex' => 'Phone number must be 10 digits.',
            'language_spoken.required' => 'Please select at least one language.',
            'payment_method.required' => 'Please select at least one payment option.',
            'bbp_expiration.required_if' => 'BBP expiration date is required when a Bloodborne Pathogen Certification is uploaded.',
            'bbp_expiration.date' => 'BBP expiration must be a valid date.',
        ]);

        // ===== 6. FILE UPLOADS =====
        $profileImage = null;
        if ($request->hasFile('profile_image')) {
            $profileImage = ImageHelper::resizeToMaxSize(
                $request->file('profile_image'),
                'public/ProfileImage',
                500
            );
        }

        $bannerImage = null;
        if ($request->hasFile('banner_image')) {
            $bannerImage = ImageHelper::resizeToMaxSize(
                $request->file('banner_image'),
                'public/BannerImage',
                500
            );
        }

        $bloodBorne = null;
        if ($request->hasFile('blood_borne')) {
            $bloodBorne = ImageHelper::resizeToMaxSize(
                $request->file('blood_borne'),
                'public/blood_borne',
                500
            );
        }

        $zelleQr = null;
        if ($request->hasFile('zelle_qr_code')) {
            $zelleQr = ImageHelper::resizeToMaxSize(
                $request->file('zelle_qr_code'),
                'public/zelle_qr',
                500
            );
        }

        // ===== 7. INTRODUCTION VIDEO =====
        $introductionVideo = null;
        $introductionVideoType = $request->introduction_video_type;

        if ($request->filled('introduction_video_type')) {
            if ($request->introduction_video_type === 'upload' && $request->hasFile('introduction_video_file')) {
                $introductionVideo = time() . '_' . uniqid() . '.' . $request->introduction_video_file->extension();
                $request->introduction_video_file->storeAs('public/IntroductionVideos', $introductionVideo);
            } elseif ($request->introduction_video_type === 'link' && $request->filled('introduction_video')) {
                $introductionVideo = $request->introduction_video;
            }
        }

        // ===== 8. DATE HANDLING =====
        // License Expiration - Now using the mapped values
        $licenseExpiration = null;
        if (!empty($request->license_expiration)) {
            try {
                $licenseExpiration = \Carbon\Carbon::parse($request->license_expiration)->format('Y-m-d');
            } catch (\Exception $e) {
                $licenseExpiration = null;
            }
        }

        // BBP Expiration - Now using the mapped values
        $bbpExpiration = null;
        if (!empty($request->bbp_expiration)) {
            try {
                $bbpExpiration = \Carbon\Carbon::parse($request->bbp_expiration)->format('Y-m-d');
            } catch (\Exception $e) {
                $bbpExpiration = null;
            }
        }

        // ===== 9. USER DATA =====
        $data = [
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'address2' => $request->address2,
            'country' => $request->country,
            'state' => $request->state,
            'city' => $request->city,
            'zipcode' => $request->zipcode,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'password' => Hash::make($request->password),
            'profile_image' => $profileImage,
            'banner_image' => $bannerImage,
            'type' => 'artist',
            'created_by' => Auth::guard('admins')->check() ? Auth::guard('admins')->id() :
                            (Auth::guard('sales')->check() ? Auth::guard('sales')->id() : 0),
        ];

        // ===== 10. ARTIST DATA =====
        $artistData = [
            'hourly_rate' => $request->hourly_rate,
            'deposit_amount' => $request->deposit_amount,
            'zelle_email' => $request->zelle_email,
            'zelle_phone' => $request->zelle_phone,
            'referred_by_email' => $request->referred_by_email,
            'paypal_name' => $request->paypal_name,
            'zelle_qr_code' => $zelleQr,

            'specialty' => $request->specialty,
            'specialty2' => $request->specialty2,
            'specialty3' => $request->specialty3,
            'specialty4' => $request->specialty4,
            'specialty5' => $request->specialty5,

            'years_in_trade' => $request->years_in_trade,
            'walk_in_welcome' => $request->walk_in_welcome,
            'certified_professionals' => $request->certified_professionals,
            'consultation_available' => $request->consultation_available,

            'language_spoken' => implode(',', (array) $request->language_spoken),
            'payment_method' => implode(',', (array) $request->payment_method),

            'parking' => $request->parking,
            'air_conditioned' => $request->air_conditioned,
            'water_available' => $request->water_available,
            'coffee_available' => $request->coffee_available,
            'mask_worn' => $request->mask_worn,
            'vaccinated_staff' => $request->vaccinated_staff,
            'wheel_chair_accessible' => $request->wheel_chair_accessible,
            'bike_parking' => $request->bike_parking,
            'wifi_available' => $request->wifi_available,
            'artist_of_the_year' => $request->artist_of_the_year,

            'insta_handle' => $request->insta_handle,
            'facebook_handle' => $request->facebook_handle,
            'youtube_handle' => $request->youtube_handle,
            'twitter_handle' => $request->twitter_handle,

            'google_map_api' => $request->google_map_api,
            'yelp_api' => $request->yelp_api,

            'shop_percentage' => $request->shop_percentage,
            'shop_email' => $request->shop_email,
            'shop_name' => $request->shop_name,
            'shop_website' => $request->shop_website,
            'license_expiration' => $licenseExpiration,

            'cc_fees' => $request->cc_fees,
            'cc_fees_percentage' => $request->cc_fees_percentage,

            'blood_borne' => $bloodBorne,
            'bbp_expiration' => $bbpExpiration,

            'wont_do' => implode(',', (array) $request->wont_do),
            'unique_offerings' => implode(',', (array) $request->unique_offerings),
            'matterport_virtual_tour' => $request->matterport_virtual_tour,
            'introduction_video_type' => $introductionVideoType,
            'introduction_video' => $introductionVideo,
        ];

        // ===== 11. TIME DATA =====
        $timeData = $request->only(
            'sunday_from', 'sunday_to',
            'monday_from', 'monday_to',
            'tuesday_from', 'tuesday_to',
            'wednesday_from', 'wednesday_to',
            'thrusday_from', 'thrusday_to',
            'friday_from', 'friday_to',
            'saterday_from', 'saterday_to',
            'sunday_close', 'monday_close', 'tuesday_close', 'wednesday_close',
            'thrusday_close', 'friday_close', 'saterday_close'
        );

        // ===== 12. SAVE =====
        $store = $this->artistInterface->storeArtistData($data, $timeData, $artistData);

        if ($store) {
            // $newArtist = User::where('email', $data['email'])->first();
            $newArtist = $store;

            if ($newArtist) {
                      \Log::info('========== REFERRAL DEBUG START ==========');
                \Log::info('Store: Artist created with email: ' . $data['email']);
                \Log::info('Store: New Artist ID: ' . $newArtist->id);
                \Log::info('Artist created, checking referral for email: ' . $data['email']);

                $this->checkIfNewArtistWasReferred($request, $newArtist->id);
                $this->grantFreeSubscription($newArtist->id);

                $mailsubject = 'Welcome to TattooMe – Your Journey Starts Here';
                $artist_name = $request->name;
                $password = $request->password;
                $email = $newArtist->email;

                try {
                    Mail::to($newArtist->email)->send(new ArtistRegisterSuccessMail($artist_name, $mailsubject, $password, $email));
                } catch (\Throwable $th) {
                    Log::error('Error sending artist registration email: ' . $th->getMessage());
                }
            }
            return redirect()->route('artists.index')
                ->with('msg', 'New artist added successfully.');
        }

        return back()->with('msg', 'Some error occurred.');
    }
    public function extractCertificateDate(Request $request, DateExtractionService $service)
    {
        $request->validate([
            'file' => 'required|file|mimes:jpg,jpeg,png,pdf|max:10240',
            'field_name' => 'required|string|in:blood_borne,banner_image'
        ]);

        try {
            $file = $request->file('file');
            $result = $service->extractDates($file);

            // Find expiration date
            $expiryDate = null;
            $expiryLabel = null;
            $issueDate = null;
            $issueLabel = null;

            // Expanded list of expiration-related keywords
            $expiryKeywords = [
                'expir', 'exp', 'valid till', 'valid until', 'valid thru', 'valid through',
                'valid to', 'good thru', 'good through', 'good till',
                'validity', 'end date', 'expiration', 'expire', 'expires', 'expired',
                'renewal', 'renew', 'due date', 'validity date', 'expiry date',
                'date of expiry', 'valid through', 'valid upto', 'valid up to',
                'effective through', 'effective until', 'termination date',
                'end of validity', 'date of expiration', 'expiring on',
                'certificate expires', 'license expires', 'permit expires'
            ];

            // Expanded list of issue-related keywords
            $issueKeywords = [
                'issue', 'issued', 'issuing', 'date of issue', 'issued on',
                'issuance', 'effective date', 'start date', 'begin date',
                'date issued', 'issue date', 'effective from'
            ];

            // First pass: Find expiration dates
            foreach ($result['dates'] as $dateInfo) {
                $label = strtolower($dateInfo['label']);

                // Check if this is an expiration date
                $isExpiry = false;
                foreach ($expiryKeywords as $keyword) {
                    if (strpos($label, $keyword) !== false) {
                        $isExpiry = true;
                        break;
                    }
                }

                if ($isExpiry) {
                    $expiryDate = $dateInfo['date'];
                    $expiryLabel = $dateInfo['label'];
                    break;
                }
            }

            // Second pass: If no expiration found, try to find issue date and add 1 year
            if (!$expiryDate) {
                foreach ($result['dates'] as $dateInfo) {
                    $label = strtolower($dateInfo['label']);

                    $isIssue = false;
                    foreach ($issueKeywords as $keyword) {
                        if (strpos($label, $keyword) !== false) {
                            $isIssue = true;
                            break;
                        }
                    }

                    if ($isIssue) {
                        $issueDate = $dateInfo['date'];
                        $issueLabel = $dateInfo['label'];
                        break;
                    }
                }

                // If we found an issue date, add 1 year (common for certificates)
                if ($issueDate) {
                    try {
                        $date = new DateTime($issueDate);
                        $date->modify('+1 year');
                        $expiryDate = $date->format('Y-m-d');
                        $expiryLabel = 'Expires (calculated from Issue Date)';

                    } catch (Exception $e) {
                        Log::warning('Failed to calculate expiry from issue date', ['issue_date' => $issueDate]);
                    }
                }
            }

            // Third pass: If still no expiration, use any date found
            if (!$expiryDate && !empty($result['dates'])) {
                $expiryDate = $result['dates'][0]['date'];
                $expiryLabel = $result['dates'][0]['label'] ?? 'Date';
            }

            $response = [
                'success' => true,
                'document_type' => $result['document_type'],
                'all_dates' => $result['dates'],
                'expiry_label' => $expiryLabel
            ];

            if ($expiryDate) {
                // Check if it's in "Month YYYY" format
                if (preg_match('/^([A-Za-z]+)\s+(\d{4})$/', $expiryDate, $matches)) {
                    // This is a Month Year format - for license expiration
                    $monthName = $matches[1];
                    $year = $matches[2];

                    // Find month number
                    $monthNumber = array_search(strtolower($monthName), array_map('strtolower', [
                        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
                    ]));

                    if ($monthNumber) {
                        $response['month'] = str_pad($monthNumber, 2, '0', STR_PAD_LEFT);
                        $response['year'] = $year;
                        $response['expiry_date_display'] = $expiryDate;

                        if ($request->input('field_name') === 'banner_image') {
                            return response()->json($response);
                        }
                    }
                }

                // Check if it's in MM-DD-YYYY format
                if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $expiryDate, $matches)) {
                    $response['expiry_date'] = $expiryDate;

                    // Also provide month/year for license
                    if ($request->input('field_name') === 'banner_image') {
                        $response['month'] = $matches[1];
                        $response['year'] = $matches[3];
                        $dateObj = DateTime::createFromFormat('m-d-Y', $expiryDate);
                        if ($dateObj) {
                            $response['expiry_date_display'] = $dateObj->format('F Y');
                        }
                    }

                    return response()->json($response);
                }

                // Try to parse the date
                try {
                    $dateObj = new DateTime($expiryDate);

                    // For BBP Expiration - return MM-DD-YYYY
                    if ($request->input('field_name') === 'blood_borne') {
                        $response['expiry_date'] = $dateObj->format('m-d-Y');
                    }

                    // For License Expiration - return Month Year
                    if ($request->input('field_name') === 'banner_image') {
                        $response['month'] = $dateObj->format('m');
                        $response['year'] = $dateObj->format('Y');
                        $response['expiry_date_display'] = $dateObj->format('F Y');
                    }

                    return response()->json($response);

                } catch (Exception $e) {
                    Log::warning('Date parsing failed', ['date' => $expiryDate, 'error' => $e->getMessage()]);
                    $response['expiry_date'] = $expiryDate;
                }
            }

            return response()->json($response);

        } catch (\Throwable $e) {
            Log::error('Certificate date extraction failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Could not extract date from image. Please enter manually.'
            ], 500);
        }
    }
    private function parseDateString($dateString)
    {
        // Try various formats
        $formats = [
            'Y-m-d',
            'm/d/Y',
            'd/m/Y',
            'Y/m/d',
            'd-m-Y',
            'm-d-Y',
            'F d, Y',
            'd F Y',
            'F Y',
            'M d, Y',
            'd M Y'
        ];

        foreach ($formats as $format) {
            $date = \DateTime::createFromFormat($format, $dateString);
            if ($date) {
                return $date->format('Y-m-d');
            }
        }

        // If it's "Month Year" format
        if (preg_match('/^([A-Za-z]+)\s+(\d{4})$/', $dateString, $matches)) {
            $date = \DateTime::createFromFormat('F Y', $dateString);
            if ($date) {
                // Set to last day of month
                $date->modify('last day of this month');
                return $date->format('Y-m-d');
            }
        }

        // Try to parse with strtotime as last resort
        try {
            $timestamp = strtotime($dateString);
            if ($timestamp !== false) {
                return date('Y-m-d', $timestamp);
            }
        } catch (\Exception $e) {
            // fall through
        }

        return null;
    }


    /**
     * Check if the new artist was referred by matching phone, email, and instagram_id.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $newArtistId
     * @return \App\Models\Referral|null
     */
    protected function checkIfNewArtistWasReferred_old(Request $request, $newArtistId)
    {
        $user = auth()->guard('artists')->user();
        // Fetch the instagram_account_id from artist_data table
        $instaHandle = $request->instagram_username ?? null;

        // Check if the combination of phone, email, and instagram_id already exists with a Pending status
        // $referral = Referral::where('referred_phone', $request->phone)
        //     ->where('referred_email', $request->email)
        //     ->where('referred_instagram_id', $instaHandle)
        //     ->where('status', 'Pending')
        //     ->orderBy('id', 'ASC')
        //     ->first();

        $referral = Referral::where('referred_email', $request->email)
            ->where('referred_instagram_id', $instaHandle)
            ->where('status', 'Pending')
            ->orderBy('id', 'ASC')
            ->first();

        if ($referral) {
            // // Grant 2-month free subscription to the referring artist
            //// $this->grantFreeSubscription($referral->artist_id);

            // Update referral status and set referred_user_id
            $referral->update([
                'status' => 'Accept',
                'referred_user_id' => $newArtistId,
            ]);

            // Send emails to both artists
            $this->sendReferralEmails($referral, $user);
        }

        return $referral;
    }
    protected function checkIfNewArtistWasReferred(Request $request, $newArtistId)
    {
        $instaHandle = $request->instagram_username ?? null;

        $referral = Referral::where('referred_email', $request->email)
            ->where('status', 'Confirmed')
            ->orderBy('id', 'ASC')
            ->first();

        if (!$referral) {
            $referral = Referral::where('referred_email', $request->email)
                ->where('status', 'Pending')
                ->orderBy('id', 'ASC')
                ->first();
        }

        if ($referral) {
            $referral->update([
                'status' => 'Accept',
                'referred_user_id' => $newArtistId,
            ]);

            $newArtist = User::find($newArtistId);
            if ($newArtist) {
                $this->sendReferralEmails($referral, $newArtist);
                \Log::info('Referral emails sent to: ' . $newArtist->email);
            } else {
                \Log::info('New artist not found for referral processing');
            }
        }

        return $referral;
    }

    /**
     * Grant a 2-month free subscription to the new artist with proper date alignment
     */
    protected function grantFreeSubscription($artistId)
    {
        $subscriptionDate = $this->calculateSubscriptionDate();
        $expirationDate = $this->calculateExpirationDate($subscriptionDate, true);

        $subscription = Subscription::create([
            'user_id' => $artistId,
            'subscription_id' => 4, // Free Referral Plan ID (Tier 0 - Limited)
            'subscription_plan' => 0, // Price = 0
            'plan_name' => 'Limited',
            'status' => 'Active',
            'is_plan_active' => 1,
            'subscription_date' => $subscriptionDate,
            'expires_at' => $expirationDate,
            'created_at' => now('America/Los_Angeles'),
            'updated_at' => now('America/Los_Angeles'),
        ]);
        $this->createSuccessLog($subscription, null);
    }

    protected function createSuccessLog($subscription, $paymentIntent = null)
    {
        try {
            SubscriptionSuccessLog::create([
                'subscription_id' => $subscription->id,
                'user_id' => $subscription->user_id,
                'stripe_customer_id' => $subscription->stripe_customer_id ?? null,
                'stripe_payment_intent_id' => $paymentIntent->id ?? null,
                'plan_name' => $subscription->plan_name ?? null,
                'amount_paid' => $subscription->subscription_plan ?? null,
                'paid_at' => now('America/Los_Angeles'),
            ]);

            \Log::info("Success log created for subscription #{$subscription->id} - Plan: {$subscription->plan_name}");

        } catch (\Exception $e) {
            \Log::error("Failed to create success log for subscription #{$subscription->id}: " . $e->getMessage());
        }
    }
    /**
     * Grant a 2-month free subscription to the new artist.
     *
     * @param  int  $artistId
     * @return void
     */


    /**
     * Calculate subscription date (aligns to nearest 1st or 15th of the month)
     */


    protected function calculateSubscriptionDate()
    {
        return now('America/Los_Angeles');
    }

    /**
     * Calculate expiration date (Free Plan = +2 months, Paid Plans = +1 month)
     */
    protected function calculateExpirationDate($subscriptionDate, $isFreePlan = true)
    {
        return $isFreePlan
            ? $subscriptionDate->copy()->timezone('America/Los_Angeles')->addMonths(2)
            : $subscriptionDate->copy()->timezone('America/Los_Angeles')->addMonth();
    }

    /**
     * Award credit to the referring artist.
     *
     * @param  int  $artistId
     * @param  float  $amount
     * @return void
     */
    protected function awardCredit($artistId, $amount)
    {
        // Logic to add credit to artist's account (e.g., wallet, subscription discount, etc.)
        // Example: Update a `credits` table or add to `artist_data`.
        $artist = User::find($artistId);
        $artist->credit_balance += $amount;
        $artist->save();
    }


    /**
     * Display the specified resource.
     */
    public function show_old(string $id)
    {
        $data['artist'] = $this->artistInterface->getSingleArtist(decrypt($id));
        $data['artistData'] = @$data['artist']->artistData;
        $data['languageSpoken'] = explode(',', @$data['artistData']->language_spoken);
        $data['PaymentMethod'] = explode(',', @$data['artistData']->payment_method);
        $data['wontDo'] = explode(',', @$data['artistData']->wont_do);
        $data['uniqueOfferings'] = explode(',', @$data['artistData']->unique_offerings);
        $data['styles'] = Style::orderBy('id', 'asc')->get();
        if ($data['artist'] == 'Not Found') {
            return back()->with('msg', 'No artist found!');
        }
        return view('admin.artist.show', $data);
    }

    public function show(string $id)
    {
        $data['artist'] = $this->artistInterface->getSingleArtist(decrypt($id));
        $data['artistData'] = @$data['artist']->artistData;
        $data['languageSpoken'] = explode(',', @$data['artistData']->language_spoken);
        $data['PaymentMethod'] = explode(',', @$data['artistData']->payment_method);
        $data['wontDo'] = explode(',', @$data['artistData']->wont_do);
        $data['uniqueOfferings'] = explode(',', @$data['artistData']->unique_offerings);
        $data['styles'] = Style::orderBy('id', 'asc')->get();

        $currentSubscription = \App\Models\Subscription::where('user_id', $data['artist']->id)
            ->where('is_plan_active', 1)
            ->latest()
            ->first();

        $planName = 'No Plan';
        $planColor = 'secondary';

        if ($currentSubscription) {
            if ($currentSubscription->tier_state === 'tier_t') {
                $planName = 'Trial';
                $planColor = 'info';
            }
            elseif ($currentSubscription->tier_state === 'tier_l') {
                $planName = 'Limited Access';
                $planColor = 'warning';
            }
            elseif ($currentSubscription->plan_name === 'Starter' || $currentSubscription->plan_name === 'starter') {
                $planName = 'Starter';
                $planColor = 'primary';
            }
            elseif ($currentSubscription->plan_name === 'Premium' || $currentSubscription->plan_name === 'premium') {
                $planName = 'Premium';
                $planColor = 'success';
            }
            elseif ($currentSubscription->plan_name === 'Elite' || $currentSubscription->plan_name === 'elite') {
                $planName = 'Elite';
                $planColor = 'dark';
            }
            else {
                $planName = ucfirst($currentSubscription->plan_name);
                $planColor = 'secondary';
            }
        }

        $data['planName'] = $planName;
        $data['planColor'] = $planColor;

        if ($data['artist'] == 'Not Found') {
            return back()->with('msg', 'No artist found!');
        }
        return view('admin.artist.show', $data);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $data['artist'] = $this->artistInterface->getSingleArtist(decrypt($id));
        $data['artistData'] = @$data['artist']->artistData;
        $data['languageSpoken'] = explode(',', @$data['artistData']->language_spoken);
        $data['PaymentMethod'] = explode(',', @$data['artistData']->payment_method);
        $data['styles'] = Style::orderBy('id', 'asc')->get();
        $data['wontDo'] = !empty($data['artistData']->wont_do)
            ? explode(',', $data['artistData']->wont_do)
            : [];

        $data['uniqueOfferings'] = !empty($data['artistData']->unique_offerings)
            ? explode(',', $data['artistData']->unique_offerings)
            : [];

        // dd($data);
        if ($data['artist'] == 'Not Found') {
            return back()->with('msg', 'No artist found!');
        }

        $artistUser = User::find(@$data['artistData']->artist_id);

        // if ($artistUser && $artistUser->created_by) {
        //     // Referred by someone else → fetch that creator user
        //     $referredUser = User::find($artistUser->created_by);
        //     $data['referredByEmail'] = $referredUser ? $referredUser->email : $artistUser->email;
        // } else {
        //     // No "created_by" → show this artist's own email
        //     $data['referredByEmail'] = $artistUser ? $artistUser->email : null;
        // }

        $referral = Referral::where('referred_user_id', $data['artist']->id)
                            ->where('status', 'Accept')
                            ->first();

        if ($referral) {
            $referringArtist = User::find($referral->artist_id);
            $data['referredByEmail'] = $referringArtist ? $referringArtist->email : null;
        }
        else if (!empty($data['artistData']->referred_by_email) &&
                $data['artistData']->referred_by_email != $data['artist']->email) {
            $data['referredByEmail'] = $data['artistData']->referred_by_email;
        }
        else if ($artistUser && $artistUser->created_by && $artistUser->created_by != 0) {
            $referredUser = User::find($artistUser->created_by);
            $data['referredByEmail'] = $referredUser ? $referredUser->email : null;
        }
        else {
            $data['referredByEmail'] = 'info@tattoome.net'; // Admin email
        }
            //introduction video data
            $data['introductionVideoType'] = @$data['artistData']->introduction_video_type;
            $data['introductionVideo'] = @$data['artistData']->introduction_video;

        return view('admin.artist.edit', $data);
    }

    public function social_media_post(Request $request, string $id)
    {
        $id = decrypt($id);

        $validated = $request->validate([
            'app_id' => 'required|string',
            'app_secret' => 'required|string',
            'facebook_page_id' => 'required|string',
            'facebook_page_name' => 'required|string',
            'instagram_account_id' => 'required|string',
            'instagram_username' => 'required|string',
            'access_token' => 'required|string',
        ]);

        // Update record
        $store = ArtistData::where('id', $id)->update($validated);

        if ($store) {
            // Get the artist data before updating
            $artistData = ArtistData::where('id', $id)->first();
            $artist = User::find($artistData->artist_id);


            // Check if the artist was referred after updating the instagram_account_id
            $this->checkReferredArtistLogin(
                $artist->id,
                $artist->email,
                $artist->phone,
                $validated['instagram_username']
            );
            return redirect()
                ->back()
                ->with('msg', 'Social media credentials updated successfully.');
        }

        return back()->with('msg', 'Some error occurred.');
    }
    /**
     * Check if the artist was referred and update the referral status.
     *
     * @param  int  $userId
     * @param  string  $email
     * @param  string  $phone
     * @param  string  $instaHandle
     * @return void
     */


    protected function checkReferredArtistLogin($userId, $email, $phone, $instaHandle)
    {
        $user = auth()->guard('artists')->user();

        $existingReferral = Referral::where('referred_email', $email)
            ->where('referred_instagram_id', $instaHandle)
            ->where('status','!=','Pending')
            ->first();

        if ($existingReferral) {
            return;
        }

        $referral = Referral::where('referred_email', $email)
            ->where('referred_instagram_id', $instaHandle)
            ->where('status', 'Confirmed')
            ->orderBy('id', 'ASC')
            ->first();

        if (!$referral) {
            $referral = Referral::where('referred_email', $email)
                ->where('referred_instagram_id', $instaHandle)
                ->where('status', 'Pending')
                ->orderBy('id', 'ASC')
                ->first();
        }

        if ($referral) {
            $referral->update([
                'status' => 'Accept',
                'referred_user_id' => $userId,
            ]);
            $this->sendReferralEmails($referral, $user);
        }
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        // ===== MAP DISPLAY FIELDS TO MAIN FIELDS =====
        if (empty($request->bbp_expiration) && !empty($request->bbp_expiration_display)) {
            $request->merge(['bbp_expiration' => $request->bbp_expiration_display]);
        }

        // Map License Expiration Month
        if (empty($request->license_expiration_month) && !empty($request->license_expiration_month_display)) {
            $request->merge(['license_expiration_month' => $request->license_expiration_month_display]);
        }

        // Map License Expiration Year
        if (empty($request->license_expiration_year) && !empty($request->license_expiration_year_display)) {
            $request->merge(['license_expiration_year' => (int) $request->license_expiration_year_display]);
        }

        // ===== CONVERT LICENSE EXPIRATION YEAR TO INTEGER =====
        if ($request->has('license_expiration_year') && !empty($request->license_expiration_year)) {
            $request->merge(['license_expiration_year' => (int) $request->license_expiration_year]);
        }

        // Construct license_expiration from month and year if not present
        if (empty($request->license_expiration) &&
            !empty($request->license_expiration_month) &&
            !empty($request->license_expiration_year)) {
            $lastDay = date('t', mktime(0, 0, 0, $request->license_expiration_month, 1, $request->license_expiration_year));
            $licenseExpiration = $request->license_expiration_year . '-' .
                                 str_pad($request->license_expiration_month, 2, '0', STR_PAD_LEFT) . '-' .
                                 str_pad($lastDay, 2, '0', STR_PAD_LEFT);
            $request->merge(['license_expiration' => $licenseExpiration]);
        }

        // ===== CONVERT BBP EXPIRATION TO PROPER FORMAT =====
        if ($request->has('bbp_expiration') && !empty($request->bbp_expiration)) {
            try {
                // Try to parse as m-d-Y format
                $bbpDate = \Carbon\Carbon::createFromFormat('m-d-Y', $request->bbp_expiration);
                if ($bbpDate) {
                    $request->merge(['bbp_expiration' => $bbpDate->format('Y-m-d')]);
                }
            } catch (\Exception $e) {
                // If it fails, try regular parse
                try {
                    $bbpDate = \Carbon\Carbon::parse($request->bbp_expiration);
                    $request->merge(['bbp_expiration' => $bbpDate->format('Y-m-d')]);
                } catch (\Exception $e2) {
                    // Keep as is
                }
            }
        }

        $request->merge([
            'phone' => preg_replace('/\D/', '', $request->phone)
        ]);

        if ($request->has('email')) {
            $request->merge([
                'email' => strtolower(trim($request->email)),
                'shop_email' => isset($request->shop_email) ? strtolower(trim($request->shop_email)) : null,
                'zelle_email' => isset($request->zelle_email) ? strtolower(trim($request->zelle_email)) : null,
                'referred_by_email' => isset($request->referred_by_email) ? strtolower(trim($request->referred_by_email)) : null
            ]);
        }

        $request->validate([
            'name' => 'required|string',
            // 'email' => 'email|unique:users,email,' . decrypt($id),
            'email' => [
                'nullable',
                'email',
                Rule::unique('users', 'email')->where(function ($query) {
                    return $query->where('type', 'artist');
                })->ignore(decrypt($id)),
            ],
            //'zipcode' => 'required|numeric|min:6',
            'zipcode' => 'required',
            'phone' => ['required', 'regex:/^\d{10}$/'],

            'profile_image' => 'nullable|image|mimes:jpg,jpeg,png',
            'banner_image'  => 'nullable|image|mimes:jpg,jpeg,png',
            'blood_borne'   => 'nullable|file|mimes:pdf,jpg,jpeg,png',
            //'profile_image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            // 'banner_image'  => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            // 'blood_borne'   => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            //'bbp_expiration' => 'nullable|date|after:today|required_if:blood_borne,!=,null',
            'bbp_expiration' => 'nullable|date|required_if:blood_borne,!=,null',

            'language_spoken' => 'required|array|min:1',
            'payment_method' => 'required|array|min:1',
            'shop_website' => 'nullable',
            //'license_expiration' => 'nullable|date|after:today',
            'license_expiration_month' => 'nullable|string|size:2',
            'license_expiration_year' => 'nullable|integer|min:2020|max:2040',
            'license_expiration' => 'nullable|date', // Keep for fallback
            //'license_expiration' => 'nullable|date|after:today', // Keep for fallback

            // NON-MANDATORY Introduction Video validation
            'introduction_video_type' => 'nullable|in:upload,link',
            'introduction_video_file' => [
                'nullable',
                'file',
                'mimes:mp4,mov,avi,wmv,mpeg,webm',
                //'max:51200'
            ],
            'introduction_video' => 'nullable|string|max:2000',
        ], [
            'phone.regex' => 'Phone number must be 10 digits.',
            'language_spoken.required' => 'Please select at least one language.',
            'payment_method.required' => 'Please select at least one payment option.',
            'license_expiration.date' => 'The license expiration must be a valid date.',
            //'license_expiration.after' => 'The license expiration must be a future date.',
            'bbp_expiration.required_if' => 'BBP expiration date is required when a Bloodborne Pathogen Certification is uploaded.',
            'bbp_expiration.date' => 'BBP expiration must be a valid date.',
            //'bbp_expiration.after' => 'BBP expiration must be a future date.',
        ]);

        // ================= USER DATA =================
        $data = [
            'email'     => $request->email,
            'phone'     => $request->phone,
            'address'   => $request->address,
            'address2'  => $request->address2,
            'country'   => $request->country,
            'state'     => $request->state,
            'city'      => $request->city,
            'zipcode'   => $request->zipcode,
            'latitude'  => $request->latitude,
            'longitude' => $request->longitude,
        ];

        // ================= TIME DATA =================
        $timeData = $request->only(
            'sunday_from','sunday_to',
            'monday_from','monday_to',
            'tuesday_from','tuesday_to',
            'wednesday_from','wednesday_to',
            'thrusday_from','thrusday_to',
            'friday_from','friday_to',
            'saterday_from','saterday_to'
        );

        // ================= ARTIST DATA =================
        $artist = $this->artistInterface->getSingleArtist(decrypt($id));
        $artistData = [
            'hourly_rate' => $request->hourly_rate,
            'deposit_amount' => $request->deposit_amount,
            'zelle_email' => $request->zelle_email,
            'zelle_phone' => $request->zelle_phone,
            'referred_by_email' => $request->referred_by_email,
            'paypal_name' => $request->paypal_name,

            'specialty'  => $request->specialty,
            'specialty2' => $request->specialty2,
            'specialty3' => $request->specialty3,
            'specialty4' => $request->specialty4,
            'specialty5' => $request->specialty5,

            'years_in_trade' => $request->years_in_trade,
            'walk_in_welcome' => $request->walk_in_welcome,
            'certified_professionals' => $request->certified_professionals,
            'consultation_available' => $request->consultation_available,

            'language_spoken' => implode(',', (array) $request->language_spoken),
            'payment_method' => implode(',', (array) $request->payment_method),

            'parking' => $request->parking,
            'air_conditioned' => $request->air_conditioned,
            'water_available' => $request->water_available,
            'coffee_available' => $request->coffee_available,
            'mask_worn' => $request->mask_worn,
            'vaccinated_staff' => $request->vaccinated_staff,
            'wheel_chair_accessible' => $request->wheel_chair_accessible,
            'bike_parking' => $request->bike_parking,
            'wifi_available' => $request->wifi_available,
            'artist_of_the_year' => $request->artist_of_the_year,

            'insta_handle' => $request->insta_handle,
            'facebook_handle' => $request->facebook_handle,
            'youtube_handle' => $request->youtube_handle,
            'twitter_handle' => $request->twitter_handle,

            'google_map_api' => $request->google_map_api,
            'yelp_api' => $request->yelp_api,

            'shop_percentage' => $request->shop_percentage,
            'shop_email' => $request->shop_email,
            'shop_name' => $request->shop_name,
            'shop_website' => $request->shop_website,
            'license_expiration' => $request->license_expiration,

            'cc_fees' => $request->cc_fees,
            'cc_fees_percentage' => $request->cc_fees_percentage,

            'wont_do' => implode(',', (array) $request->wont_do) ?? null,
            'unique_offerings' => implode(',', (array) $request->unique_offerings) ?? null,
            'matterport_virtual_tour' => $request->matterport_virtual_tour,
        ];

        // ================= HANDLE INTRODUCTION VIDEO =================
        // Get existing data
        $existingIntroType = $artist->artistData->introduction_video_type ?? null;
        $existingIntroVideo = $artist->artistData->introduction_video ?? null;

        // Initialize with existing values
        $introductionVideoType = $existingIntroType;
        $introductionVideo = $existingIntroVideo;

        // Only update if user selected a type
        if ($request->filled('introduction_video_type')) {
            $introductionVideoType = $request->introduction_video_type;

            if ($request->introduction_video_type === 'upload') {
                if ($request->hasFile('introduction_video_file')) {
                    // Delete old file if it was an upload
                    if ($existingIntroType === 'upload' && $existingIntroVideo) {
                        Storage::disk('public')->delete('IntroductionVideos/' . $existingIntroVideo);
                    }
                    $introductionVideo = time() . '_' . uniqid() . '.' . $request->introduction_video_file->extension();
                    $request->introduction_video_file->storeAs('public/IntroductionVideos', $introductionVideo);
                }
                // If no new file uploaded, keep existing video
            } elseif ($request->introduction_video_type === 'link') {
                $introductionVideo = $request->introduction_video;
            }
        } elseif ($request->has('clear_introduction_video')) {
            // Optional: Handle clear checkbox if you have one
            $introductionVideoType = null;
            $introductionVideo = null;
        }

        // Add to artistData
        $artistData['introduction_video_type'] = $introductionVideoType;
        $artistData['introduction_video'] = $introductionVideo;


        // ================= HANDLE INTRODUCTION VIDEO =================
        /*$existingIntroType = $artist->artistData->introduction_video_type ?? null;
        $existingIntroVideo = $artist->artistData->introduction_video ?? null;
        $introductionVideoType = $existingIntroType;
        $introductionVideo = $existingIntroVideo;

        if ($request->filled('introduction_video_type')) {
            $introductionVideoType = $request->introduction_video_type;

            if ($request->introduction_video_type === 'upload') {
                if ($request->hasFile('introduction_video_file')) {
                    // Delete old video if it exists
                    if ($existingIntroType === 'upload' && $existingIntroVideo && Storage::disk('public')->exists('IntroductionVideos/' . $existingIntroVideo)) {
                        Storage::disk('public')->delete('IntroductionVideos/' . $existingIntroVideo);
                    }

                    // Execute the updated compression logic
                    $introductionVideo = VideoHelper::compressVideo(
                        $request->file('introduction_video_file'),
                        'IntroductionVideos', // Target folder relative to the public disk root
                        50,                   // Strict target size limit ceiling in Megabytes
                        2000                  // Ideal ceiling bitrate limit anchor parameter
                    );

                    if (!$introductionVideo) {
                        return back()->withErrors([
                            'introduction_video_file' => 'Failed to process and compress video. Please check formatting restrictions.'
                        ])->withInput();
                    }
                }
            } elseif ($request->introduction_video_type === 'link') {
                $introductionVideo = $request->introduction_video;
            }
        } elseif ($request->has('clear_introduction_video')) {
            $introductionVideoType = null;
            $introductionVideo = null;
        }

        $artistData['introduction_video_type'] = $introductionVideoType;
        $artistData['introduction_video'] = $introductionVideo;*/

        // ================= CLOSED DAYS =================
        $close = $request->only(
            'sunday_close',
            'monday_close',
            'tuesday_close',
            'wednesday_close',
            'thrusday_close',
            'friday_close',
            'saterday_close'
        );

        // ================= FILE UPLOADS =================
        /*if ($request->hasFile('profile_image')) {
            $name = time() . '_' . uniqid() . '.' . $request->profile_image->extension();
            $request->profile_image->storeAs('public/ProfileImage', $name);
            $data['profile_image'] = $name;
        }
        if ($request->hasFile('banner_image')) {
            $name = time() . '_' . uniqid() . '.' . $request->banner_image->extension();
            $request->banner_image->storeAs('public/BannerImage', $name);
            $data['banner_image'] = $name;
        }

        if ($request->hasFile('blood_borne')) {
            $name = time() . '_' . $request->blood_borne->getClientOriginalName();
            //$request->blood_borne->move(public_path('uploads/blood_borne'), $name);
            $request->blood_borne->storeAs('public/blood_borne', $name);
            $artistData['blood_borne'] = $name;
        }

        if ($request->hasFile('zelle_qr_code')) {
            $name = time() . '_' . $request->zelle_qr_code->getClientOriginalName();
            //$request->zelle_qr_code->move(public_path('uploads/zelle_qr'), $name);
            $request->zelle_qr_code->storeAs('public/zelle_qr', $name);
            $artistData['zelle_qr_code'] = $name;
        }

        */

        if ($request->hasFile('profile_image')) {
            if ($artist->profile_image && Storage::disk('public')->exists('ProfileImage/' . $artist->profile_image)) {
                Storage::disk('public')->delete('ProfileImage/' . $artist->profile_image);
            }

            $data['profile_image'] = ImageHelper::resizeToMaxSize(
                $request->file('profile_image'),
                'public/ProfileImage', // or just 'ProfileImage'
                500
            );
        }

        if ($request->hasFile('zelle_qr_code')) {
            if ($artist->artistData->zelle_qr_code && Storage::disk('public')->exists('zelle_qr/' . $artist->artistData->zelle_qr_code)) {
                Storage::disk('public')->delete('zelle_qr/' . $artist->artistData->zelle_qr_code);
            }

            $artistData['zelle_qr_code'] = ImageHelper::resizeToMaxSize(
                $request->file('zelle_qr_code'),
                'public/zelle_qr', // or just 'zelle_qr'
                500
            );
        }


        if ($request->hasFile('banner_image')) {
            if ($artist->banner_image && Storage::disk('public')->exists('BannerImage/' . $artist->banner_image)) {
                Storage::disk('public')->delete('BannerImage/' . $artist->banner_image);
            }

            $data['banner_image'] = ImageHelper::resizeToMaxSize(
                $request->file('banner_image'),
                'public/BannerImage', // or just 'BannerImage'
                500
            );
        }

        if ($request->hasFile('blood_borne')) {

            if ($artist->artistData->blood_borne && Storage::disk('public')->exists('blood_borne/' . $artist->artistData->blood_borne)) {
                Storage::disk('public')->delete('blood_borne/' . $artist->artistData->blood_borne);
            }

            $artistData['blood_borne'] = ImageHelper::resizeToMaxSize(
                $request->file('blood_borne'),
                'public/blood_borne', // or just 'blood_borne'
                500
            );
        }

        if ($request->has('bbp_expiration')) {
            try {
                $artistData['bbp_expiration'] = \Carbon\Carbon::createFromFormat('m-d-Y', $request->bbp_expiration)->format('Y-m-d');
            } catch (\Exception $e) {
                $artistData['bbp_expiration'] = \Carbon\Carbon::parse($request->bbp_expiration)->format('Y-m-d');
            }
        }

        if ($request->has('license_expiration_month') && $request->has('license_expiration_year')) {
            $artistData['license_expiration'] = $this->getLastDayOfMonth(
                $request->license_expiration_month,
                $request->license_expiration_year
            );
        } elseif ($request->has('license_expiration')) {
            // Fallback for existing implementations
            try {
                $artistData['license_expiration'] = \Carbon\Carbon::createFromFormat('m-d-Y', $request->license_expiration)->format('Y-m-d');
            } catch (\Exception $e) {
                $artistData['license_expiration'] = \Carbon\Carbon::parse($request->license_expiration)->format('Y-m-d');
            }
        }


        // ================= STUDIO ADMIN PASSWORD =================
        // Only changed when a new password is typed; stored hashed. Login = shop_email + this password.
        unset($artistData['shop_password']);
        if ($request->filled('shop_password')) {
            $shopEmail = strtolower(trim((string) $request->shop_email));
            $studioPassword = (string) $request->shop_password;

            if ($shopEmail === '') {
                return back()->withErrors(['shop_password' => 'Please enter the Shop/Studio Email first - the Studio Admin signs in with it.'])->withInput();
            }
            if (strlen($studioPassword) < 6) {
                return back()->withErrors(['shop_password' => 'Studio Admin Password must be at least 6 characters.'])->withInput();
            }

            // Several artists can share one studio email: each needs a different password,
            // otherwise the login could not tell which artist's dashboard to open.
            $usedBySameStudio = \App\Models\ArtistData::whereRaw('LOWER(shop_email) = ?', [$shopEmail])
                ->where('artist_id', '!=', decrypt($id))
                ->whereNotNull('shop_password')
                ->pluck('shop_password')
                ->contains(fn ($hash) => \Illuminate\Support\Facades\Hash::check($studioPassword, $hash));
            if ($usedBySameStudio) {
                return back()->withErrors(['shop_password' => 'Another artist at this studio email already uses this password. Please choose a different one.'])->withInput();
            }

            $artistData['shop_password'] = \Illuminate\Support\Facades\Hash::make($studioPassword);
        }

        // ================= UPDATE =================
        try {
            $update = $this->artistInterface->updateArtist(
                $data,
                decrypt($id),
                $timeData,
                $artistData,
                $close
            );

            return $update
                ? back()->with('msg', 'Artist information updated successfully.')
                : back()->with('msg', 'No artist found.');

        } catch (QueryException $e) {
            if ($e->errorInfo[1] == 1062 && str_contains($e->getMessage(), 'users_email_unique')) {
                return back()->withErrors(['msg' => 'The email address is already in use.'])->withInput();
            }
            return back()->withErrors(['msg' => 'An error occurred. Please try again later.'])->withInput();
        }
    }

    public function updatePassword(Request $request, User $artist)
    {
        $request->validate([
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]/'
            ]
        ], [
            'password.required' => 'Password is required',
            'password.min' => 'Password must be at least 8 characters',
            'password.confirmed' => 'Password confirmation does not match',
            'password.regex' => 'Password must contain at least one uppercase letter, one lowercase letter, one number and one special character'
        ]);

        $artist->update([
            'password' => Hash::make($request->password)
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Password updated successfully!'
        ], 200);
    }

    public function checkEmail(Request $request)
    {
        $email = $request->input('email');

        // Check users table for specific type
        $existingUser = User::where('email', $email)
            ->where('type', '!=', 'customer')
            ->first();
        if ($existingUser) {
            $typeLabel = ucfirst($existingUser->type);
            return response()->json(['exists' => true, 'message' => "This email is already registered as a {$typeLabel} account."]);
        }

        // Check sales table
        $existsInSales = \App\Models\Sales::where('email', $email)->exists();
        if ($existsInSales) {
            return response()->json(['exists' => true, 'message' => 'This email is already registered in Sales table.']);
        }

        return response()->json(['exists' => false]);
    }

    public function checkEmailEdit(Request $request)
    {
        $email = $request->input('email');
        $currentArtistId = $request->input('current_artist_id');

        // Check users table for specific type (excluding current artist)
        $existingUser = User::where('email', $email)
            ->where('type', '!=', 'customer')
            ->where(function ($query) use ($currentArtistId) {
                $query->where('type', '!=', 'artist')
                      ->orWhere('id', '!=', $currentArtistId);
            })
            ->first();
        if ($existingUser) {
            $typeLabel = ucfirst($existingUser->type);
            return response()->json(['exists' => true, 'message' => "This email is already registered as a {$typeLabel} account."]);
        }

        // Check sales table
        $existsInSales = \App\Models\Sales::where('email', $email)->exists();
        if ($existsInSales) {
            return response()->json(['exists' => true, 'message' => 'This email is already registered in Sales table.']);
        }

        return response()->json(['exists' => false]);
    }

    public function checkUsername(Request $request)
    {
        $username = $request->input('username');
        $exists = User::where('username', $username)->exists();

        return response()->json(['exists' => $exists]);
    }

    public function checkUsernameEdit(Request $request)
    {
        $username = $request->input('username');
        $currentArtistId = $request->input('current_artist_id');

        $exists = User::where('username', $username)
            ->where('id', '!=', $currentArtistId)
            ->exists();

        return response()->json(['exists' => $exists]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $delete = $this->artistInterface->deleteArtist(decrypt($id));
        if ($delete) {
            return back()->with('msg', 'Artist has been deleted successfully with his all artworks .');
        } elseif ($delete == 'No data') {
            return back()->with('msg', 'No artwork found.');
        }
    }

    public function accounthold($id)
    {
        // Retrieve the current status of account_hold
        $user = User::find($id);

        // Toggle the account_hold value
        $user->account_hold = $user->account_hold == 1 ? 0 : 1;

        // Save the updated status
        $user->save();

        // Determine the message based on the new account_hold status
        $message = $user->account_hold == 1 ? 'Account is now hold.' : 'Account hold has been released.';

        // Redirect with a success message
        return back()->with('msg', $message);
    }


    public function allArtistList(Request $request)
    {
        $fetchAllartists = $this->artistInterface->fetchAllArtists();
        $styles = $this->styleInterface->getAllStyle();
        $placements = $this->placementInterface->getAllPlacements();
        $subjects = $this->subjectInterface->getAllSubjects();

        $distanceOptions = [
            25 => '25 Miles',
            50 => '50 Miles',
            75 => '75 Miles',
            100 => '100 Miles'
        ];

        // Determine filter type (default: artist)
        $filterType = $request->input('filter_type', 'artist');


        $filters = [
            'artist_name' => $request->input('artist_name', ''),
            'zip_code' => $request->input('zip_code', ''),
            //'distance' => $request->input('distance', '25'),
            'distance' => $request->input('distance', '50'),
            'style' => $request->input('style', ''),
            'subject' => $request->input('subject', ''),
            'placement' => $request->input('placement', ''),
            'page' => 1,
            'per_page' => 12,
            'filter_type' => $filterType,
        ];

        // Store the original ZIP code for later use
        $originalZipCode = $filters['zip_code'];

        // Step 1: Try to get lat/long from ZIP code
        if (!empty($originalZipCode)) {
            $geoData = $this->getLatLongFromZip($originalZipCode);
            if ($geoData) {
                $filters['latitude'] = $geoData['lat'];
                $filters['longitude'] = $geoData['lng'];
            }
        }

        $artists = $this->artistInterface->getFilteredArtistsWeb($filters, $filters['filter_type']);
        $activeFilters = $this->getActiveFilters($filters);

        // Step 2: If no artists found, search by address (for artists without ZIP codes)
        if ($artists->isEmpty() && !empty($originalZipCode)) {
            // Remove ZIP-based filters to search by address
            unset($filters['zip_code'], $filters['latitude'], $filters['longitude']);

            // Fetch all artists (without location filters)
            $allArtists = $this->artistInterface->getFilteredArtistsWeb($filters, $filters['filter_type']);

            // Filter artists by the original ZIP code (using their address)
            $filteredArtists = $allArtists->filter(function ($artist) use ($originalZipCode) {
                if (empty($artist->address)) {
                    return false; // Skip if no address
                }

                // Check if the artist's address contains the original ZIP code
                return strpos($artist->address, $originalZipCode) !== false;
            });

            // If still no artists, try to geocode their addresses
            if ($filteredArtists->isEmpty() && !$allArtists->isEmpty()) {
                $filteredArtists = $allArtists->map(function ($artist) use ($originalZipCode) {
                    if (empty($artist->latitude) || empty($artist->longitude)) {
                        if (!empty($artist->address)) {
                            $geoData = $this->getLatLongFromAddress($artist->address);
                            if ($geoData) {
                                $artist->latitude = $geoData['lat'];
                                $artist->longitude = $geoData['lng'];
                            }
                        }
                    }
                    return $artist;
                })->filter(function ($artist) use ($originalZipCode) {
                    // Re-check if the artist's address contains the original ZIP code
                    return !empty($artist->address) &&
                        strpos($artist->address, $originalZipCode) !== false;
                });
            }

            $artists = $filteredArtists;
        }

        return view('artists.direct-access-page.profile-list', compact(
            'fetchAllartists',
            'artists',
            'styles',
            'placements',
            'subjects',
            'distanceOptions',
            'filters',
            'activeFilters',
            'filterType',
        ));
    }

    public function loadMoreArtists(Request $request)
    {
        // echo "<pre>";print_r($request->all());exit;
        $page = $request->input('page', 1);

        // Determine filter type (default: artist)
        $filterType = $request->input('filter_type', 'artist');


        $filters = [
            'artist_name' => $request->input('artist_name', ''),
            'zip_code' => $request->input('zip_code', ''),
            'distance' => $request->input('distance', ''),
            'style' => $request->input('style', ''),
            'subject' => $request->input('subject', ''),
            'placement' => $request->input('placement', ''),
            'page' => $page,
            'per_page' => 12,
            'filter_type' => $filterType,
        ];

        if (strpos($filters['distance'], 'Miles') !== false) {
            $filters['distance'] = str_replace('Miles', '', $filters['distance']);
        }

        // Store the original ZIP code for later use
        $originalZipCode = $filters['zip_code'];

        // Step 1: Try to get lat/long from ZIP code
        if (!empty($originalZipCode)) {
            $geoData = $this->getLatLongFromZip($originalZipCode);
            if ($geoData) {
                $filters['latitude'] = $geoData['lat'];
                $filters['longitude'] = $geoData['lng'];
            }
        }

        $artists = $this->artistInterface->getFilteredArtistsWeb($filters, $filters['filter_type']);
        $activeFilters = $this->getActiveFilters($filters);

        // Step 2: If no artists found, search by address (for artists without ZIP codes)
        if ($artists->isEmpty() && !empty($originalZipCode)) {
            // Remove ZIP-based filters to search by address
            unset($filters['zip_code'], $filters['latitude'], $filters['longitude']);

            // Fetch all artists (without location filters)
            $allArtists = $this->artistInterface->getFilteredArtistsWeb($filters, $filters['filter_type']);

            // Filter artists by the original ZIP code (using their address)
            $filteredArtists = $allArtists->filter(function ($artist) use ($originalZipCode) {
                if (empty($artist->address)) {
                    return false; // Skip if no address
                }

                // Check if the artist's address contains the original ZIP code
                return strpos($artist->address, $originalZipCode) !== false;
            });

            // If still no artists, try to geocode their addresses
            if ($filteredArtists->isEmpty() && !$allArtists->isEmpty()) {
                $filteredArtists = $allArtists->map(function ($artist) use ($originalZipCode) {
                    if (empty($artist->latitude) || empty($artist->longitude)) {
                        if (!empty($artist->address)) {
                            $geoData = $this->getLatLongFromAddress($artist->address);
                            if ($geoData) {
                                $artist->latitude = $geoData['lat'];
                                $artist->longitude = $geoData['lng'];
                            }
                        }
                    }
                    return $artist;
                })->filter(function ($artist) use ($originalZipCode) {
                    // Re-check if the artist's address contains the original ZIP code
                    return !empty($artist->address) &&
                        strpos($artist->address, $originalZipCode) !== false;
                });
            }

            //$artists = $filteredArtists;
            // Convert the filtered collection to a paginator
            $artists = new \Illuminate\Pagination\LengthAwarePaginator(
                $filteredArtists->forPage($page, $filters['per_page']),
                $filteredArtists->count(),
                $filters['per_page'],
                $page,
                ['path' => \Illuminate\Pagination\Paginator::resolveCurrentPath()]
            );
        }
        // echo "<pre>";print_r();exit;

        return response()->json([
            'artists' => $artists->items(), // Only call items() if $artists is a paginator
            'hasMore' => $artists->hasMorePages(),
            'total' => $artists->total(),
            'currentCount' => count($artists->items()),
            'activeFilters' => $activeFilters,
            'filter_type' => $filterType,
        ]);
    }

    private function getActiveFilters($filters)
    {
        $active = [];
        if (!empty($filters['artist_name'])) $active['artist_name'] = $filters['artist_name'];
        if (!empty($filters['zip_code'])) $active['zip_code'] = $filters['zip_code'];
        if (!empty($filters['distance'])) $active['distance'] = $filters['distance'] . ' Miles';
        if (!empty($filters['style'])) {
            $style = $this->styleInterface->getStyleById($filters['style']);
            $active['style'] = $style ? $style->title : $filters['style'];
        }
        if (!empty($filters['subject'])) {
            $subject = $this->subjectInterface->getSubjectById($filters['subject']);
            $active['subject'] = $subject ? $subject->title : $filters['subject'];
        }
        if (!empty($filters['placement'])) {
            $placement = $this->placementInterface->getPlacementById($filters['placement']);
            $active['placement'] = $placement ? $placement->title : $filters['placement'];
        }
        return $active;
    }



    /**
     * Convert ZIP code to latitude/longitude
     */
    protected function getLatLongFromZip($zipCode)
    {
        //$apiKey = env('GOOGLE_MAPS_API_KEY');
        $apiKey = (string) config('services.google.maps_key');
        $url = "https://maps.googleapis.com/maps/api/geocode/json?address={$zipCode}&key={$apiKey}";
        $response = file_get_contents($url);
        $data = json_decode($response, true);
        //echo "<pre>";print_r($data);exit;
        if ($data['status'] === 'OK') {
            return [
                'lat' => $data['results'][0]['geometry']['location']['lat'],
                'lng' => $data['results'][0]['geometry']['location']['lng']
            ];
        }
        return null;
    }

    /**
 * Convert full address to latitude / longitude
 */
    protected function getLatLongFromAddress(string $address): ?array
    {
        if (empty($address)) {
            return null;
        }

        //$apiKey = env('GOOGLE_MAPS_API_KEY'); // secure
        $apiKey = (string) config('services.google.maps_key');
        $encodedAddress = urlencode($address);

        $url = "https://maps.googleapis.com/maps/api/geocode/json?address={$encodedAddress}&key={$apiKey}";

        $response = @file_get_contents($url);
        if ($response === false) {
            return null;
        }

        $data = json_decode($response, true);

        if (!empty($data['status']) && $data['status'] === 'OK') {
            return [
                'lat' => $data['results'][0]['geometry']['location']['lat'],
                'lng' => $data['results'][0]['geometry']['location']['lng'],
            ];
        }

        return null;
    }


    /**
     * Logic for "No Results Found" scenario
     */
    protected function getNoResultsLogic($filters)
    {
        $logic = [];
        $logic[] = [
            'action' => 'Expand Radius to 50 miles more',
            'filter' => 'radius',
            'value' => $filters['distance'] + 50
        ];
        $logic[] = [
            'action' => 'Remove Style Filter',
            'filter' => 'styles',
            'value' => null
        ];
        $logic[] = [
            'action' => 'Remove Placement filter',
            'filter' => 'placements',
            'value' => null
        ];
        $logic[] = [
            'action' => 'Expand Radius to 100 miles more',
            'filter' => 'radius',
            'value' => $filters['distance'] + 100
        ];
        $logic[] = [
            'action' => 'Remove Subject',
            'filter' => 'subjects',
            'value' => null
        ];
        $logic[] = [
            'action' => 'No Results Found - We are always Adding More Artists to our Database',
            'filter' => null,
            'value' => null
        ];
        return $logic;
    }

    /**
     * Check if any filters are active
     */
    private function hasActiveFilters($filters)
    {
        return !empty($filters['artist_name']) ||
               !empty($filters['location']) ||
               !empty($filters['zip_code']) ||
               !empty($filters['distance']) ||
               !empty($filters['styles']) ||
               !empty($filters['placements']) ||
               !empty($filters['subjects']);
    }


    public function resetFilters(Request $request)
    {
        $defaultFilters = [
            'artist_name' => '',
            'location' => [],
            'zip_code' => '',
            'distance' => '',
            'style' => null,
            'placement' => null,
            'subject' => null,
            'min_hourly_rate' => null,
            'max_hourly_rate' => null,
            'min_years_in_trade' => null,
            'max_years_in_trade' => null,
            'special_services' => [],
            'languages' => [],
            'sort_by' => 'name_asc',
            'per_page' => 12
        ];

        $request->session()->put('artist_filters', $defaultFilters);
        return response()->json(['success' => true]);
    }


    /**
     * Show artist details page
     */
    public function showArtist($username)
    {

        //$apiKey = env('GOOGLE_MAPS_API_KEY');
        $apiKey = (string) config('services.google.maps_key');
        $artist = $this->artistInterface->getArtistByUsername($username);

        if (!$artist) {
            // return view('artists.not-found', [
            //     'message' => 'Artist not found'
            // ]);
            return view('artists.direct-access-page.not-found', [
                'message' => 'Artist not found'
            ]);
        }

        // Get artist's specialties
        $specialties = [];
        if ($artist->artistData) {
            for ($i = 1; $i <= 5; $i++) {
                $specialtyField = "specialty" . ($i > 1 ? $i : "");
                if (!empty($artist->artistData->$specialtyField)) {
                    $style = $this->styleInterface->getStyleById($artist->artistData->$specialtyField);
                    if ($style) {
                        $specialties[] = [
                            'id' => $style->id,
                            'name' => $style->title
                        ];
                    }
                }
            }
        }


        // Get artist's artworks
        //$artworks = $artist->artworks()->paginate(10);
        // Artist page- show artwork is_private-0 on artist detail page
        $artworks = $artist->artworks()->public()->orderBy('created_at', 'desc')->paginate(10);

        // Get artist's banners
        $banners = $artist->bannerImages;

        // Get artist's banners and filter by date
        $banners = $artist->bannerImages;
        $currentDate = now('America/Los_Angeles')->toDateString(); // Get current date in YYYY-MM-DD format

        // Filter banners: only include those where current date is between from_date and to_date
        $filteredBanners = $banners->filter(function ($banner) use ($currentDate) {
            return (
                ($banner->from_date <= $currentDate) &&
                ($banner->to_date >= $currentDate)
            );
        });

        // If no filtered banners, use a default banner logic
        $displayBanners = $filteredBanners->isNotEmpty() ? $filteredBanners : null;


        // Get artist's carousels using the new method
        //$carousels = $this->artistInterface->getArtistCarousels($artist->id);

        // Get artist's carousels and filter by date
        $get_carousels = $this->artistInterface->getArtistCarousels($artist->id);
        $currentDate = now('America/Los_Angeles')->toDateString(); // Get current date in YYYY-MM-DD format

        // Filter carousels: only include those where current date is between from_date and to_date
        $filteredCarousels = $get_carousels->filter(function ($carousel) use ($currentDate) {
            return (
                ($carousel->from_date <= $currentDate) &&
                ($carousel->to_date >= $currentDate)
            );
        });


        // If no filtered carousels, use a default logic or empty collection
        $carousels = $filteredCarousels->isNotEmpty() ? $filteredCarousels : collect();
        // echo "<pre>";print_r($carousels);exit;

        // Get time table data
        $timeTable = $artist->timeData;

        // Prepare amenities list
        $amenities = [
            'air_conditioned' => $artist->artistData->air_conditioned ?? 'no',
            'water_available' => $artist->artistData->water_available ?? 'no',
            'coffee_available' => $artist->artistData->coffee_available ?? 'no',
            'mask_worn' => $artist->artistData->mask_worn ?? 'no',
            'vaccinated_staff' => $artist->artistData->vaccinated_staff ?? 'no',
            'wheel_chair_accessible' => $artist->artistData->wheel_chair_accessible ?? 'no',
            'bike_parking' => $artist->artistData->bike_parking ?? 'no',
            'wifi_available' => $artist->artistData->wifi_available ?? 'no',
            'artist_of_the_year' => $artist->artistData->artist_of_the_year ?? 'no',
            'walk_in_welcome' => $artist->artistData->walk_in_welcome ?? 'no',
            'certified_professionals' => $artist->artistData->certified_professionals ?? 'no',
            'consultation_available' => $artist->artistData->consultation_available ?? 'no',
            'parking' => $artist->artistData->parking ?? 'no'
        ];

        // Prepare social media links
        $socialMedia = [
            'insta_handle' => $artist->artistData->insta_handle ?? '#',
            'facebook_handle' => $artist->artistData->facebook_handle ?? '#',
            'youtube_handle' => $artist->artistData->youtube_handle ?? '#',
            'twitter_handle' => $artist->artistData->twitter_handle ?? '#',
            'google_map_api' => $artist->artistData->google_map_api ?? '#',
            'yelp_api' => $artist->artistData->yelp_api ?? '#',
            'shop_email' => $artist->artistData->shop_email ?? '#'
        ];

        // Prepare payment methods
        $paymentMethods = [];
        if (!empty($artist->artistData->payment_method)) {
            $paymentMethods = explode(',', $artist->artistData->payment_method);
        }

        // Prepare languages spoken
        $languagesSpoken = [];
        if (!empty($artist->artistData->language_spoken)) {
            $languagesSpoken = explode(',', $artist->artistData->language_spoken);
        }

        // Prepare unique offerings
        $uniqueOfferings = [];
        if (!empty($artist->artistData->unique_offerings)) {
            $uniqueOfferings = explode(',', $artist->artistData->unique_offerings);
        }

        // Prepare won't do list
        $wontDo = [];
        if (!empty($artist->artistData->wont_do)) {
            $wontDo = explode(',', $artist->artistData->wont_do);
        }

        // Prepare opening hours
        $openingHours = [
            'sunday'     => ['from' => null, 'to' => null, 'closed' => true],
            'monday'     => ['from' => null, 'to' => null, 'closed' => true],
            'tuesday'    => ['from' => null, 'to' => null, 'closed' => true],
            'wednesday'  => ['from' => null, 'to' => null, 'closed' => true],
            'thursday'   => ['from' => null, 'to' => null, 'closed' => true],
            'friday'     => ['from' => null, 'to' => null, 'closed' => true],
            'saturday'   => ['from' => null, 'to' => null, 'closed' => true]
        ];

        // If timeTable exists, override defaults
        if ($timeTable) {
            $openingHours = [
                'sunday'    => [
                    'from'   => $timeTable->sunday_from,
                    'to'     => $timeTable->sunday_to,
                    'closed' => ($timeTable->sunday_from === '00:00' && $timeTable->sunday_to === '00:00')
                ],
                'monday'    => [
                    'from'   => $timeTable->monday_from,
                    'to'     => $timeTable->monday_to,
                    'closed' => ($timeTable->monday_from === '00:00' && $timeTable->monday_to === '00:00')
                ],
                'tuesday'   => [
                    'from'   => $timeTable->tuesday_from,
                    'to'     => $timeTable->tuesday_to,
                    'closed' => ($timeTable->tuesday_from === '00:00' && $timeTable->tuesday_to === '00:00')
                ],
                'wednesday' => [
                    'from'   => $timeTable->wednesday_from,
                    'to'     => $timeTable->wednesday_to,
                    'closed' => ($timeTable->wednesday_from === '00:00' && $timeTable->wednesday_to === '00:00')
                ],
                'thursday'  => [
                    'from'   => $timeTable->thrusday_from,  // Fixed to match DB column
                    'to'     => $timeTable->thrusday_to,    // Fixed to match DB column
                    'closed' => ($timeTable->thrusday_from === '00:00' && $timeTable->thrusday_to === '00:00')
                ],
                'friday'    => [
                    'from'   => $timeTable->friday_from,
                    'to'     => $timeTable->friday_to,
                    'closed' => ($timeTable->friday_from === '00:00' && $timeTable->friday_to === '00:00')
                ],
                'saturday'  => [
                    'from'   => $timeTable->saterday_from,  // Fixed to match DB column
                    'to'     => $timeTable->saterday_to,    // Fixed to match DB column
                    'closed' => ($timeTable->saterday_from === '00:00' && $timeTable->saterday_to === '00:00')
                ]
            ];
        }


        // Prepare Google Map URL
        $googleMapUrl = '';
        if (!empty($artist->address)) {
            $address = urlencode($artist->address);
            $googleMapUrl = "https://www.google.com/maps/embed/v1/place?key={$apiKey}&q=$address";
        }


        //Artist Badges
        // Fetch the highest active subscription plan for the artist
        $highestPlanSubscription = Subscription::where('user_id', $artist->id)
            ->where('is_plan_active', 1)
            ->where('status', 'Paid')
            ->orderBy('subscription_plan', 'DESC')
            ->first();

        // Get the highest plan price from database
        $highestPlanPrice = SubscriptionPlan::max('price');

        $isBbpCompliant = false;
        $isLicensed  = false;
        $isTopRated = false;

        // Check BBP and License expiration (with null safety)
        $currentDate = now('America/Los_Angeles');

        if ($artist->artistData) {
            // Check BBP compliance: expiration exists AND is in the future
            $isBbpCompliant = (
                !empty($artist->artistData->bbp_expiration) &&
                $currentDate->lte($artist->artistData->bbp_expiration)
            );

            // Check License compliance: expiration exists AND is in the future
            $isLicensed = (
                !empty($artist->artistData->license_expiration) &&
                $currentDate->lte($artist->artistData->license_expiration)
            );
        }

        // Fetch the highest active subscription plan for the artist
        $highestSubscription = Subscription::where('user_id', $artist->id)
            ->where('is_plan_active', 1)
            ->orderBy('id', 'DESC')
            ->first();

        $tier1Price = SubscriptionPlan::where('id', 1)->value('price') ?? '25';
        $tier2Price = SubscriptionPlan::where('id', 2)->value('price') ?? '50';

        $isOnTrial = false;
        $trialDaysLeft = 0;
        $hasTier2OrHigher = false;

        if ($highestSubscription) {
            if ($highestSubscription->plan_name == 'Limited' && $highestSubscription->status == 'Active') {
                $isOnTrial = true;
                $hasTier2OrHigher = true;
                $trialDaysLeft = Carbon::now()->diffInDays($highestSubscription->expires_at);
            }
            elseif ($highestSubscription->subscription_plan >= $tier2Price && in_array($highestSubscription->status, ['Paid', 'Processing Payment'])) {
                $hasTier2OrHigher = true;
            }
        }

        if ($highestSubscription) {
            $isTopRated = $isOnTrial || ($highestSubscription->subscription_plan >= $tier2Price && in_array($highestSubscription->status, ['Paid', 'Processing Payment']));
        }

        // Check if artist has EXACTLY Tier 2 plan (not higher, not lower)
        $hasTier2 = ($highestSubscription && $highestSubscription->subscription_plan == $tier2Price);

        // active travel destinations
        $activeTravels = $this->travelInterface->getActiveTravelDestinations($artist->id);

        //return view('artists.show', compact(
        return view('artists.direct-access-page.artist-detail', compact(
            'artist',
            'specialties',
            'artworks',
            'banners',
            'displayBanners',
            'carousels',
            'amenities',
            'socialMedia',
            'paymentMethods',
            'languagesSpoken',
            'uniqueOfferings',
            'wontDo',
            'openingHours',
            'googleMapUrl',
            'isTopRated',
            'isBbpCompliant',
            'isLicensed',
            'hasTier2OrHigher',
            'hasTier2',
            'activeTravels',
            'isOnTrial',
            'trialDaysLeft'
            // 'introductionVideoType',
            // 'introductionVideo',

        ));
    }
    public function showArtist_bk($username)
    {
        //$apiKey = env('GOOGLE_MAPS_API_KEY');
        $apiKey = (string) config('services.google.maps_key');
        $artist = $this->artistInterface->getArtistByUsername($username);

        if (!$artist) {
            // return view('artists.not-found', [
            //     'message' => 'Artist not found'
            // ]);
            return view('artists.direct-access-page.not-found', [
                'message' => 'Artist not found'
            ]);
        }

        // Get artist's specialties
        $specialties = [];
        if ($artist->artistData) {
            for ($i = 1; $i <= 5; $i++) {
                $specialtyField = "specialty" . ($i > 1 ? $i : "");
                if (!empty($artist->artistData->$specialtyField)) {
                    $style = $this->styleInterface->getStyleById($artist->artistData->$specialtyField);
                    if ($style) {
                        $specialties[] = [
                            'id' => $style->id,
                            'name' => $style->title
                        ];
                    }
                }
            }
        }


        // Get artist's artworks
        //$artworks = $artist->artworks()->paginate(10);
        // Artist page- show artwork is_private-0 on artist detail page
        $artworks = $artist->artworks()->public()->paginate(10);

        // Get artist's banners
        $banners = $artist->bannerImages;

        // Get artist's banners and filter by date
        $banners = $artist->bannerImages;
        $currentDate = now('America/Los_Angeles')->toDateString(); // Get current date in YYYY-MM-DD format

        // Filter banners: only include those where current date is between from_date and to_date
        $filteredBanners = $banners->filter(function ($banner) use ($currentDate) {
            return (
                ($banner->from_date <= $currentDate) &&
                ($banner->to_date >= $currentDate)
            );
        });

        // If no filtered banners, use a default banner logic
        $displayBanners = $filteredBanners->isNotEmpty() ? $filteredBanners : null;


        // Get artist's carousels using the new method
        //$carousels = $this->artistInterface->getArtistCarousels($artist->id);

        // Get artist's carousels and filter by date
        $get_carousels = $this->artistInterface->getArtistCarousels($artist->id);
        $currentDate = now('America/Los_Angeles')->toDateString(); // Get current date in YYYY-MM-DD format

        // Filter carousels: only include those where current date is between from_date and to_date
        $filteredCarousels = $get_carousels->filter(function ($carousel) use ($currentDate) {
            return (
                ($carousel->from_date <= $currentDate) &&
                ($carousel->to_date >= $currentDate)
            );
        });


        // If no filtered carousels, use a default logic or empty collection
        $carousels = $filteredCarousels->isNotEmpty() ? $filteredCarousels : collect();
        // echo "<pre>";print_r($carousels);exit;

        // Get time table data
        $timeTable = $artist->timeData;

        // Prepare amenities list
        $amenities = [
            'air_conditioned' => $artist->artistData->air_conditioned ?? 'no',
            'water_available' => $artist->artistData->water_available ?? 'no',
            'coffee_available' => $artist->artistData->coffee_available ?? 'no',
            'mask_worn' => $artist->artistData->mask_worn ?? 'no',
            'vaccinated_staff' => $artist->artistData->vaccinated_staff ?? 'no',
            'wheel_chair_accessible' => $artist->artistData->wheel_chair_accessible ?? 'no',
            'bike_parking' => $artist->artistData->bike_parking ?? 'no',
            'wifi_available' => $artist->artistData->wifi_available ?? 'no',
            'artist_of_the_year' => $artist->artistData->artist_of_the_year ?? 'no',
            'walk_in_welcome' => $artist->artistData->walk_in_welcome ?? 'no',
            'certified_professionals' => $artist->artistData->certified_professionals ?? 'no',
            'consultation_available' => $artist->artistData->consultation_available ?? 'no',
            'parking' => $artist->artistData->parking ?? 'no'
        ];

        // Prepare social media links
        $socialMedia = [
            'insta_handle' => $artist->artistData->insta_handle ?? '#',
            'facebook_handle' => $artist->artistData->facebook_handle ?? '#',
            'youtube_handle' => $artist->artistData->youtube_handle ?? '#',
            'twitter_handle' => $artist->artistData->twitter_handle ?? '#',
            'google_map_api' => $artist->artistData->google_map_api ?? '#',
            'yelp_api' => $artist->artistData->yelp_api ?? '#',
            'shop_email' => $artist->artistData->shop_email ?? '#'
        ];

        // Prepare payment methods
        $paymentMethods = [];
        if (!empty($artist->artistData->payment_method)) {
            $paymentMethods = explode(',', $artist->artistData->payment_method);
        }

        // Prepare languages spoken
        $languagesSpoken = [];
        if (!empty($artist->artistData->language_spoken)) {
            $languagesSpoken = explode(',', $artist->artistData->language_spoken);
        }

        // Prepare unique offerings
        $uniqueOfferings = [];
        if (!empty($artist->artistData->unique_offerings)) {
            $uniqueOfferings = explode(',', $artist->artistData->unique_offerings);
        }

        // Prepare won't do list
        $wontDo = [];
        if (!empty($artist->artistData->wont_do)) {
            $wontDo = explode(',', $artist->artistData->wont_do);
        }

        // Prepare opening hours
        $openingHours = [
            'sunday'     => ['from' => null, 'to' => null, 'closed' => true],
            'monday'     => ['from' => null, 'to' => null, 'closed' => true],
            'tuesday'    => ['from' => null, 'to' => null, 'closed' => true],
            'wednesday'  => ['from' => null, 'to' => null, 'closed' => true],
            'thursday'   => ['from' => null, 'to' => null, 'closed' => true],
            'friday'     => ['from' => null, 'to' => null, 'closed' => true],
            'saturday'   => ['from' => null, 'to' => null, 'closed' => true]
        ];

        // If timeTable exists, override defaults
        if ($timeTable) {
            $openingHours = [
                'sunday'    => [
                    'from'   => $timeTable->sunday_from,
                    'to'     => $timeTable->sunday_to,
                    'closed' => ($timeTable->sunday_from === '00:00' && $timeTable->sunday_to === '00:00')
                ],
                'monday'    => [
                    'from'   => $timeTable->monday_from,
                    'to'     => $timeTable->monday_to,
                    'closed' => ($timeTable->monday_from === '00:00' && $timeTable->monday_to === '00:00')
                ],
                'tuesday'   => [
                    'from'   => $timeTable->tuesday_from,
                    'to'     => $timeTable->tuesday_to,
                    'closed' => ($timeTable->tuesday_from === '00:00' && $timeTable->tuesday_to === '00:00')
                ],
                'wednesday' => [
                    'from'   => $timeTable->wednesday_from,
                    'to'     => $timeTable->wednesday_to,
                    'closed' => ($timeTable->wednesday_from === '00:00' && $timeTable->wednesday_to === '00:00')
                ],
                'thursday'  => [
                    'from'   => $timeTable->thrusday_from,  // Fixed to match DB column
                    'to'     => $timeTable->thrusday_to,    // Fixed to match DB column
                    'closed' => ($timeTable->thrusday_from === '00:00' && $timeTable->thrusday_to === '00:00')
                ],
                'friday'    => [
                    'from'   => $timeTable->friday_from,
                    'to'     => $timeTable->friday_to,
                    'closed' => ($timeTable->friday_from === '00:00' && $timeTable->friday_to === '00:00')
                ],
                'saturday'  => [
                    'from'   => $timeTable->saterday_from,  // Fixed to match DB column
                    'to'     => $timeTable->saterday_to,    // Fixed to match DB column
                    'closed' => ($timeTable->saterday_from === '00:00' && $timeTable->saterday_to === '00:00')
                ]
            ];
        }


        // Prepare Google Map URL
        $googleMapUrl = '';
        if (!empty($artist->address)) {
            $address = urlencode($artist->address);
            $googleMapUrl = "https://www.google.com/maps/embed/v1/place?key={$apiKey}&q=$address";
        }



        //return view('artists.show', compact(
        return view('artists.direct-access-page.artist-detail', compact(
            'artist',
            'specialties',
            'artworks',
            'banners',
            'displayBanners',
            'carousels',
            'amenities',
            'socialMedia',
            'paymentMethods',
            'languagesSpoken',
            'uniqueOfferings',
            'wontDo',
            'openingHours',
            'googleMapUrl'
        ));
    }
    public function loadMoreArtworks($username, Request $request)
    {
        $artist = $this->artistInterface->getArtistByUsername($username);
        $page = $request->input('page', 1);
        //$artworks = $artist->artworks()->paginate(10, ['*'], 'page', $page);
        // Artist page- show artwork is_private-0 on artist detail page
        $artworks = $artist->artworks()->public()->orderBy('created_at', 'desc')->paginate(10, ['*'], 'page', $page);
        return response()->json([
            'data' => $artworks->items(),
            'hasMore' => $artworks->hasMorePages(),
        ]);
    }

    public function loadMore(Request $request)
    {
        $page = $request->input('page', 1);
        $filters = $request->except('page');
        $artists = Artist::with('artistData')->filter($filters)->paginate(12, ['*'], 'page', $page);
        return response()->json([
            'artists' => $artists->items(),
            'total' => $artists->total(),
            'hasMore' => $artists->hasMorePages(),
        ]);
    }


    public function removeFilter(Request $request)
    {
        $filter = $request->input('filter');
        $filters = session('artist_filters', []);
        if (isset($filters[$filter])) {
            unset($filters[$filter]);
            $request->session()->put('artist_filters', $filters);
        }
        return response()->json(['success' => true]);
    }

    public function artistLocator(Request $request)
    {
        $activeFilters = [];
        // Distance options
        $distanceOptions = [
            25 => '25 Miles',
            50 => '50 Miles',
            75 => '75 Miles',
            100 => '100 Miles'
        ];
        $filters = [
            'zip_code' => $request->input('zip_code', ''),
            'distance' => $request->input('distance', ''),
        ];


        $latitude = 0;
        $longitude = 0;

        if (!empty($filters['zip_code'])) {
            $geoData = $this->getLatLongFromZip($filters['zip_code']);
            if ($geoData) {
                $latitude= $geoData['lat'];
                $longitude = $geoData['lng'];
            }
        }

        $artists = $this->artistInterface->getArtistsLocator($filters);
        //echo "<pre>";print_r($artists);exit;
        //return view('artists.location', compact(
        return view('artists.direct-access-page.location', compact(
            'artists',
            'filters',
            'activeFilters',
            'distanceOptions',
            'latitude',
            'longitude'
        ));
    }

    public function artistLocatorAjax(Request $request)
    {
        $filters = [
            'zip_code'  => $request->input('zip_code', ''),
            //'distance'  => $request->input('distance', '25'),
            'distance'  => $request->input('distance', '50'),
        ];

        // Store the original ZIP code for later use
        $originalZipCode = $filters['zip_code'];


        // Step 1: Try to get lat/long from ZIP code
        if (!empty($originalZipCode)) {
            $geoData = $this->getLatLongFromZip($originalZipCode);
            if ($geoData) {
                $filters['latitude']  = $geoData['lat'];
                $filters['longitude'] = $geoData['lng'];
            }
        }

        // Step 2: Fetch artists with ZIP-based filters
        $artists = $this->artistInterface->getArtistsLocator($filters);

        // Step 3: If no artists found, search by address (for artists without ZIP codes)
        if ($artists->isEmpty()) {
            // Remove ZIP-based filters to search by address
            unset($filters['zip_code'], $filters['latitude'], $filters['longitude']);

            // Fetch all artists (without location filters)
            $allArtists = $this->artistInterface->getArtistsLocator($filters);

            // Filter artists by the original ZIP code (using their address)
            $filteredArtists = $allArtists->filter(function ($artist) use ($originalZipCode) {
                if (empty($artist->address)) {
                    return false; // Skip if no address
                }

                // Check if the artist's address contains the original ZIP code
                return strpos($artist->address, $originalZipCode) !== false;
            });

            // If still no artists, try to geocode their addresses
            if ($filteredArtists->isEmpty() && !$allArtists->isEmpty()) {
                $filteredArtists = $allArtists->map(function ($artist) use ($originalZipCode) {
                    if (empty($artist->latitude) || empty($artist->longitude)) {
                        if (!empty($artist->address)) {
                            $geoData = $this->getLatLongFromAddress($artist->address);
                            if ($geoData) {
                                $artist->latitude  = $geoData['lat'];
                                $artist->longitude = $geoData['lng'];
                            }
                        }
                    }
                    return $artist;
                })->filter(function ($artist) use ($originalZipCode) {
                    // Re-check if the artist's address contains the original ZIP code
                    return !empty($artist->address) &&
                        strpos($artist->address, $originalZipCode) !== false;
                });
            }

            $artists = $filteredArtists;
        }

        // Step 4: Load additional details for each artist
        $artistsWithDetails = $artists->map(function ($artist) {
            // Eager load relationships if not already loaded
            if (!$artist->relationLoaded('artistData') || !$artist->relationLoaded('artworks')) {
                $artist->load(['artistData', 'artworks']);
            }

            // Extract specialties
            $specialties = [];
            if ($artist->artistData) {
                for ($i = 1; $i <= 5; $i++) {
                    $specialtyField = "specialty" . ($i > 1 ? $i : "");
                    if (!empty($artist->artistData->$specialtyField)) {
                        $style = $this->styleInterface->getStyleById($artist->artistData->$specialtyField);
                        if ($style) {
                            $specialties[] = $style->title;
                        }
                    }
                }
            }

            // Attach additional attributes
            $artist->specialties = $specialties;
            $artist->hourly_rate = $artist->artistData->hourly_rate ?? '0';
            $artist->years_in_trade = $artist->artistData->years_in_trade ?? '0';
            $artist->shop_name = $artist->artistData->shop_name ?? 'N/A';
            $artist->certified_professionals = $artist->artistData->certified_professionals ?? 'no';

            return $artist;
        });

        return response()->json([
            'artists'      => $artistsWithDetails,
            'activeFilters' => $this->getActiveFilters($filters),
        ]);
    }

    public function forgetPassword()
    {
        return view('artists.auth.forget-password');
    }

    public function checkForgetEmail(Request $request)
    {
        $request->validate(
            [
                'email' => 'required|email',
            ],
            [
                'email.required' => 'Please enter valid email.',
            ]
        );

        $email = $request->input('email');
        $mailsubject = 'Reset Password';

        $user = User::where('email', $email)
                    ->where('type', 'artist')
                    ->first();

        if (!$user) {
            return back()->with('msg', 'No Artist account found with this email.');
        }

        if ($user) {
            $authCode = $user->generateAuthCode();

            $resetUrl = route('artistReset.password', [
                'code' => $authCode,
            ]);

            try {
                Mail::to($email)->send(new ArtistResetPasswordMail(
                    $user->name,
                    $mailsubject,
                    $resetUrl
                ));
            } catch (\Throwable $th) {
               return back()->with('error', 'Failed to send reset email. Please try again.');
            }

            return redirect()->route('artists.forgetPsswordMailSuccess')
                ->with([
                    'msg' => 'A password reset link has been sent to your email. This link will expire in 10 minutes.',
                    'cname' => $user->name
                ]);

        } else {
            return back()->with('msg', 'Please enter valid email.');
        }
    }

    public function forgetPasswordMailSuccess()
    {
        return view('artists/auth/forget-password-email-sent');
    }

    public function resetPassword(Request $request)
    {
        $code = $request->query('code');
        return view('artists/auth/reset-password', compact('code'));
    }

    public function storeResetPassword(Request $request)
    {
        $request->validate([
            'password' => 'required|min:8|confirmed',
            'code' => 'required|string',
        ], [
            'password.required' => 'Please enter a new password',
            'password.min' => 'Password must be at least 8 characters',
            'password.confirmed' => 'Password confirmation does not match',
        ]);

        $user = User::where('auth_code', $request->code)->first();

        if (!$user || $user->auth_code !== $request->code || $user->auth_code_expires_at < now('America/Los_Angeles')) {
            return back()->withInput()
                ->with('msg', 'Invalid or expired password reset link. Please request a new one.');
        }

        $user->update([
            'password' => Hash::make($request->password),
            'auth_code' => null,
            'auth_code_expires_at' => null
        ]);

        return redirect()->route('artists.resetPasswordSuccess')
            ->with('msg', 'Your password has been reset successfully!');
    }
    public function resetPasswordSuccess()
    {
        return view('artists.auth.reset-password-success');
    }

    /**
     * Send referral emails to both referring and referred artists
     */
    protected function sendReferralEmails(Referral $referral, User $referredArtist)
    {
        // Get the referring artist
        $referringArtist = User::with('artistData')->find($referral->artist_id);
        if ($referringArtist && $referredArtist) {
            // Send email to referred artist about the signed up
            Mail::to($referredArtist->email)
                ->send(new ReferralCreditMail($referral, $referringArtist, $referredArtist, false));

            // Store notification for referred artist about the signup
            $notificationData = [
                'receiver_id' => $referredArtist->id,
                'sender_id'   => null,
                'title'       => 'Referral Signup Notification',
                'message'     => UserHelper::buildReferralCreditNotificationForReferredArtist($referral, $referringArtist, $referredArtist),
                'eRead'       => false,
                'created_at'  => now('America/Los_Angeles'),
            ];
            $this->notificationInterface->createNotification($notificationData);

            // Send email to Referring artist about the referred artist signed up

            Mail::to($referringArtist->email)
                ->send(new ReferralSignupMail($referral, $referringArtist, $referredArtist));

            // Store notification for referring artist about the referred artist signed up
            $notificationData = [
                'receiver_id' => $referringArtist->id,
                'sender_id'   => null,
                'title'       => 'Referral Signup Notification',
                'message'     => UserHelper::buildReferralSignupNotification($referral, $referringArtist, $referredArtist),
                'eRead'       => false,
                'created_at'  => now('America/Los_Angeles'),
            ];
            $this->notificationInterface->createNotification($notificationData);
         }
    }

     private function getLastDayOfMonth($month, $year)
    {
        if (!$month || !$year) {
            return null;
        }

        $month = (int) $month;
        $year = (int) $year;

        // Get last day of month
        $lastDay = (new \DateTime("$year-$month-01"))->format('Y-m-t');
        return $lastDay;
    }

    public function artistReport(Request $request)
    {
        $query = User::with(['artistData', 'createdBy', 'subscription'])
            ->where('type', 'artist')
            ->where('account_hold', '!=', 1);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', '%' . $search . '%')
                ->orWhere('email', 'LIKE', '%' . $search . '%')
                ->orWhere('phone', 'LIKE', '%' . $search . '%')
                ->orWhere('city', 'LIKE', '%' . $search . '%')
                ->orWhere('state', 'LIKE', '%' . $search . '%');
            });
        }

        if ($request->filled('sales_rep')) {
            $query->where('created_by', $request->sales_rep);
        }

        if ($request->filled('tier_level')) {
            $query->whereHas('subscription', function($q) use ($request) {
                $q->where('subscription_plan', $request->tier_level)
                ->where('is_plan_active', 1);
            });
        }



        $startDate = $request->filled('signup_date_start') ? $request->signup_date_start : null;
        $endDate = $request->filled('signup_date_end') ? $request->signup_date_end : null;

        if ($startDate && $endDate) {
            try {
                $start = \Carbon\Carbon::createFromFormat('m/d/Y', $startDate);
                $end = \Carbon\Carbon::createFromFormat('m/d/Y', $endDate);

                if ($start > $end) {
                    return redirect()->back()
                        ->withInput()
                        ->with('error', 'Start date cannot be greater than end date.');
                }
            } catch (\Exception $e) {
                // Invalid date format
            }
        }

        if ($startDate && !$endDate) {
            try {
                $start = \Carbon\Carbon::createFromFormat('m/d/Y', $startDate)->format('Y-m-d');
                $query->whereDate('created_at', '>=', $start);
            } catch (\Exception $e) {
                // Invalid date format
            }
        }

        if (!$startDate && $endDate) {
            try {
                $end = \Carbon\Carbon::createFromFormat('m/d/Y', $endDate)->format('Y-m-d');
                $query->whereDate('created_at', '<=', $end);
            } catch (\Exception $e) {
                // Invalid date format
            }
        }

        if ($startDate && $endDate) {
            try {
                $start = \Carbon\Carbon::createFromFormat('m/d/Y', $startDate)->format('Y-m-d');
                $end = \Carbon\Carbon::createFromFormat('m/d/Y', $endDate)->format('Y-m-d');
                $query->whereDate('created_at', '>=', $start)
                    ->whereDate('created_at', '<=', $end);
            } catch (\Exception $e) {
                // Invalid date format
            }
        }

        $artists = $query->select('users.*')
            ->distinct()
            ->orderBy('users.created_at', 'desc')
            ->paginate(20);

        $salesReps = User::where('type', 'sales')->get();

        $tierLevels = Subscription::where('is_plan_active', 1)
            ->whereNotNull('plan_name')
            ->distinct()
            ->orderBy('subscription_plan', 'asc')
            ->pluck('plan_name', 'subscription_plan')
            ->toArray();

        return view('admin.artist.report', compact('artists', 'salesReps', 'tierLevels'));
    }

    /**
     * Export Artist Report to Excel
     */
    public function exportArtistReportExcel(Request $request)
    {
        $query = User::with(['artistData', 'createdBy', 'subscription'])
             ->where('type', 'artist')
            ->where('account_hold', '!=', 1);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', '%' . $search . '%')
                  ->orWhere('email', 'LIKE', '%' . $search . '%')
                  ->orWhere('phone', 'LIKE', '%' . $search . '%')
                  ->orWhere('city', 'LIKE', '%' . $search . '%')
                  ->orWhere('state', 'LIKE', '%' . $search . '%');
            });
        }

        if ($request->filled('sales_rep')) {
            $query->where('created_by', $request->sales_rep);
        }

        if ($request->filled('tier_level')) {
            $query->whereHas('subscription', function($q) use ($request) {
                $q->where('subscription_plan', $request->tier_level)
                  ->where('is_plan_active', 1);
            });
        }

        if ($request->filled('signup_date_start')) {
            try {
                $startDate = \Carbon\Carbon::createFromFormat('m/d/Y', $request->signup_date_start)->format('Y-m-d');
                $query->whereDate('created_at', '>=', $startDate);
            } catch (\Exception $e) {}
        }

        if ($request->filled('signup_date_end')) {
            try {
                $endDate = \Carbon\Carbon::createFromFormat('m/d/Y', $request->signup_date_end)->format('Y-m-d');
                $query->whereDate('created_at', '<=', $endDate);
            } catch (\Exception $e) {}
        }

        $artists = $query->select('users.*')
            ->distinct()
            ->orderBy('users.created_at', 'desc')
            ->get();

        return Excel::download(new ArtistReportExport($artists), 'artist_report_' . date('Y-m-d') . '.xlsx');
    }

    public function exportArtistReportPDF(Request $request)
    {
        $query = User::with(['artistData', 'createdBy', 'subscription'])
            ->where('type', 'artist');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', '%' . $search . '%')
                ->orWhere('email', 'LIKE', '%' . $search . '%')
                ->orWhere('phone', 'LIKE', '%' . $search . '%')
                ->orWhere('city', 'LIKE', '%' . $search . '%')
                ->orWhere('state', 'LIKE', '%' . $search . '%');
            });
        }

        if ($request->filled('sales_rep')) {
            $query->where('created_by', $request->sales_rep);
        }

        if ($request->filled('tier_level')) {
            $query->whereHas('subscription', function($q) use ($request) {
                $q->where('subscription_plan', $request->tier_level)
                ->where('is_plan_active', 1);
            });
        }

        if ($request->filled('signup_date_start')) {
            try {
                $startDate = \Carbon\Carbon::createFromFormat('m/d/Y', $request->signup_date_start)->format('Y-m-d');
                $query->whereDate('created_at', '>=', $startDate);
            } catch (\Exception $e) {}
        }

        if ($request->filled('signup_date_end')) {
            try {
                $endDate = \Carbon\Carbon::createFromFormat('m/d/Y', $request->signup_date_end)->format('Y-m-d');
                $query->whereDate('created_at', '<=', $endDate);
            } catch (\Exception $e) {}
        }

        $artists = $query->select('users.*')
            ->distinct()
            ->orderBy('users.created_at', 'desc')
            ->get();

        $pdf = Pdf::loadView('admin.artist.report_pdf', compact('artists'));
        return $pdf->download('artist_report_' . date('Y-m-d') . '.pdf');
    }
}