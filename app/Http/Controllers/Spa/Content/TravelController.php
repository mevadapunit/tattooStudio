<?php

namespace App\Http\Controllers\Spa\Content;

use App\Http\Controllers\Spa\SpaController;
use App\Http\Middleware\RestrictLimitedTierFeatures;
use App\Mail\TravelAnnouncementMail;
use App\Models\TravelDestination;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/**
 * Traveling (guest spots / conventions) for artists and sales (replaces travel.* in
 * App\Http\Controllers\artist\TravelController). ARTIST sees own trips, SALES the trips of their
 * artists. Limited-tier artists are blocked like the Blade `restrict.limited.tier` middleware.
 */
class TravelController extends SpaController
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $this->checkPlan($request);
            return $next($request);
        });
    }

    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('q', ''));
        $query = $this->artistScope(TravelDestination::with('artist:id,name,username,profile_image'), 'artist_id', $request)
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('destination_name', 'like', "%{$search}%")
                ->orWhere('city', 'like', "%{$search}%")
                ->orWhere('state', 'like', "%{$search}%")
                ->orWhereHas('artist', fn ($a) => $a->where('name', 'like', "%{$search}%")->orWhere('username', 'like', "%{$search}%"))));

        // Blade: start_date between the two dates. Either end may be left open here.
        if ($from = $this->parseDay($request->query('from'))) {
            $query->whereDate('start_date', '>=', $from);
        }
        if ($to = $this->parseDay($request->query('to'))) {
            $query->whereDate('start_date', '<=', $to);
        }

        return response()->json($this->paginate($query, $request, [
            'createdAt' => 'created_at',
            'startDate' => 'start_date',
            'destinationName' => 'destination_name',
        ], fn (TravelDestination $t) => $this->row($t), '-createdAt') + [
            'today' => now(self::TZ)->toDateString(),
        ]);
    }

    /** Artists the current user may add trips for (the Blade create/edit dropdown). */
    public function artists(): JsonResponse
    {
        $query = User::where('type', 'artist')->select('id', 'name', 'username')->orderBy('name');
        $ids = $this->scopedArtistIds();
        if ($ids !== null) {
            $query->whereIn('id', $ids);
        }
        return response()->json(['data' => $query->get()->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'username' => $u->username])]);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json($this->row($this->own($id)));
    }

    public function store(Request $request): JsonResponse
    {
        $this->forceOwnArtist($request);
        $validated = $request->validate([
            'artist_id' => 'required|exists:users,id',
            'destination_name' => 'required|string|max:255',
            'address' => 'required|string',
            'address_line_2' => 'nullable|string',
            'city' => 'required|string',
            'state' => 'required|string',
            'country' => 'required|string',
            'zip_code' => 'required|string',
            'description' => 'nullable|string',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'show_on_date' => 'nullable|date|after_or_equal:today',
        ]);
        $this->assertArtist((int) $validated['artist_id']);

        $validated['send_email'] = $request->boolean('send_email') ? 1 : 0;
        $validated['show_on_profile'] = $request->boolean('show_on_profile') ? 1 : 0;

        if ($validated['show_on_profile'] && empty($request->show_on_date)) {
            $this->validationError('show_on_date', 'Show on date is required when Show on Profile is checked');
        }
        if (!$validated['show_on_profile']) {
            $validated['show_on_date'] = null;
        }

        $travel = TravelDestination::create($validated);

        if ($validated['send_email']) {
            $this->broadcastEmail($travel);
        }

        return $this->ok(['message' => 'Travel destination created successfully!', 'id' => $travel->id]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $travel = $this->own($id);
        $this->forceOwnArtist($request);

        $validated = $request->validate([
            'artist_id' => 'required|exists:users,id',
            'destination_name' => 'required|string|max:255',
            'address' => 'required|string',
            'address_line_2' => 'nullable|string',
            'city' => 'required|string',
            'state' => 'required|string',
            'country' => 'required|string',
            'zip_code' => 'required|string',
            'description' => 'nullable|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'show_on_date' => [
                'nullable',
                function ($attribute, $value, $fail) use ($request) {
                    if ($request->boolean('show_on_profile')) {
                        if (empty($value)) {
                            $fail('The Show On Artist Page/Email Broadcast field is required when adding a travel banner.');
                        } elseif (Carbon::parse($value)->lt(today())) {
                            $fail('The Show On Artist Page/Email Broadcast field must be today or a future date.');
                        }
                    }
                },
            ],
        ]);
        $this->assertArtist((int) $validated['artist_id']);

        $sendNow = $request->boolean('send_email');
        $validated['show_on_profile'] = $request->boolean('show_on_profile') ? 1 : 0;
        if (!$validated['show_on_profile']) {
            $validated['show_on_date'] = null;
        }
        // The Blade edit form came back with "send email" pre-ticked and re-sent the broadcast on
        // every save. Here it is only sent when ticked again; the flag keeps that one was sent.
        $validated['send_email'] = ($sendNow || $travel->send_email) ? 1 : 0;

        $travel->update($validated);

        if ($sendNow) {
            $this->broadcastEmail($travel->fresh('artist'));
        }

        return $this->ok(['message' => 'Travel destination updated successfully!']);
    }

    public function destroy(string $id): JsonResponse
    {
        $this->own($id)->delete();
        return $this->ok(['message' => 'Travel destination deleted successfully!']);
    }

    /** Same check as RestrictLimitedTierFeatures (Tier L artists, impersonation sessions bypass). */
    private function checkPlan(Request $request): void
    {
        $response = app(RestrictLimitedTierFeatures::class)->handle($request, fn () => null);
        if ($response) {
            $message = $response instanceof JsonResponse ? ($response->getData(true)['message'] ?? null) : null;
            $this->fail(403, 'PLAN_RESTRICTED', $message ?: 'This feature is not accessible in your current plan. If you want to use it, please upgrade your subscription plan.');
        }
    }

    private function own(string $id): TravelDestination
    {
        if (!is_numeric($id)) {
            try {
                $id = decrypt($id); // Blade edit URLs carry encrypt($id)
            } catch (DecryptException) {
                $this->notFound('This trip');
            }
        }
        $travel = TravelDestination::with('artist:id,name,username,profile_image')->find((int) $id);
        if (!$travel || !$this->canSeeArtist((int) $travel->artist_id)) {
            $this->notFound('This trip');
        }
        return $travel;
    }

    private function forceOwnArtist(Request $request): void
    {
        if ($this->role() === 'ARTIST') {
            $request->merge(['artist_id' => $this->user()->id]);
        }
    }

    private function assertArtist(int $artistId): void
    {
        if (!$this->canSeeArtist($artistId) || !User::where('id', $artistId)->where('type', 'artist')->exists()) {
            $this->validationError('artist_id', 'Choose one of your artists.');
        }
    }

    private function validationError(string $field, string $message): never
    {
        throw \Illuminate\Validation\ValidationException::withMessages([$field => $message]);
    }

    private function parseDay($value): ?string
    {
        if (!$value) {
            return null;
        }
        foreach (['Y-m-d', 'm/d/Y', 'm-d-Y'] as $format) {
            try {
                return Carbon::createFromFormat($format, $value)->format('Y-m-d');
            } catch (\Throwable) {
            }
        }
        return null;
    }

    /** Copied from artist\TravelController::broadcastEmail / getArtistCustomers. */
    private function broadcastEmail(TravelDestination $travel): void
    {
        $artist = $travel->artist;
        $customers = User::where('type', 'Customer')
            ->whereHas('conversions', fn ($q) => $q->where('artist_id', $artist->id))
            ->get();
        foreach ($customers as $customer) {
            Mail::to($customer->email)->send(new TravelAnnouncementMail($travel, $artist, $customer));
        }
    }

    private function row(TravelDestination $t): array
    {
        $today = now(self::TZ)->toDateString();
        $start = $this->day($t->start_date);
        $end = $this->day($t->end_date);
        $showOn = $this->day($t->show_on_date);
        $status = $end && $end < $today ? 'past' : ($start && $start > $today ? 'upcoming' : 'active');
        $banner = !$t->show_on_profile ? 'off' : ($end && $end < $today ? 'ended' : ($showOn && $showOn > $today ? 'scheduled' : 'live'));

        return [
            'id' => $t->id,
            'artistId' => (int) $t->artist_id,
            'destinationName' => $t->destination_name,
            'address' => $t->address,
            'addressLine2' => $t->address_line_2,
            'city' => $t->city,
            'state' => $t->state,
            'country' => $t->country,
            'zipCode' => $t->zip_code,
            'description' => $t->description,
            'startDate' => $start,
            'endDate' => $end,
            'showOnProfile' => (bool) $t->show_on_profile,
            'showOnDate' => $showOn,
            'sendEmail' => (bool) $t->send_email,
            'status' => $status,
            'banner' => $banner,
            'artist' => $t->artist ? ['id' => $t->artist->id, 'name' => $t->artist->name, 'username' => $t->artist->username] : null,
            'createdAt' => $this->stamp($t->created_at),
        ];
    }
}
