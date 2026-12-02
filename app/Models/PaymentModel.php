<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class PaymentModel extends Model
{
    protected $table = 'payments';
    public $timestamps = false;
    use HasFactory;

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function artist()
    {
        return $this->belongsTo(User::class, 'artist_id');
    }


    public function placementData()
    {
        return $this->belongsTo(Placement::class, 'placement', 'id');
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id', 'id');
    }
    public function appointment()
    {
        return $this->belongsTo(Appointment::class, 'appointment_id', 'id');
    }
    public function quote()
    {
        return $this->belongsTo(Quote::class, 'quote_id');
    }


    public function getPaymentMethodsAttribute()
    {
        if (!empty($this->payment_method)) {
            return $this->payment_method;
        }

        $log = json_decode($this->deposit_log, true);
        $methods = [];

        if (is_array($log)) {
            foreach ($log as $entry) {
                if (!empty($entry['method']) && !in_array($entry['method'], $methods)) {
                    $methods[] = $entry['method'];
                }
            }
        }

        return implode(', ', $methods);
    }

}
