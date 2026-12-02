<?php

namespace App\Http\Controllers\Spa\Showcase;

use App\core\artwork\ArtworkInterface;
use App\Models\Artwork;
use App\Models\PaymentModel;
use App\Models\Placement;
use App\Models\Style;
use App\Models\Subject;
use App\Models\User;
use App\Services\ArtistTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Artworks for ADMIN (all), SALES (their artists) and ARTIST (own).
 * Replaces Admin\Artworks\ArtworkController (artworks.*, artworks.socialErrors) and
 * artist\ArtworkController (getArtistWiseArtwork, getForm, uploadArtistWiseArtwork, editArtwork,
 * updateArtwork, destroyArtwork, artworkSocialErrors, checkMeta). Upload keeps the same storage
 * (storage/ArtworkImage via ArtworkRepository, raw copy in the public "artworks" disk for Meta)
 * and the same Facebook Page / Instagram auto-post through ArtistTokenService.
 */
class ArtworkController extends ShowcaseController
{
    public function __construct(private ArtworkInterface $artworks, private ArtistTokenService $tokenService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $query = $this->filtered($request)->with(['user', 'customer', 'style', 'subject', 'placement'])->withCount(['likes', 'comments', 'views']);

        $out = $this->paginate($query, $request, ['createdAt' => 'artworks.created_at', 'title' => 'artworks.title'], fn (Artwork $a) => $this->row($a), '-createdAt');

        // Counts for the filter tabs (scope + artist filter only).
        $base = fn () => $this->artistScope(Artwork::query(), 'user_id', $request);
        $out['counts'] = [
            'all' => $base()->count(),
            'public' => $base()->where('is_private', 0)->count(),
            'private' => $base()->where('is_private', 1)->count(),
            'posted' => $base()->where(fn ($w) => $w->where('facebook_page_status', 'posted')->orWhere('instagram_status', 'posted'))->count(),
            'failed' => $base()->where(fn ($w) => $w->where('facebook_page_status', 'failed')->orWhere('instagram_status', 'failed'))->count(),
        ];

        return response()->json($out);
    }

    public function show(int $id): JsonResponse
    {
        $a = $this->find($id);
        $a->load(['user', 'customer', 'style', 'subject', 'placement'])->loadCount(['likes', 'comments', 'views']);
        return response()->json($this->row($a));
    }

    /**
     * GET /showcase/artworks/defaults?artistId=&paymentId=: what the Blade upload form prefilled
     * (artist zipcode, specialty style, and customer / placement / subject from a payment).
     */
    public function defaults(Request $request): JsonResponse
    {
        $payment = null;
        $rawPayment = $request->query('paymentId') ?: $request->query('payment_id');
        if ($rawPayment) {
            $paymentId = ctype_digit((string) $rawPayment) ? (int) $rawPayment : rescue(fn () => (int) decrypt($rawPayment), null, false);
            $payment = $paymentId ? PaymentModel::find($paymentId) : null;
            if ($payment && !$this->canSeeArtist((int) $payment->artist_id)) {
                $payment = null;
            }
        }

        $artistId = match (true) {
            $this->role() === 'ARTIST' => (int) $this->user()->id,
            (bool) $payment => (int) $payment->artist_id,
            default => (int) $request->query('artistId') ?: null,
        };
        if ($artistId && !$this->canSeeArtist($artistId)) {
            $artistId = null;
        }

        $artist = $artistId ? User::find($artistId) : null;
        $specialty = $artistId ? DB::table('artist_data')->where('artist_id', $artistId)->value('specialty') : null;

        $out = [
            'artistId' => $artist?->id,
            'artist' => $this->artistBrief($artist),
            'zipcode' => $artist?->zipcode ? (string) $artist->zipcode : null,
            'styleId' => $specialty && Style::whereKey($specialty)->exists() ? (int) $specialty : null,
            'customer' => null,
            'placementId' => null,
            'subjectId' => null,
            'payment' => null,
        ];

        if ($payment) {
            $customer = $payment->customer_id ? User::find($payment->customer_id) : null;
            $subject = $payment->design ? Subject::where('title', $payment->design)->first() : null;
            $out['customer'] = $customer ? ['id' => $customer->id, 'name' => $customer->name, 'email' => $customer->email] : null;
            $out['placementId'] = $payment->placement && Placement::whereKey($payment->placement)->exists() ? (int) $payment->placement : null;
            $out['subjectId'] = $subject?->id;
            $out['payment'] = ['id' => $payment->id, 'design' => $payment->design, 'date' => $this->day($payment->date)];
        }

        return response()->json($out);
    }

