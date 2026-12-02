<?php

namespace App\Http\Controllers\artist;

use App\Http\Controllers\Controller;
use App\Models\ArtistData;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * Studio Admin = the artist's receptionist / office manager.
 *
 * No separate user account: the artist sets a "Studio Admin Password" on their profile
 * (artist_data.shop_password, hashed). The studio admin signs in with the artist's
 * Shop/Studio Email + that password and is logged into THAT artist's panel with the
 * session flag "studio_admin", which limits them to Dashboard, Walk In and Appointments
 * (see RestrictStudioAdmin middleware). The artist's own subscription plan still applies.
 */
class StudioAdminAuthController extends Controller
{
    public const SESSION_KEY = 'studio_admin';

    public function showLoginForm()
    {
        if (Auth::guard('artists')->check() && session()->has(self::SESSION_KEY)) {
            return redirect()->route('artists.dashboard');
        }

        return view('auth.studio_admin_login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $email = strtolower(trim($request->email));
        $invalid = back()->withInput($request->only('email'))
            ->with('msg', 'Invalid Studio Admin email or password.');

        // A studio email can be shared by several artists; the password decides whose dashboard opens.
        $match = ArtistData::whereRaw('LOWER(shop_email) = ?', [$email])
            ->whereNotNull('shop_password')
            ->get()
            ->first(fn ($data) => Hash::check($request->password, $data->shop_password));

        if (!$match) {
            Log::info("Studio Admin login failed for {$email}");
            return $invalid;
        }

        $artist = User::where('id', $match->artist_id)->where('type', 'artist')->first();
        if (!$artist || (string) $artist->status !== '1') {
            return back()->withInput($request->only('email'))
                ->with('msg', 'This artist account is not active. Please contact the artist.');
        }

        // Same rule as the artist: an account on hold can't be used
        if ((int) $artist->account_hold === 1) {
            return back()->withInput($request->only('email'))
                ->with('msg', 'This artist account is on hold. Please contact the artist.');
        }

        if ($artist->artist_verified !== 'Verified') {
            return back()->withInput($request->only('email'))
                ->with('msg', 'The artist has not finished setting up their account yet. Please ask the artist to complete it first.');
        }

        // Fresh session, then sign in as the artist and mark it as a Studio Admin session.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        Auth::guard('artists')->login($artist);
        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, [
            'artist_id' => $artist->id,
            'email' => $email,
            'logged_in_at' => now('America/Los_Angeles')->toDateTimeString(),
        ]);

        Log::info("Studio Admin login for artist #{$artist->id} ({$email})");

        return redirect()->route('artists.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::guard('artists')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('studioAdminLogin');
    }
}
