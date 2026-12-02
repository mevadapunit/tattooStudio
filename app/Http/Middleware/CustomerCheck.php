<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Quote;
use App\Models\Appointment;

class CustomerCheck
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if the user is authenticated as a customer
        if(!Auth::guard('customers')->check()) {
            return redirect()->route('customerLogin', ['redirect' => urlencode(url()->current())])->with("msg", "Please login first");
            //return redirect()->route('customerLogin')->with("msg", "Please login first");
        }
        // Get the logged-in customer's ID
        $customerId =  Auth::guard('customers')->user()->id;
        // Check if the route has a booking_identifier parameter
        if ($request->route()->hasParameter('booking_identifier')) {
            $bookingIdentifier = $request->route('booking_identifier');
            $quote = Quote::where('booking_identifier', $bookingIdentifier)
                          ->where('user_id', $customerId)
                          ->first();
            if (!$quote) {
                return redirect()->route('customerLogin', ['redirect' => urlencode(url()->current())])->with('msg', 'Unauthorized access.');
                //return redirect()->route('customerLogin')->with('msg', 'Unauthorized access.');
            }
        }

        // Check if the route has an appointment_identifier parameter
        if ($request->route()->hasParameter('appointment_identifier')) {
            $appointmentIdentifier = $request->route('appointment_identifier');
            $appointment = Appointment::where('appointment_identifier', $appointmentIdentifier)
                                      ->where('user_id', $customerId)
                                      ->first();
            if (!$appointment) {
                return redirect()->route('customerLogin', ['redirect' => urlencode(url()->current())])->with('msg', 'Unauthorized access.');
                //return redirect()->route('customerLogin')->with('msg', 'Unauthorized access.');
            }
        }
        return $next($request);
    }
}
