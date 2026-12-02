<?php
namespace App\core\customers;

use App\Models\User;
use App\Models\Quote;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;
use DB;
use App\Helper\UserHelper;

class TattoQuoteRepository implements TattoQuoteInterface
{

	public function storeTattoQuoteData(array $data)
    {
    

        return Quote::create($data);

    }
     /**
     * Update an existing TattoQuote.
     *
     * @param int $id
     * @param array $data
     * @return \App\Models\Quote
     */
    public function updateQuoteData($id, array $data)
    {
        $quote = Quote::findOrFail($id);
        $quote->update($data);
        return $quote;
    }
    public function getQuoteByBookingIdentifier(string $bookingIdentifier)
    {
        return Quote::with(['artist', 'artist.artistData', 'user'])
            ->where('booking_identifier', $bookingIdentifier)
            //->where('isarchive', 0)
            ->where('quote_type', 0)
            ->first();
    }

    public function getQuoteById(int $id)
    {
        return Quote::with(['artist', 'artist.artistData', 'user'])
            ->where('id', $id)
            //->where('isarchive', 0)
            ->where('quote_type', 0)
            ->first();
    }
}