    /** GET /showcase/artworks/meta-check?artistId=: same checks as the Blade /check-meta/{artistId}. */
    public function metaCheck(Request $request): JsonResponse
    {
        $artistId = $this->role() === 'ARTIST' ? (int) $this->user()->id : (int) $request->query('artistId');
        if (!$artistId || !$this->canSeeArtist($artistId)) {
            $this->notFound('This artist');
        }
        $d = User::find($artistId)?->artistData;
        $filled = fn (string $k) => $d && trim((string) ($d->{$k} ?? '')) !== '';

        return response()->json([
            'hasInstagram' => $filled('instagram_account_id') && $filled('instagram_username') && $filled('access_token'),
            'hasFacebook' => $filled('app_id') && $filled('app_secret') && $filled('facebook_page_id') && $filled('facebook_page_name') && $filled('access_token'),
        ]);
    }

    /** POST /showcase/artworks (multipart). Copy of ArtworkController@store / uploadArtistWiseArtwork. */
    public function store(Request $request): JsonResponse
    {
        $artistId = $this->targetArtistId($request);
        $request->validate($this->rules(true) + [
            'postToInstagram' => 'nullable|boolean',
            'postToFacebook' => 'nullable|boolean',
            'instagramCaption' => 'nullable|string|max:2200',
            'facebookCaption' => 'nullable|string',
            'instagramHashtags' => 'nullable|string',
            'instagramMentions' => 'nullable|string',
            'facebookHashtags' => 'nullable|string',
            'facebookMentions' => 'nullable|string',
        ], [], $this->attributes());
        $customerId = $this->checkedCustomer($request);

        $duplicateKey = 'artwork_submit_' . $artistId . '_' . md5($request->styleId . $request->placementId . $request->subjectId . $request->zipcode);
        if (cache()->has($duplicateKey)) {
            $this->fail(409, 'DUPLICATE', 'This artwork was already submitted. Please wait a few seconds and check your gallery.');
        }
        cache()->put($duplicateKey, true, 10);

        try {
            $imagePath = $request->file('image')->store('artworks', 'public');
            $fullImagePath = storage_path('app/public/' . $imagePath);

            $artwork = $this->artworks->storeArtworkData([
                'user_id' => $artistId,
                'style_id' => (int) $request->styleId,
                'placement_id' => (int) $request->placementId,
                'subject_id' => (int) $request->subjectId,
                'image' => $request->file('image'),
                'zipcode' => $request->zipcode,
                'country' => $request->country,
                'is_private' => (int) $request->isPrivate,
                'customer_id' => $customerId,
            ]);
        } catch (\Throwable $e) {
            Log::error('Artwork upload failed: ' . $e->getMessage());
            $this->fail(500, 'UPLOAD_FAILED', 'Failed to upload artwork: ' . $e->getMessage());
        }

        $successfulPosts = [];
        $failedPosts = [];
        $defaultCaption = $this->defaultCaption($artwork);

        $instagramCaption = $request->instagramCaption ?: $defaultCaption;
        if ($request->instagramHashtags) {
            $instagramCaption .= ' ' . $this->processHashtags($request->instagramHashtags);
        }
        if ($request->instagramMentions) {
            $instagramCaption .= ' ' . $this->processMentions($request->instagramMentions, 'instagram')['text'];
        }

        $facebookCaption = $request->facebookCaption ?: $defaultCaption;
        $facebookTags = [];
        if ($request->facebookHashtags) {
            $facebookCaption .= ' ' . $this->processHashtags($request->facebookHashtags);
        }
        if ($request->facebookMentions) {
            $mentions = $this->processMentions($request->facebookMentions, 'facebook');
            $facebookCaption .= ' ' . $mentions['text'];
            $facebookTags = $mentions['tags'];
        }

        $artwork->update([
            'instagram_mentions' => $request->instagramMentions,
            'facebook_page_hashtags' => $request->facebookHashtags,
            'facebook_page_mentions' => $request->facebookMentions,
        ]);

        if ($request->boolean('postToFacebook')) {
            Log::info("Attempting Facebook Page post for artwork ID: {$artwork->id}");
            $fb = $this->tokenService->postToFacebookPage($artistId, $facebookCaption, $fullImagePath, false, $facebookTags);
            if ($fb['success']) {
                $artwork->update([
                    'facebook_page_post_id' => $fb['data']['post_id'] ?? $fb['data']['id'] ?? null,
                    'facebook_page_status' => 'posted',
                    'facebook_page_error' => null,
                ]);
                $successfulPosts[] = 'Facebook Page';
            } else {
                $artwork->update(['facebook_page_status' => 'failed', 'facebook_page_error' => $fb['message'] ?? 'Unknown error']);
                $failedPosts[] = 'Facebook Page: ' . ($fb['message'] ?? 'Unknown error');
                Log::error('Facebook Page post failed: ' . ($fb['message'] ?? 'Unknown error'));
            }
        }

        if ($request->boolean('postToInstagram')) {
            Log::info("Attempting Instagram post for artwork ID: {$artwork->id}");
            $publicImageUrl = $this->tokenService->getPublicImageUrl($imagePath);
            if (!$publicImageUrl) {
                $msg = 'Instagram: Requires publicly accessible image URL. Configure cloud storage.';
                $failedPosts[] = $msg;
                $artwork->update(['instagram_status' => 'failed', 'instagram_error' => $msg]);
            } else {
                $ig = $this->tokenService->postToInstagram($artistId, $instagramCaption, $publicImageUrl);
                if ($ig['success']) {
                    $artwork->update(['instagram_post_id' => $ig['data']['id'] ?? null, 'instagram_status' => 'posted', 'instagram_error' => null]);
                    $successfulPosts[] = 'Instagram';
                } else {
                    $artwork->update(['instagram_status' => 'failed', 'instagram_error' => $ig['message'] ?? 'Unknown error']);
                    $failedPosts[] = 'Instagram: ' . ($ig['message'] ?? 'Unknown error');
                    Log::error('Instagram post failed: ' . ($ig['message'] ?? 'Unknown error'));
                }
            }
        }

        $message = 'Artwork uploaded successfully';
        if ($successfulPosts) {
            $message .= ' and posted to ' . implode(', ', $successfulPosts);
        }
        $message .= '.';

        $artwork->refresh()->load(['user', 'customer', 'style', 'subject', 'placement'])->loadCount(['likes', 'comments', 'views']);

        return response()->json([
            'ok' => true,
            'message' => $message,
            'socialFailed' => $failedPosts,
            'artwork' => $this->row($artwork),
        ], 201);
    }

