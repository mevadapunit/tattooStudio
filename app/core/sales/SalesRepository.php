<?php

namespace App\core\sales;

use App\Models\User;
use App\Models\Sales;   
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

class SalesRepository implements SalesInterface
{
    public function getAllSales($request = null)
    {
        $searchCustomer = trim($request->search_customer);
        $artistQuery =  User::whereNotIn('id', [1])->where('type', 'sales')->orderBy('id', 'DESC');
        if (!empty($searchCustomer)) {
            $artistQuery->where(function ($query) use ($searchCustomer) {
                $query->where('username', 'LIKE', "%{$searchCustomer}%")
                    ->orWhere('name', 'LIKE', "%{$searchCustomer}%")
                    ->orWhere('email', 'LIKE', "%{$searchCustomer}%");
            });
        }
        return $artistQuery->get();
    }

    public function storeSalesData(array $data)
    {
        if (isset($data['profile_image']) && $data['profile_image'] != null) {
            $content_db = time() . rand(0000, 9999) . "." . $data['profile_image']->getClientOriginalExtension();
            $data['profile_image']->storeAs("public/ProfileImage", $content_db);
            $data['profile_image'] = $content_db;
        }

        $data['password'] = Hash::make($data['password']);
        $data['type'] = "sales";

        $user = User::create($data);

        // ================= SALES TABLE ENTRY =================
        Sales::create([
            'user_id' => $user->id,
            'email'   => $user->email,
            'status'  => 1,
        ]);

        return $user;
    }

    public function getSingleSales($id)
    {
        $find =  User::with('artworks', 'artworks.views', 'artworks.likes',  'artworks.comments', 'timeData', 'bannerImages')->where('id', $id)->first();
        if ($find) {
            return $find;
        } else {
            return 'Not Found';
        }
    }

    public function updateSales($data, $id)
    {
        $find =  User::where('id', $id)->first();
        if ($find) {

            if (isset($data['profile_image']) && $data['profile_image'] != null) {
                File::delete(public_path("storage/ProfileImage/" . $find->profile_image));
                $content_db = time() . rand(0000, 9999) . "." . $data['profile_image']->getClientOriginalExtension();
                $data['profile_image']->storeAs("public/ProfileImage", $content_db);
                $data['profile_image'] = $content_db;
            }

            if (isset($data['password']) && $data['password'] != null) {
                $data['password'] = Hash::make($data['password']);
            } else {
                $data['password'] = $find->password;
            }

            $updated = $find->update($data);

            // ================= KEEP SALES TABLE EMAIL IN SYNC =================
            if (isset($data['email'])) {
                Sales::where('user_id', $id)->update(['email' => $data['email']]);
            }

            return $updated;
        } else {
            return 'No data';
        }
    }

    public function deleteSales($id)
    {
        $find =  User::where('id', $id)->first();
        if ($find) {
            foreach ($find->artworks as $art) {
                $art->delete();
            }

            foreach ($find->bannerImages as $bannerImage) {
                $bannerImage->delete();
            }

            // ================= SALES TABLE ENTRY DELETE =================
            Sales::where('user_id', $id)->delete();

            return $find->delete();
        }
        return 'not found';
    }
}