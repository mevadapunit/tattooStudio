<?php

namespace App\Http\Controllers\Spa\Quotes;

use App\Models\CustomerConversion;
use App\Models\Quote;
use App\Models\Tattoform;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Client profile for an artist (DashboardController viewUserDetails, editUserNoteField,
 * loadMoreArtworksArtistByUser): client info, note, payments, medical forms, artworks.
 * Artist sessions only, and only for people linked to the artist (the Blade page took any id).
 */
class ClientController extends QuotesBase
{
    public function show(int $id): JsonResponse
    {
        $user = $this->client($id);
        $artistId = $this->user()->id;

        $payments = DB::table('payments')
            ->leftJoin('appointments', 'payments.appointment_id', '=', 'appointments.id')
            ->leftJoin('placements', 'payments.placement', '=', 'placements.id')
            ->where('payments.customer_id', $user->id)
            ->where('payments.artist_id', $artistId)
            ->select('payments.*', 'appointments.appointment_identifier', 'placements.title as placement_title')
            ->orderBy('payments.date', 'DESC')
            ->get();

        $forms = DB::table('tatto_form')
            ->leftJoin('appointments', 'tatto_form.quote_id', '=', 'appointments.quote_id')
            ->where('tatto_form.user_id', $user->id)
            ->where('tatto_form.artist_id', $artistId)
            ->select('tatto_form.id', 'tatto_form.todaysdate', 'tatto_form.quote_id', 'appointments.appointment_identifier')
            ->orderBy('tatto_form.todaysdate', 'DESC')
            ->get();
        $pdfs = Quote::whereIn('id', $forms->pluck('quote_id')->filter())->pluck('pdf_path', 'id');

        $sum = fn ($k) => round((float) $payments->sum($k), 2);

        return response()->json(['data' => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'avatarUrl' => $this->avatar($user->profile_image),
            'convertedAt' => $this->day($user->coverted_date),
            'dob' => $this->day($user->dob),
            'sex' => $user->sex,
            'address' => $user->address,
            'address2' => $user->address2,
            'city' => $user->city,
            'state' => $user->state,
            'zipcode' => $user->zipcode,
            'country' => $user->country,
            'note' => $user->note,
            'payments' => $payments->map(fn ($p) => [
                'id' => $p->id,
                'date' => $this->day($p->date),
                'appointmentId' => $p->appointment_id,
                'appointmentIdentifier' => $p->appointment_identifier,
                'design' => $p->design,
                'placement' => $p->placement_title,
                'price' => $this->money($p->price),
                'paid' => $this->money($p->deposit_total),
                'totalDue' => $this->money($p->total_due),
                'tips' => $this->money($p->tips),
                'fees' => $this->money($p->fees),
                'paymentMethod' => $p->payment_method,
                'shopPercentage' => $this->money($p->shop_percentage),
                'artistPercentage' => $this->money($p->artist_percentage),
            ])->values(),
            'totals' => [
                'price' => $sum('price'), 'paid' => $sum('deposit_total'), 'totalDue' => $sum('total_due'), 'tips' => $sum('tips'),
                'fees' => $sum('fees'), 'shopPercentage' => $sum('shop_percentage'), 'artistPercentage' => $sum('artist_percentage'),
            ],
            'medicalForms' => $forms->unique('id')->map(fn ($f) => [
                'id' => $f->id,
                'date' => $this->day($f->todaysdate),
                'appointmentIdentifier' => $f->appointment_identifier,
                'pdfUrl' => $f->quote_id ? ($pdfs[$f->quote_id] ?? null) : null,
            ])->values(),
        ]]);
    }

    /** Artworks the artist tagged with this client, 8 per page. */
    public function artworks(Request $request, int $id): JsonResponse
    {
        $user = $this->client($id);
        $query = DB::table('artworks')->where('customer_id', $user->id)->where('user_id', $this->user()->id);
        return response()->json($this->paginate($query, $request, ['createdAt' => 'created_at'], fn ($a) => [
            'id' => $a->id,
            'title' => $a->title,
            'imageUrl' => $a->image && File::exists(public_path('storage/ArtworkImage/' . $a->image)) ? asset('storage/ArtworkImage/' . $a->image) : null,
            'createdAt' => $this->stamp($a->created_at),
        ], '-createdAt'));
    }

    public function note(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:5000']]);
        $user = $this->client($id);
        $user->note = $data['note'] ?? null;
        $user->save();
        return $this->ok(['message' => 'Note updated successfully.', 'note' => $user->note]);
    }

    /** A person the signed-in artist created, converted or worked with. */
    private function client(int $id): User
    {
        $artistId = $this->user()->id;
        $user = User::find($id);
        $linked = $user && $user->id !== $artistId && (
            (int) $user->created_by === $artistId
            || CustomerConversion::where('user_id', $user->id)->where('artist_id', $artistId)->exists()
            || Quote::where('user_id', $user->id)->where('artist_id', $artistId)->exists()
            || Tattoform::where('user_id', $user->id)->where('artist_id', $artistId)->exists()
            || DB::table('payments')->where('customer_id', $user->id)->where('artist_id', $artistId)->exists()
        );
        if (!$linked) {
            $this->notFound('This client');
        }
        return $user;
    }
}
