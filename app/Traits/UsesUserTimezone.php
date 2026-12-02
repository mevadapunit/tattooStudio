<?php
// app/Traits/UsesUserTimezone.php
namespace App\Traits;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cookie;

trait UsesUserTimezone
{
    /**
     * List of date fields to convert (add your custom fields here)
     */
    protected static $timezoneDateFields = [
        'discounted_date', //From 'quotes' table 
        'start_datetime', //From 'appointments' table 
        'end_datetime', //From 'appointments' table 
        'old_start_datetime', //From 'appointments' table 
        'old_end_datetime', //From 'appointments' table 
        'availability',  //From 'appointments' table 
        // Add other date/datetime fields from your tables
    ];

    /**
     * Convert a timestamp to the user's timezone.
     */
    protected function convertToUserTimezone($value)
    {
        if (is_null($value)) {
            return $value;
        }

        $timezone = Cookie::get('user_timezone', 'UTC');
          \Log::info("Timezone from cookie: " . $timezone); // Debug line
        return Carbon::parse($value)->timezone($timezone);
    }

    /**
     * Override the default getAttribute method to handle ALL date fields.
     */
    public function getAttribute($key)
    {
        $value = parent::getAttribute($key);

        // Check if the attribute is a default timestamp (created_at, updated_at, etc.)
        if (in_array($key, $this->getDates()) && !is_null($value)) {
            return $this->convertToUserTimezone($value);
        }

        // Check if the attribute is in our custom date fields list
        if (in_array($key, self::$timezoneDateFields) && !is_null($value)) {
            return $this->convertToUserTimezone($value);
        }

        return $value;
    }

    /**
     * Ensure timestamps are converted when serialized to array/JSON.
     */
    public function toArray()
    {
        $array = parent::toArray();

        $timezone = Cookie::get('user_timezone', 'UTC');

        // Convert default timestamps
        foreach ($this->getDates() as $date) {
            if (isset($array[$date]) && !is_null($array[$date])) {
                $array[$date] = Carbon::parse($array[$date])
                    ->timezone($timezone)
                    ->toDateTimeString();
            }
        }

        // Convert custom date fields
        foreach (self::$timezoneDateFields as $field) {
            if (isset($array[$field]) && !is_null($array[$field])) {
                $array[$field] = Carbon::parse($array[$field])
                    ->timezone($timezone)
                    ->toDateTimeString();
            }
        }

        return $array;
    }

    /**
     * Convert the model to its JSON representation.
     */
    public function jsonSerialize(): mixed
    {
        return $this->toArray();
    }
}