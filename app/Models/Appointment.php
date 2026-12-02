<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    use HasFactory;

    //protected $fillable = ['user_id','artist_id','message','availability'];
    protected $fillable = [
        'artist_id',
        'user_id',
        'quote_id',
        'design_name',
        'start_datetime',
        'end_datetime',
        'old_start_datetime',
        'old_end_datetime',
        'total_quote',
        'deposit_amount',
        'deposit_required',
        'appointment_status',
        'transaction_id',
        'payment_method',
        'refunded_transaction_id',
        'status',
        'notes',
        'appointment_identifier',
        'isarchive',
        'reschedule_count',
        // 'created_at',
        // 'updated_at'

    ];

    protected $casts = [
        'start_datetime' => 'datetime',
        'end_datetime' => 'datetime',
        'old_start_datetime' => 'datetime',
        'old_end_datetime' => 'datetime',
        'reminder_sent_at' => 'datetime',
    ];

    public $timestamps = false;

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function artist()
    {
        return $this->belongsTo(User::class, 'artist_id');
    }
    public function quote()
    {
        return $this->belongsTo(Quote::class, 'quote_id');
    }

    public function payment()
    {
        return $this->hasOne(PaymentModel::class, 'appointment_id', 'id');
    }
}
