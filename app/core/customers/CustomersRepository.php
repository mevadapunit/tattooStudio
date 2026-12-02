<?php
namespace App\core\customers;

use App\Models\User;
use App\Models\Customers;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;
use DB;
use App\Helper\UserHelper;

class CustomersRepository implements CustomersInterface
{

    public function storeCustomerData(array $data)
    {
        // ================= EMAIL CHECK: allow same email as artist, block duplicate customer =================
        $existingCustomer = User::where('email', $data['email'])->where('type', 'customer')->first();
        if ($existingCustomer) {
            throw new \Exception('Email already registered as customer');
        }

        if (isset($data['profile_image']) && $data['profile_image'] != null) {
            $content_db = time() . rand(0000, 9999) . "." . $data['profile_image']->getClientOriginalExtension();
            $data['profile_image']->storeAs("public/ProfileImage", $content_db);
            $data['profile_image'] = $content_db;
        }

        $data['password'] = Hash::make($data['password']);
        $data['type'] = "customer";
        $data['name'] = $data['firstname'].' '.$data['lastname'];
        $data['state'] = $data['customer_state'];
        $data['phone'] = $data['mobile_number'];
        $data['dob'] = UserHelper::change_dateformat($data['dob']);

        $user = User::create($data);

        Customers::create([
            'user_id' => $user->id,
            'email'   => $user->email,
            'status'  => 1,
        ]);

        return $user;
    }

}