<?php

namespace App\core\artist;

use Illuminate\Support\Facades\Auth;
use App\Models\TimeTable;
use App\Models\ArtistData;
use App\Models\User;
use App\Models\Artwork;
use App\Models\Carousel;
use App\Models\Artist;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ArtistRepository implements ArtistInterface
{
    public function getAllArtist($re = null)
    {
        $searchCustomer = '';

        // Check if $re is an object and has the search_customer property
        if (is_object($re) && property_exists($re, 'search_customer')) {
            $searchCustomer = trim($re->search_customer);
        }
        if (Auth::guard('admins')->check()) {
            //$searchCustomer = trim($re->search_customer);
            $artistQuery =  User::whereNotIn('id', [1])->where('type', 'artist')->orderBy('id', 'DESC');
            if (!empty($searchCustomer)) {
                $artistQuery->where(function ($query) use ($searchCustomer) {
                    $query->where('username', 'LIKE', "%{$searchCustomer}%")
                        ->orWhere('name', 'LIKE', "%{$searchCustomer}%")
                        ->orWhere('email', 'LIKE', "%{$searchCustomer}%");
                });
            }
            return $artistQuery->get();
        } else {
            // return User::whereNotIn('id', [1])->where('type', 'artist')->where('created_by', Auth::guard('sales')->id())->orderBy('id', 'DESC')->get();
            return User::whereNotIn('id', [1])->where('type', 'artist')->orderBy('id', 'DESC')->get();
        }
    }
    public function fetchAllArtists($re = null)
    {
        return User::whereNotIn('id', [1])
            ->where('type', 'artist')
            ->where('account_hold', 0)
            ->orderBy('name', 'ASC')
            ->get();
    }
    public function getAllArtistss($re = null, $perPage = 10)
    {
        if (Auth::guard('admins')->check()) {
            $searchCustomer = $re ? trim($re->search_customer) : '';
            $artistQuery = User::whereNotIn('id', [1])
                ->where('type', 'artist')
                ->orderBy('id', 'DESC');

            if (!empty($searchCustomer)) {
                $artistQuery->where(function ($query) use ($searchCustomer) {
                    $query->where('username', 'LIKE', "%{$searchCustomer}%")
                        ->orWhere('name', 'LIKE', "%{$searchCustomer}%")
                        ->orWhere('email', 'LIKE', "%{$searchCustomer}%");
                });
            }

            return $artistQuery->paginate($perPage);

        } else {
            return User::whereNotIn('id', [1])
                ->where('type', 'artist')
                ->where('created_by', Auth::guard('sales')->id())
                ->orderBy('id', 'DESC')
                ->paginate($perPage);
        }
    }

    public function storeArtistData(array $data, $timeData, $artistData)
    {
        // ================= EMAIL CHECK: allow same email as customer, block duplicate artist =================
        $existingArtist = User::where('email', $data['email'])->where('type', 'artist')->first();
        if ($existingArtist) {
            throw new \Exception('Email already registered as artist');
        }

        // ================= BLOOD BORNE =================
        if (
            isset($artistData['blood_borne']) &&
            $artistData['blood_borne'] instanceof \Illuminate\Http\UploadedFile
        ) {
            $fileName = time() . '_' . $artistData['blood_borne']->getClientOriginalName();
            //$artistData['blood_borne']->move(public_path('uploads/blood_borne'), $fileName);
            $artistData['blood_borne']->storeAs('public/blood_borne', $fileName);
            $artistData['blood_borne'] = $fileName;
        } elseif (is_string($artistData['blood_borne'] ?? null)) {
            // keep existing
        } else {
            $artistData['blood_borne'] = null;
        }

        // ================= ZELLE QR CODE =================
        if (
            isset($artistData['zelle_qr_code']) &&
            $artistData['zelle_qr_code'] instanceof \Illuminate\Http\UploadedFile
        ) {
            $fileName = time() . '_' . $artistData['zelle_qr_code']->getClientOriginalName();
            //$artistData['zelle_qr_code']->move(public_path('uploads/zelle_qr'), $fileName);
            $artistData['zelle_qr_code']->storeAs('public/zelle_qr', $fileName);
            $artistData['zelle_qr_code'] = $fileName;
        } elseif (is_string($artistData['zelle_qr_code'] ?? null)) {
            // keep existing
        } else {
            $artistData['zelle_qr_code'] = null;
        }

        // ================= PROFILE IMAGE =================
        if (
            isset($data['profile_image']) &&
            $data['profile_image'] instanceof \Illuminate\Http\UploadedFile
        ) {
            $content_db = time() . rand(1000, 9999) . '.' . $data['profile_image']->getClientOriginalExtension();
            $data['profile_image']->storeAs('public/ProfileImage', $content_db);
            $data['profile_image'] = $content_db;
        }

        // ================= BANNER IMAGE =================
        if (
            isset($data['banner_image']) &&
            $data['banner_image'] instanceof \Illuminate\Http\UploadedFile
        ) {
            $content_ban = time() . rand(1000, 9999) . '.' . $data['banner_image']->getClientOriginalExtension();
            $data['banner_image']->storeAs('public/BannerImage', $content_ban);
            $data['banner_image'] = $content_ban;
        }

        // ================= PASSWORD =================
        //$data['password'] = Hash::make($data['password']);

        $data['created_by'] = Auth::guard('admins')->check()
            ? 0
            : Auth::guard('sales')->id();

        // ================= CREATE USER =================
        $user = User::create($data);

        Artist::create([
            'user_id' => $user->id,
            'email'   => $user->email,
            'status'  => 1,
        ]);

        // ================= TIME DATA =================
        $timeData['user_id'] = $user->id;

        // foreach (['sunday','monday','tuesday','wednesday','thrusday','friday','saterday'] as $day) {
        //     $timeData[$day . '_from'] = $timeData[$day . '_from'] ?? '09:00';
        //     $timeData[$day . '_to']   = $timeData[$day . '_to']   ?? '17:00';
        // }

        // Handle close checkboxes - if checked, set times to 00:00
        foreach (['sunday','monday','tuesday','wednesday','thrusday','friday','saterday'] as $day) {
            if (isset($timeData["{$day}_close"]) && $timeData["{$day}_close"] === 'on') {
                $timeData["{$day}_from"] = '00:00';
                $timeData["{$day}_to"] = '00:00';
            } else {
                // Set defaults if not provided
                $timeData[$day . '_from'] = $timeData[$day . '_from'] ?? '09:00';
                $timeData[$day . '_to'] = $timeData[$day . '_to'] ?? '17:00';
            }
        }

        TimeTable::create($timeData);

        // ================= SHOP LOGO =================
        $content_logo = null;

        if (
            isset($artistData['shop_logo']) &&
            $artistData['shop_logo'] instanceof \Illuminate\Http\UploadedFile
        ) {
            $content_logo = time() . rand(1000, 9999) . '.' . $artistData['shop_logo']->getClientOriginalExtension();
            $artistData['shop_logo']->storeAs('public/ShopImage', $content_logo);
        } elseif (is_string($artistData['shop_logo'] ?? null)) {
            $content_logo = $artistData['shop_logo'];
        }

        // ================= ARTIST DATA SAFE =================
        $artistDataSafe = [
            'artist_id' => $user->id,
            'hourly_rate' => $artistData['hourly_rate'] ?? null,
            'deposit_amount' => $artistData['deposit_amount'] ?? null,
            'specialty' => $artistData['specialty'] ?? null,
            'specialty2' => $artistData['specialty2'] ?? null,
            'specialty3' => $artistData['specialty3'] ?? null,
            'specialty4' => $artistData['specialty4'] ?? null,
            'specialty5' => $artistData['specialty5'] ?? null,
            'years_in_trade' => $artistData['years_in_trade'] ?? null,
            'walk_in_welcome' => $artistData['walk_in_welcome'] ?? null,
            'certified_professionals' => $artistData['certified_professionals'] ?? null,
            'consultation_available' => $artistData['consultation_available'] ?? null,
            'language_spoken' => !empty($artistData['language_spoken']) ? implode(',', (array)$artistData['language_spoken']) : null,
            'payment_method' => !empty($artistData['payment_method']) ? implode(',', (array)$artistData['payment_method']) : null,
            'parking' => !empty($artistData['parking']) ? implode(',', (array)$artistData['parking']) : null,
            'air_conditioned' => !empty($artistData['air_conditioned']) ? implode(',', (array)$artistData['air_conditioned']) : null,
            'water_available' => $artistData['water_available'] ?? null,
            'coffee_available' => $artistData['coffee_available'] ?? null,
            'mask_worn' => $artistData['mask_worn'] ?? null,
            'vaccinated_staff' => $artistData['vaccinated_staff'] ?? null,
            'wheel_chair_accessible' => $artistData['wheel_chair_accessible'] ?? null,
            'bike_parking' => $artistData['bike_parking'] ?? null,
            'wifi_available' => $artistData['wifi_available'] ?? null,
            'artist_of_the_year' => $artistData['artist_of_the_year'] ?? null,
            'insta_handle' => $artistData['insta_handle'] ?? null,
            'facebook_handle' => $artistData['facebook_handle'] ?? null,
            'youtube_handle' => $artistData['youtube_handle'] ?? null,
            'twitter_handle' => $artistData['twitter_handle'] ?? null,
            'google_map_api' => $artistData['google_map_api'] ?? null,
            'yelp_api' => $artistData['yelp_api'] ?? null,
            'shop_percentage' => $artistData['shop_percentage'] ?? null,
            'shop_email' => $artistData['shop_email'] ?? null,
            'shop_name' => $artistData['shop_name'] ?? null,
            'shop_website' => $artistData['shop_website'] ?? null,
            'license_expiration' => $artistData['license_expiration'] ?? null,
            'blood_borne' => $artistData['blood_borne'],
            'bbp_expiration' => $artistData['bbp_expiration'] ?? null,
            'zelle_qr_code' => $artistData['zelle_qr_code'],
            'shop_logo' => $content_logo,
            'wont_do' => !empty($artistData['wont_do']) ? implode(',', (array)$artistData['wont_do']) : null,
            'unique_offerings' => !empty($artistData['unique_offerings']) ? implode(',', (array)$artistData['unique_offerings']) : null,
            'cc_fees' => $artistData['cc_fees'] ?? null,
            'cc_fees_percentage' => $artistData['cc_fees_percentage'] ?? null,
            'referred_by_email' => $artistData['referred_by_email'] ?? null,
            'zelle_email' => $artistData['zelle_email'] ?? null,
            'zelle_phone' => $artistData['zelle_phone'] ?? null,
            'paypal_name' => $artistData['paypal_name'] ?? null,
            'matterport_virtual_tour' => $artistData['matterport_virtual_tour'] ?? null,
            'introduction_video_type' => $artistData['introduction_video_type'] ?? null,
            'introduction_video' => $artistData['introduction_video'] ?? null,
        ];
        ArtistData::create($artistDataSafe);

        //return true;
        return $user;
    }


    public function getSingleArtist($id)
    {
        $find =  User::with('artworks', 'artworks.views', 'artworks.likes',  'artworks.comments', 'timeData', 'bannerImages')->where('id', $id)->first();
        if ($find) {
            return $find;
        } else {
            return 'Not Found';
        }
    }

    public function updateArtist($data, $id, $timeData, $artistData, $close)
    {
        $find = User::where('id', $id)->first();

        if (!$find) {
            return 'No data';
        }

        // ================= TIME TABLE =================
        $check_if_time = TimeTable::where('user_id', $id)->first();

        foreach ([
            'sunday', 'monday', 'tuesday',
            'wednesday', 'thrusday',
            'friday', 'saterday'
        ] as $day) {
            if (!empty($close["{$day}_close"]) && $close["{$day}_close"] === 'on') {
                $timeData["{$day}_from"] = '00:00';
                $timeData["{$day}_to"]   = '00:00';
            }
        }

        $check_if_time
            ? $check_if_time->update($timeData)
            : TimeTable::create(array_merge($timeData, ['user_id' => $id]));

        // ================= ARTIST DATA =================
        $check_if_artist_data = ArtistData::where('artist_id', $id)->first();

        if ($check_if_artist_data) {

            // ================= SHOP LOGO =================
            if (
                isset($artistData['shop_logo']) &&
                $artistData['shop_logo'] instanceof \Illuminate\Http\UploadedFile
            ) {
                if ($check_if_artist_data->shop_logo) {
                    File::delete(public_path('storage/ShopImage/' . $check_if_artist_data->shop_logo));
                }

                $logoName = time() . rand(1000, 9999) . '.' .
                    $artistData['shop_logo']->getClientOriginalExtension();

                $artistData['shop_logo']->storeAs('public/ShopImage', $logoName);
                $artistData['shop_logo'] = $logoName;

            } elseif (is_string($artistData['shop_logo'] ?? null)) {
                // keep existing filename
            } else {
                unset($artistData['shop_logo']);
            }

            // ================= SAFE ARRAY → STRING =================
            $artistData['language_spoken'] = !empty($artistData['language_spoken'])
                ? implode(',', (array)$artistData['language_spoken'])
                : null;

            $artistData['payment_method'] = !empty($artistData['payment_method'])
                ? implode(',', (array)$artistData['payment_method'])
                : null;

            $artistData['air_conditioned'] = !empty($artistData['air_conditioned'])
                ? implode(',', (array)$artistData['air_conditioned'])
                : null;

            $artistData['wont_do'] = !empty($artistData['wont_do'])
                ? implode(',', (array)$artistData['wont_do'])
                : null;

            $artistData['unique_offerings'] = !empty($artistData['unique_offerings'])
                ? implode(',', (array)$artistData['unique_offerings'])
                : null;

            // ================= BLOOD BORNE =================
            if (
                isset($artistData['blood_borne']) &&
                $artistData['blood_borne'] instanceof \Illuminate\Http\UploadedFile
            ) {
                $fileName = time() . '_' . $artistData['blood_borne']->getClientOriginalName();
                $artistData['blood_borne']->move(public_path('uploads/blood_borne'), $fileName);
                $artistData['blood_borne'] = $fileName;

            } elseif (is_string($artistData['blood_borne'] ?? null)) {
                // keep filename
            } else {
                unset($artistData['blood_borne']);
            }

            $check_if_artist_data->update($artistData);
        }

        // ================= USER IMAGES =================

        // Profile Image
        if (
            isset($data['profile_image']) &&
            $data['profile_image'] instanceof \Illuminate\Http\UploadedFile
        ) {
            if ($find->profile_image) {
                File::delete(public_path('storage/ProfileImage/' . $find->profile_image));
            }

            $profileName = time() . rand(1000, 9999) . '.' .
                $data['profile_image']->getClientOriginalExtension();

            $data['profile_image']->storeAs('public/ProfileImage', $profileName);
            $data['profile_image'] = $profileName;

        } elseif (is_string($data['profile_image'] ?? null)) {
            // keep existing
        } else {
            unset($data['profile_image']);
        }

        // Banner Image
        if (
            isset($data['banner_image']) &&
            $data['banner_image'] instanceof \Illuminate\Http\UploadedFile
        ) {
            if ($find->banner_image) {
                File::delete(public_path('storage/BannerImage/' . $find->banner_image));
            }

            $bannerName = time() . rand(1000, 9999) . '.' .
                $data['banner_image']->getClientOriginalExtension();

            $data['banner_image']->storeAs('public/BannerImage', $bannerName);
            $data['banner_image'] = $bannerName;

        } elseif (is_string($data['banner_image'] ?? null)) {
            // keep existing
        } else {
            unset($data['banner_image']);
        }

        // ================= PASSWORD =================
        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        return $find->update($data);
    }

    public function deleteArtist($id)
    {
        try {
            $find = User::where('id', $id)->first();

            if ($find) {
                $find->artworks()->delete();
                $find->bannerImages()->delete();

                \DB::table('subscription_failure_logs')->where('user_id', $id)->delete();
                \DB::table('subscription_success_logs')->where('user_id', $id)->delete();
                \DB::table('subscriptions')->where('user_id', $id)->delete();

                // manual artist entry delete
                \DB::table('artists')->where('user_id', $id)->delete();

                return $find->delete();
            }

            return 'not found';

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("deleteArtist fallback for id={$id}: " . $e->getMessage());

            \DB::table('artworks')->where('user_id', $id)->delete();
            \DB::table('banner_images')->where('user_id', $id)->delete();
            \DB::table('subscription_failure_logs')->where('user_id', $id)->delete();
            \DB::table('subscription_success_logs')->where('user_id', $id)->delete();
            \DB::table('subscriptions')->where('user_id', $id)->delete();
            \DB::table('artists')->where('user_id', $id)->delete(); // manual

            \DB::table('users')->where('id', $id)->delete();

            return true;
        }
    }

    public function getFilteredArtistsWeb_bk_14_may($filters = [], $filterType = 'artist')
    {
        $query = User::with(['artistData', 'artworks'])
            ->where('type', 'artist')
            ->where('account_hold', 0);

        // Apply artist name filter
        if (!empty($filters['artist_name'])) {
            $query->where('name', 'LIKE', "%{$filters['artist_name']}%");
        }

        // Apply style filter (single value)
        /*if (!empty($filters['style'])) {
            $query->whereHas('artworks', function ($q) use ($filters) {
                $q->where('style_id', $filters['style']);
            });
        }*/
        if ($filterType === 'artist') {
            // Apply style filter (from artist_data.specialty, specialty2, specialty3, specialty4, specialty5)
            if (!empty($filters['style'])) {
                $query->whereHas('artistData', function ($q) use ($filters) {
                    $q->where(function ($subQ) use ($filters) {
                        $subQ->where('specialty', $filters['style'])
                            ->orWhere('specialty2', $filters['style'])
                            ->orWhere('specialty3', $filters['style'])
                            ->orWhere('specialty4', $filters['style'])
                            ->orWhere('specialty5', $filters['style']);
                    });
                });
            }
        }else{

            if (
                !empty($filters['style']) ||
                !empty($filters['placement']) ||
                !empty($filters['subject'])
            ) {

                $query->whereHas('artworks', function ($q) use ($filters) {

                    if (!empty($filters['style'])) {
                        $q->where('style_id', $filters['style']);
                    }

                    if (!empty($filters['placement'])) {
                        $q->where('placement_id', $filters['placement']);
                    }

                    if (!empty($filters['subject'])) {
                        $q->where('subject_id', $filters['subject']);
                    }
                });
            }
        }
        // // Apply placement filter (single value)
        // if (!empty($filters['placement'])) {
        //     $query->whereHas('artworks', function ($q) use ($filters) {
        //         $q->where('placement_id', $filters['placement']);
        //     });
        // }

        // // Apply subject filter (single value)
        // if (!empty($filters['subject'])) {
        //     $query->whereHas('artworks', function ($q) use ($filters) {
        //         $q->where('subject_id', $filters['subject']);
        //     });
        // }


        // Apply location filter
        if (!empty($filters['location'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('city', 'LIKE', "%{$filters['location']}%")
                ->orWhere('state', 'LIKE', "%{$filters['location']}%")
                ->orWhere('country', 'LIKE', "%{$filters['location']}%");
            });
        }
        // NEW: Apply zip code filter when latitude and longitude are provided but distance is empty
        if (!empty($filters['zip_code']) && isset($filters['latitude']) && isset($filters['longitude']) && empty($filters['distance'])) {
            $query->where('zipcode', $filters['zip_code']);
        }

        // Apply rate and experience filters
        if (isset($filters['min_hourly_rate'])) {
            $query->whereHas('artistData', function ($q) use ($filters) {
                $q->where('hourly_rate', '>=', $filters['min_hourly_rate']);
            });
        }

        if (isset($filters['max_hourly_rate'])) {
            $query->whereHas('artistData', function ($q) use ($filters) {
                $q->where('hourly_rate', '<=', $filters['max_hourly_rate']);
            });
        }

        if (isset($filters['min_years_in_trade'])) {
            $query->whereHas('artistData', function ($q) use ($filters) {
                $q->where('years_in_trade', '>=', $filters['min_years_in_trade']);
            });
        }

        if (isset($filters['max_years_in_trade'])) {
            $query->whereHas('artistData', function ($q) use ($filters) {
                $q->where('years_in_trade', '<=', $filters['max_years_in_trade']);
            });
        }

        // Apply special services and languages filters
        if (!empty($filters['special_services'])) {
            $query->whereHas('artistData', function ($q) use ($filters) {
                foreach ($filters['special_services'] as $service) {
                    $q->orWhere('unique_offerings', 'LIKE', "%{$service}%");
                }
            });
        }

        if (!empty($filters['languages'])) {
            $query->whereHas('artistData', function ($q) use ($filters) {
                foreach ($filters['languages'] as $language) {
                    $q->where('language_spoken', 'LIKE', "%{$language}%");
                }
            });
        }

         // Apply distance filter when latitude, longitude, and distance are all provided
        if (isset($filters['latitude']) && isset($filters['longitude']) && isset($filters['distance']) && !empty($filters['distance'])) {
            $latitude = $filters['latitude'];
            $longitude = $filters['longitude'];
            $radius = $filters['distance'];

            $query->whereRaw("
                6371 * 2 * ASIN(
                    SQRT(
                        POWER(SIN((RADIANS(? - latitude) / 2)), 2) +
                        COS(RADIANS(?)) * COS(RADIANS(latitude)) *
                        POWER(SIN((RADIANS(? - longitude) / 2)), 2)
                    )
                ) * 0.621371 <= ?
            ", [$latitude, $latitude, $longitude, $radius]);
        }

        // Sorting
        if (isset($filters['sort_by'])) {
            switch ($filters['sort_by']) {
                case 'name_asc':
                    $query->orderBy('name', 'asc');
                    break;
                case 'name_desc':
                    $query->orderBy('name', 'desc');
                    break;
                case 'rate_low':
                    $query->join('artist_data', 'users.id', '=', 'artist_data.artist_id')
                        ->orderBy('artist_data.hourly_rate', 'asc');
                    break;
                case 'rate_high':
                    $query->join('artist_data', 'users.id', '=', 'artist_data.artist_id')
                        ->orderBy('artist_data.hourly_rate', 'desc');
                    break;
                case 'experience_high':
                    $query->join('artist_data', 'users.id', '=', 'artist_data.artist_id')
                        ->orderBy('artist_data.years_in_trade', 'desc');
                    break;
                case 'experience_low':
                    $query->join('artist_data', 'users.id', '=', 'artist_data.artist_id')
                        ->orderBy('artist_data.years_in_trade', 'asc');
                    break;
                case 'newest':
                    $query->orderBy('created_at', 'desc');
                    break;
                case 'oldest':
                    $query->orderBy('created_at', 'asc');
                    break;
                default:
                    $query->orderBy('name', 'asc');
            }
        } else {
            $query->orderBy('name', 'asc');
        }

        /*// Pagination
        $perPage = $filters['per_page'] ?? 12;
        $results = $query->paginate($perPage);

        return $results;*/

        /*// Pagination - now using page from filters
        $perPage = $filters['per_page'] ?? 12;
        $page = $filters['page'] ?? 1;
        $results = $query->paginate($perPage, ['*'], 'page', $page);

        return $results;*/
         // Paginate the results
        $perPage = $filters['per_page'] ?? 12;
        $artists = $query->paginate($perPage);

        return $artists;
    }
    public function getFilteredArtistsWeb($filters = [], $filterType = 'artist')
    {
        //echo "<pre>";print_r($filters);exit;
        //Logic for $filterType = 'image'
        if ($filterType === 'image') {
            // Fetch artworks with artist details, style, subject, and placement
            $query = Artwork::with([
                'user' => function($q) {
                    $q->select('id', 'name', 'username', 'profile_image','zipcode','country','city','state','latitude','longitude');
                },
                'user.artistData' => function($q) { // Eager load artistData via user
                    $q->select('artist_id', 'shop_name', 'hourly_rate', 'years_in_trade', 'certified_professionals');
                },
                'style' => function($q) {
                    $q->select('id', 'title');
                },
                'subject' => function($q) {
                    $q->select('id', 'title');
                },
                'placement' => function($q) {
                    $q->select('id', 'title');
                }
            ])
            ->where('is_private', 0)
            ->whereHas('user', function($q) {
                $q->where('type', 'artist')->where('account_hold', 0);
            });

            // Apply artist name filter (search in user's name)
            if (!empty($filters['artist_name'])) {
                $query->whereHas('user', function($q) use ($filters) {
                    // If artist_name is an ID (numeric), filter by ID
                    if (is_numeric($filters['artist_name'])) {
                        $q->where('id', $filters['artist_name']);
                    } else {
                        // Otherwise, filter by name (for backward compatibility)
                        $q->where('name', 'LIKE', "%{$filters['artist_name']}%");
                    }
                });
                // $query->whereHas('user', function($q) use ($filters) {
                //     $q->where('name', 'LIKE', "%{$filters['artist_name']}%");
                // });
            }

            // Apply style, subject, and placement filters
            if (!empty($filters['style'])) {
                $query->where('style_id', $filters['style']);
            }
            if (!empty($filters['subject'])) {
                $query->where('subject_id', $filters['subject']);
            }
            if (!empty($filters['placement'])) {
                $query->where('placement_id', $filters['placement']);
            }



            // NEW: Apply zip code filter when latitude and longitude are provided but distance is empty
            if (!empty($filters['zip_code']) && isset($filters['latitude']) && isset($filters['longitude']) && empty($filters['distance'])) {
                //$query->where('zipcode', $filters['zip_code']);
                 $query->whereHas('user', function($q) use ($filters) {
                    $q->where('zipcode', $filters['zip_code']);
                });
            }


            // Apply distance filter (if latitude/longitude are provided)
            if (isset($filters['latitude']) && isset($filters['longitude']) && !empty($filters['distance'])) {
                $latitude = $filters['latitude'];
                $longitude = $filters['longitude'];
                $radius = $filters['distance'];

                $query->whereHas('user', function($q) use ($latitude, $longitude, $radius) {
                    $q->whereRaw("
                        6371 * 2 * ASIN(
                            SQRT(
                                POWER(SIN((RADIANS(? - latitude) / 2)), 2) +
                                COS(RADIANS(?)) * COS(RADIANS(latitude)) *
                                POWER(SIN((RADIANS(? - longitude) / 2)), 2)
                            )
                        ) * 0.621371 <= ?
                    ", [$latitude, $latitude, $longitude, $radius]);
                });
            }

            // Sorting (default: newest first)
            if (isset($filters['sort_by'])) {
                switch ($filters['sort_by']) {
                    case 'newest':
                        $query->orderBy('created_at', 'desc');
                        break;
                    case 'oldest':
                        $query->orderBy('created_at', 'asc');
                        break;
                    default:
                        $query->orderBy('created_at', 'desc');
                }
            } else {
                $query->orderBy('created_at', 'desc');
            }

            // Pagination
            $perPage = $filters['per_page'] ?? 12;
            $artworks = $query->paginate($perPage);

            // Transform the results to match the expected format (similar to artists)
            $transformedResults = $artworks->getCollection()->map(function ($artwork) {
                return (object) [
                    'id' => $artwork->id,
                    'name' => $artwork->user->name,
                    'username' => $artwork->user->username,
                    'profile_image' => $artwork->user->profile_image,
                    'title' => $artwork->title,
                    'image' => $artwork->image,
                    'style' => $artwork->style ? $artwork->style->title : null,
                    'subject' => $artwork->subject ? $artwork->subject->title : null,
                    'placement' => $artwork->placement ? $artwork->placement->title : null,
                    // 'zipcode' => $artwork->zipcode,
                    // 'country' => $artwork->country,
                    'zipcode' => $artwork->user->zipcode,
                    'country' => $artwork->user->country,
                    'city' => $artwork->user->city,
                    'state' => $artwork->user->state,
                    'created_at' => $artwork->created_at,
                    'artistData' => $artwork->user->artistData,
                ];
            });
            //${artist.city && artist.state ? artist.city + ', ' + artist.state : 'N/A'}

            return new \Illuminate\Pagination\LengthAwarePaginator(
                $transformedResults,
                $artworks->total(),
                $artworks->perPage(),
                $artworks->currentPage(),
                ['path' => \Illuminate\Pagination\Paginator::resolveCurrentPath()]
            );
        }
        //Logic for $filterType = 'artist'
        $query = User::with(['artistData', 'artworks'])
            ->where('type', 'artist')
            ->where('account_hold', 0);

        // Apply artist name filter
        // if (!empty($filters['artist_name'])) {
        //     $query->where('name', 'LIKE', "%{$filters['artist_name']}%");
        // }
        // Apply artist name filter (search in user's name)
        if (!empty($filters['artist_name'])) {
            // If artist_name is an ID (numeric), filter by ID
            if (is_numeric($filters['artist_name'])) {
                $query->where('id',$filters['artist_name']);
            } else {
                // Otherwise, filter by name (for backward compatibility)
                $query->where('name', 'LIKE', "%{$filters['artist_name']}%");
            }
        }


        // Apply style filter (from artist_data.specialty, specialty2, specialty3, specialty4, specialty5)
        if (!empty($filters['style'])) {
            $query->whereHas('artistData', function ($q) use ($filters) {
                $q->where(function ($subQ) use ($filters) {
                    $subQ->where('specialty', $filters['style'])
                        ->orWhere('specialty2', $filters['style'])
                        ->orWhere('specialty3', $filters['style'])
                        ->orWhere('specialty4', $filters['style'])
                        ->orWhere('specialty5', $filters['style']);
                });
            });
        }

        // Apply location filter
        if (!empty($filters['location'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('city', 'LIKE', "%{$filters['location']}%")
                ->orWhere('state', 'LIKE', "%{$filters['location']}%")
                ->orWhere('country', 'LIKE', "%{$filters['location']}%");
            });
        }
        // NEW: Apply zip code filter when latitude and longitude are provided but distance is empty
        if (!empty($filters['zip_code']) && isset($filters['latitude']) && isset($filters['longitude']) && empty($filters['distance'])) {
            $query->where('zipcode', $filters['zip_code']);
        }

        // Apply rate and experience filters
        if (isset($filters['min_hourly_rate'])) {
            $query->whereHas('artistData', function ($q) use ($filters) {
                $q->where('hourly_rate', '>=', $filters['min_hourly_rate']);
            });
        }

        if (isset($filters['max_hourly_rate'])) {
            $query->whereHas('artistData', function ($q) use ($filters) {
                $q->where('hourly_rate', '<=', $filters['max_hourly_rate']);
            });
        }

        if (isset($filters['min_years_in_trade'])) {
            $query->whereHas('artistData', function ($q) use ($filters) {
                $q->where('years_in_trade', '>=', $filters['min_years_in_trade']);
            });
        }

        if (isset($filters['max_years_in_trade'])) {
            $query->whereHas('artistData', function ($q) use ($filters) {
                $q->where('years_in_trade', '<=', $filters['max_years_in_trade']);
            });
        }

        // Apply special services and languages filters
        if (!empty($filters['special_services'])) {
            $query->whereHas('artistData', function ($q) use ($filters) {
                foreach ($filters['special_services'] as $service) {
                    $q->orWhere('unique_offerings', 'LIKE', "%{$service}%");
                }
            });
        }

        if (!empty($filters['languages'])) {
            $query->whereHas('artistData', function ($q) use ($filters) {
                foreach ($filters['languages'] as $language) {
                    $q->where('language_spoken', 'LIKE', "%{$language}%");
                }
            });
        }

         // Apply distance filter when latitude, longitude, and distance are all provided
        if (isset($filters['latitude']) && isset($filters['longitude']) && isset($filters['distance']) && !empty($filters['distance'])) {
            $latitude = $filters['latitude'];
            $longitude = $filters['longitude'];
            $radius = $filters['distance'];

            $query->whereRaw("
                6371 * 2 * ASIN(
                    SQRT(
                        POWER(SIN((RADIANS(? - latitude) / 2)), 2) +
                        COS(RADIANS(?)) * COS(RADIANS(latitude)) *
                        POWER(SIN((RADIANS(? - longitude) / 2)), 2)
                    )
                ) * 0.621371 <= ?
            ", [$latitude, $latitude, $longitude, $radius]);
        }

        // Sorting
        if (isset($filters['sort_by'])) {
            switch ($filters['sort_by']) {
                case 'name_asc':
                    $query->orderBy('name', 'asc');
                    break;
                case 'name_desc':
                    $query->orderBy('name', 'desc');
                    break;
                case 'rate_low':
                    $query->join('artist_data', 'users.id', '=', 'artist_data.artist_id')
                        ->orderBy('artist_data.hourly_rate', 'asc');
                    break;
                case 'rate_high':
                    $query->join('artist_data', 'users.id', '=', 'artist_data.artist_id')
                        ->orderBy('artist_data.hourly_rate', 'desc');
                    break;
                case 'experience_high':
                    $query->join('artist_data', 'users.id', '=', 'artist_data.artist_id')
                        ->orderBy('artist_data.years_in_trade', 'desc');
                    break;
                case 'experience_low':
                    $query->join('artist_data', 'users.id', '=', 'artist_data.artist_id')
                        ->orderBy('artist_data.years_in_trade', 'asc');
                    break;
                case 'newest':
                    $query->orderBy('created_at', 'desc');
                    break;
                case 'oldest':
                    $query->orderBy('created_at', 'asc');
                    break;
                default:
                    $query->orderBy('name', 'asc');
            }
        } else {
            $query->orderBy('name', 'asc');
        }

        // Paginate the results
        $perPage = $filters['per_page'] ?? 12;
        $artists = $query->paginate($perPage);

        return $artists;
    }

    public function getArtistById($id)
    {
        return User::with(['artistData', 'artworks', 'timeData'])
            ->where('id', $id)
            ->where('type', 'artist')
            ->where('account_hold', 0)
            ->first();
    }

    public function getArtistByUsername($username)
    {
        return User::with(['artistData', 'artworks', 'timeData'])
            ->where('username', $username)
            ->where('type', 'artist')
            ->where('account_hold', 0)
            ->first();
    }

    public function getArtistCarousels($artistId)
    {
        return Carousel::where('user_id', $artistId)
        ->get();
    }

    public function getArtistsLocator($filters = [])
    {
        //echo "<pre>";print_r($filters);
        $query = User::with(['artistData', 'artworks'])
            ->where('type', 'artist')
            ->where('account_hold', 0);
        //echo "<pre>";print_r($query);exit;
        // NEW: Apply zip code filter when latitude and longitude are provided but distance is empty
        if (!empty($filters['zip_code']) && isset($filters['latitude']) && isset($filters['longitude']) && empty($filters['distance'])) {
            $query->where('zipcode', $filters['zip_code']);
        }
        // Apply distance filter when latitude, longitude, and distance are all provided
        if (isset($filters['latitude']) && isset($filters['longitude']) && isset($filters['distance']) && !empty($filters['distance'])) {
            $latitude = $filters['latitude'];
            $longitude = $filters['longitude'];
            $radius = $filters['distance'];

            $query->whereRaw("
                6371 * 2 * ASIN(
                    SQRT(
                        POWER(SIN((RADIANS(? - latitude) / 2)), 2) +
                        COS(RADIANS(?)) * COS(RADIANS(latitude)) *
                        POWER(SIN((RADIANS(? - longitude) / 2)), 2)
                    )
                ) * 0.621371 <= ?
            ", [$latitude, $latitude, $longitude, $radius]);
        }
        $query->orderBy('name', 'asc');
        return $query->get();
    }
}