    /** POST /showcase/artworks/{id} (multipart). Copy of ArtworkController@update / updateArtwork; the artist can't change. */
    public function update(Request $request, int $id): JsonResponse
    {
        $artwork = $this->find($id);
        $request->validate($this->rules(false), [], $this->attributes());
        $customerId = $this->checkedCustomer($request);

        $duplicateKey = 'artwork_update_' . $artwork->id . '_' . md5($request->styleId . $request->placementId . $request->subjectId . $request->zipcode);
        if (cache()->has($duplicateKey)) {
            $this->fail(409, 'DUPLICATE', 'This update was already submitted. Please wait a moment.');
        }
        cache()->put($duplicateKey, true, 5);

        $data = [
            'style_id' => (int) $request->styleId,
            'placement_id' => (int) $request->placementId,
            'subject_id' => (int) $request->subjectId,
            'zipcode' => $request->zipcode,
            'country' => $request->country,
            'is_private' => (int) $request->isPrivate,
            'customer_id' => $customerId,
        ];
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image');
        }

        $this->artworks->updateArtwork($data, $artwork->id);

        $artwork->refresh()->load(['user', 'customer', 'style', 'subject', 'placement'])->loadCount(['likes', 'comments', 'views']);
        return response()->json(['ok' => true, 'message' => 'Artwork information updated successfully.', 'artwork' => $this->row($artwork)]);
    }

    public function destroy(int $id): JsonResponse
    {
        $artwork = $this->find($id);
        $this->artworks->deleteArtwork($artwork->id);
        return $this->ok(['message' => 'Artwork deleted successfully.']);
    }

    // ------------------------------------------------------------------

    private function filtered(Request $request)
    {
        $query = $this->artistScope(Artwork::query(), 'artworks.user_id', $request);

        if ($s = trim((string) $request->query('q', ''))) {
            $query->where(fn ($q) => $q->where('artworks.title', 'like', "%{$s}%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%"))
                ->orWhereHas('user', fn ($u) => $u->where('username', 'like', "%{$s}%")->orWhere('name', 'like', "%{$s}%")));
        }
        foreach (['styleId' => 'style_id', 'subjectId' => 'subject_id', 'placementId' => 'placement_id', 'customerId' => 'customer_id'] as $param => $col) {
            if ($v = $request->integer($param)) {
                $query->where("artworks.{$col}", $v);
            }
        }
        match ($request->query('visibility')) {
            'public' => $query->where('artworks.is_private', 0),
            'private' => $query->where('artworks.is_private', 1),
            default => null,
        };
        match ($request->query('social')) {
            'posted' => $query->where(fn ($w) => $w->where('facebook_page_status', 'posted')->orWhere('instagram_status', 'posted')),
            'failed' => $query->where(fn ($w) => $w->where('facebook_page_status', 'failed')->orWhere('instagram_status', 'failed')),
            'none' => $query->where(fn ($w) => $w->where(fn ($x) => $x->whereNull('facebook_page_status')->orWhereNotIn('facebook_page_status', ['posted', 'failed']))
                ->where(fn ($x) => $x->whereNull('instagram_status')->orWhereNotIn('instagram_status', ['posted', 'failed']))),
            default => null,
        };

        return $query->select('artworks.*');
    }

    private function find(int $id): Artwork
    {
        $a = Artwork::find($id);
        if (!$a || !$this->canSeeArtist((int) $a->user_id)) {
            $this->notFound('This artwork');
        }
        return $a;
    }

    private function rules(bool $creating): array
    {
        return [
            'styleId' => 'required|integer|exists:styles,id',
            'placementId' => 'required|integer|exists:placements,id',
            'subjectId' => 'required|integer|exists:subjects,id',
            'country' => 'required|string|max:100',
            'zipcode' => 'required|numeric',
            'image' => ($creating ? 'required' : 'nullable') . '|image|mimes:jpeg,png,jpg' . ($creating ? '' : ',gif'),
            'isPrivate' => 'required|in:0,1',
            'customerId' => 'nullable|integer',
        ];
    }

    private function attributes(): array
    {
        return [
            'styleId' => 'style', 'placementId' => 'placement', 'subjectId' => 'subject', 'isPrivate' => 'visibility',
            'customerId' => 'customer', 'zipcode' => 'zipcode', 'image' => 'artwork image',
            'instagramCaption' => 'Instagram caption', 'facebookCaption' => 'Facebook caption',
        ];
    }

    /** The customer must be one the current user can see (the Blade form only offered those). */
    private function checkedCustomer(Request $request): ?int
    {
        $id = $request->integer('customerId') ?: null;
        if ($id && !$this->customerQuery()->where('users.id', $id)->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['customerId' => 'Choose one of your customers.']);
        }
        return $id;
    }

    private function row(Artwork $a): array
    {
        $social = fn (?string $status, $error, $postId) => [
            'status' => in_array($status, ['posted', 'failed'], true) ? $status : 'pending',
            'error' => $status === 'failed' ? ($error ?: null) : null,
            'postId' => $postId ?: null,
        ];

        return [
            'id' => $a->id,
            'title' => $a->title,
            'imageUrl' => $this->imageUrl('ArtworkImage', $a->image),
            'isPrivate' => (int) $a->is_private === 1,
            'country' => $a->country,
            'zipcode' => $a->zipcode !== null ? (string) $a->zipcode : null,
            'createdAt' => $this->stamp($a->created_at),
            'artistId' => (int) $a->user_id,
            'artist' => $this->artistBrief($a->user),
            'customer' => $a->customer ? ['id' => $a->customer->id, 'name' => $a->customer->name, 'email' => $a->customer->email] : null,
            'style' => $a->style ? ['id' => $a->style->id, 'title' => $a->style->title] : null,
            'subject' => $a->subject ? ['id' => $a->subject->id, 'title' => $a->subject->title] : null,
            'placement' => $a->placement ? ['id' => $a->placement->id, 'title' => $a->placement->title] : null,
            'counts' => ['likes' => (int) ($a->likes_count ?? 0), 'comments' => (int) ($a->comments_count ?? 0), 'views' => (int) ($a->views_count ?? 0)],
            'social' => [
                'facebook' => $social($a->facebook_page_status, $a->facebook_page_error, $a->facebook_page_post_id),
                'instagram' => $social($a->instagram_status, $a->instagram_error, $a->instagram_post_id),
            ],
            'instagramMentions' => $a->instagram_mentions,
            'facebookHashtags' => $a->facebook_page_hashtags,
            'facebookMentions' => $a->facebook_page_mentions,
        ];
    }

    // Caption helpers copied from the Blade ArtworkController.

    private function defaultCaption(Artwork $artwork): string
    {
        $artist = User::find($artwork->user_id);
        $style = Style::find($artwork->style_id);
        $placement = Placement::find($artwork->placement_id);
        $subject = Subject::find($artwork->subject_id);

        return "New {$style->title} artwork by {$artist->name}! ✨\n\n" .
            "Placement: {$placement->title}\n" .
            "Subject: {$subject->title}\n" .
            "Country: {$artwork->country}\n\n" .
            "#{$style->title} #Artwork #Tattoo";
    }

    private function processHashtags(?string $hashtags): string
    {
        if (!$hashtags) {
            return '';
        }
        $out = [];
        foreach (preg_split('/[\s,]+/', $hashtags) as $tag) {
            $tag = preg_replace('/[^\p{L}\p{N}_]+/u', '', ltrim(trim($tag), '#'));
            if ($tag !== '' && $tag !== null) {
                $out[] = '#' . $tag;
            }
        }
        return implode(' ', $out);
    }

    private function processMentions(?string $mentions, string $platform = 'instagram'): array
    {
        if (!$mentions) {
            return ['text' => '', 'tags' => []];
        }
        $text = [];
        $tags = [];
        foreach (array_map('trim', explode(',', $mentions)) as $mention) {
            $mention = ltrim($mention, '@');
            if ($mention === '') {
                continue;
            }
            if ($platform === 'instagram') {
                $text[] = '@' . $mention;
            } else {
                if (is_numeric($mention)) {
                    $tags[] = ['id' => $mention, 'type' => 'page'];
                }
                $text[] = $mention;
            }
        }
        return ['text' => implode(' ', $text), 'tags' => $tags];
    }
}
