<?php

namespace App\Http\Controllers\Spa\Content;

use App\Http\Controllers\Spa\SpaController;
use App\Mail\ConventionApprovedMail;
use App\Mail\ConventionRejectedMail;
use App\Models\ConventionEventImage;
use App\Models\ConventionSubmission;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

/**
 * Admin › Conventions (replaces admin.conventions.* in App\Http\Controllers\Admin\ConventionController):
 * review public submissions, approve / reject (with the same emails), edit.
 */
class ConventionController extends SpaController
{
    private const STATUSES = ['Pending', 'Approved', 'Rejected'];

    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status');
        $search = trim((string) $request->query('q', ''));

        $query = ConventionSubmission::query()
            ->when(in_array($status, self::STATUSES, true), fn ($q) => $q->where('eStatus', $status))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('vEventName', 'like', "%{$search}%")
                ->orWhere('vEventId', 'like', "%{$search}%")
                ->orWhere('vContactPerson', 'like', "%{$search}%")
                ->orWhere('vContactEmail', 'like', "%{$search}%")
                ->orWhere('vEventLocationName', 'like', "%{$search}%")
                ->orWhere('vCity', 'like', "%{$search}%")
                ->orWhere('vState', 'like', "%{$search}%")));

        $counts = ConventionSubmission::selectRaw('eStatus, COUNT(*) as c')->groupBy('eStatus')->pluck('c', 'eStatus');

        return response()->json($this->paginate($query, $request, [
            'createdAt' => 'created_at',
            'eventName' => 'vEventName',
            'startDate' => 'dEventStartDate',
        ], fn (ConventionSubmission $c) => $this->row($c), '-createdAt') + [
            'counts' => [
                'Pending' => (int) ($counts['Pending'] ?? 0),
                'Approved' => (int) ($counts['Approved'] ?? 0),
                'Rejected' => (int) ($counts['Rejected'] ?? 0),
                'all' => (int) $counts->sum(),
            ],
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $c = ConventionSubmission::with('eventImages')->find($id) ?? $this->notFound('This convention');
        return response()->json($this->detail($c));
    }

    public function approve(int $id): JsonResponse
    {
        $c = $this->find($id);
        if ($c->eStatus === 'Approved') {
            $this->fail(409, 'ALREADY_APPROVED', 'This convention is already approved.');
        }
        try {
            $c->update(['eStatus' => 'Approved', 'vRejectReason' => null]);
            Mail::to($c->vContactEmail)->send(new ConventionApprovedMail($c));
        } catch (\Throwable $e) {
            Log::error('Convention approval error: ' . $e->getMessage());
            $this->fail(500, 'APPROVE_FAILED', 'Error approving convention: ' . $e->getMessage());
        }
        return $this->ok(['message' => 'Convention approved! Email sent to submitter.', 'convention' => $this->detail($c->fresh('eventImages'))]);
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        $request->validate(['reject_reason' => 'required|string|max:500'], ['reject_reason.required' => 'Please provide a reason for rejection.']);
        $c = $this->find($id);
        if ($c->eStatus === 'Rejected') {
            $this->fail(409, 'ALREADY_REJECTED', 'This convention is already rejected.');
        }
        try {
            $c->update(['eStatus' => 'Rejected', 'vRejectReason' => $request->reject_reason]);
            Mail::to($c->vContactEmail)->send(new ConventionRejectedMail($c, $request->reject_reason));
        } catch (\Throwable $e) {
            Log::error('Convention rejection error: ' . $e->getMessage());
            $this->fail(500, 'REJECT_FAILED', 'Error rejecting convention: ' . $e->getMessage());
        }
        return $this->ok(['message' => 'Convention rejected! Email sent to submitter.', 'convention' => $this->detail($c->fresh('eventImages'))]);
    }

    /** Multipart POST. Same rules, messages, banner handling and URL formatting as the Blade update. */
    public function update(Request $request, int $id): JsonResponse
    {
        $convention = $this->find($id);

        if ($request->filled('vPhoneNumber')) {
            $request->merge(['vPhoneNumber' => preg_replace('/\D/', '', $request->vPhoneNumber)]);
        }

        $messages = [
            'vContactPerson.required' => 'Please enter contact person',
            'vContactEmail.required' => 'Please enter contact email',
            'vContactEmail.email' => 'Please enter valid email address',
            'vEventName.required' => 'Please enter event name',
            'vStreetAddress.required' => 'Please enter street address',
            'vCity.required' => 'Please enter city',
            'vState.required' => 'Please enter state',
            'vZip.required' => 'Please enter zip code',
            'dEventStartDate.required' => 'Please enter start date',
            'dEventEndDate.required' => 'Please enter end date',
            'dEventEndDate.after_or_equal' => 'End date must be after start date',
            'tEventDescription.required' => 'Please enter description',
            'eStatus.required' => 'Please select status',
            'vRejectReason.required_if' => 'Please enter rejection reason',
            'vPhoneNumber.min' => 'Phone number must be at least 10 digits',
            'vPhoneNumber.max' => 'Phone number cannot exceed 20 digits',
            'vEventBanner.max' => 'Event banner size must not exceed 2MB',
            'vEventBanner.image' => 'Please upload a valid image file',
            'vEventBanner.mimes' => 'Please upload JPEG, PNG, or JPG image',
        ];

        $validated = $request->validate([
            'vContactPerson' => 'required|string|max:100',
            'vContactEmail' => 'required|email|max:100',
            'vPhoneNumber' => 'nullable|string|min:10|max:20',
            'vEventName' => 'required|string|max:200',
            'vEventId' => 'nullable|string|max:50',
            'vEventLocationName' => 'nullable|string|max:200',
            'vStreetAddress' => 'required|string|max:255',
            'vCity' => 'required|string|max:100',
            'vState' => 'required|string|max:100',
            'vZip' => 'required|string|max:20',
            'vEventBanner' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'remove_banner' => 'nullable|boolean',
            'dEventStartDate' => 'required|date',
            'dEventEndDate' => 'required|date|after_or_equal:dEventStartDate',
            'tEventDescription' => 'required|string|max:2000',
            'vFacebook' => 'nullable|string|max:255',
            'vInstagram' => 'nullable|string|max:255',
            'vWebsite' => 'nullable|string|max:255',
            'vTickets' => 'nullable|string|max:255',
            'vEmail' => 'nullable|email|max:100',
            'tBoothInformation' => 'nullable|string',
            'iNumberOfTattooArtists' => 'nullable|integer|min:0',
            'iNumberOfVendors' => 'nullable|integer|min:0',
            'eStatus' => 'required|in:Pending,Approved,Rejected',
            'vRejectReason' => 'required_if:eStatus,Rejected|nullable|string|max:500',
        ], $messages);

        if ($request->hasFile('vEventBanner')) {
            $bannerFile = $request->file('vEventBanner');
            $bannerName = time() . '_' . uniqid() . '.' . $bannerFile->getClientOriginalExtension();
            $bannerFile->storeAs('public/ConventionBanners', $bannerName);
            $validated['vEventBanner'] = 'ConventionBanners/' . $bannerName;
            $validated['vEventBannerName'] = $bannerName;
        } elseif ($request->boolean('remove_banner')) {
            if ($convention->vEventBanner && Storage::disk('public')->exists($convention->vEventBanner)) {
                Storage::disk('public')->delete($convention->vEventBanner);
            }
            $validated['vEventBanner'] = null;
            $validated['vEventBannerName'] = null;
        } else {
            $validated['vEventBanner'] = $convention->vEventBanner;
            $validated['vEventBannerName'] = $convention->vEventBannerName;
        }
        unset($validated['remove_banner']);

        if ($validated['eStatus'] !== 'Rejected') {
            $validated['vRejectReason'] = null;
        }

        foreach (['dEventStartDate', 'dEventEndDate'] as $k) {
            try {
                $validated[$k] = Carbon::createFromFormat('m/d/Y', $validated[$k])->format('Y-m-d');
            } catch (\Throwable) {
                $validated[$k] = Carbon::parse($validated[$k])->format('Y-m-d');
            }
        }

        if (!empty($validated['vPhoneNumber'])) {
            $validated['vPhoneNumber'] = preg_replace('/\D/', '', $validated['vPhoneNumber']);
        }

        $validated['vFacebook'] = $this->formatUrl($validated['vFacebook'] ?? null, 'https://www.facebook.com/');
        $validated['vInstagram'] = $this->formatUrl($validated['vInstagram'] ?? null, 'https://www.instagram.com/');
        $validated['vWebsite'] = $this->formatUrl($validated['vWebsite'] ?? null, 'https://');
        $validated['vTickets'] = $this->formatUrl($validated['vTickets'] ?? null, 'https://');

        $convention->update($validated);

        return $this->ok(['message' => 'Convention updated successfully!']);
    }

    private function find(int $id): ConventionSubmission
    {
        return ConventionSubmission::find($id) ?? $this->notFound('This convention');
    }

    /** Blade shows the banner only when the file exists in storage/app/public. */
    private function bannerUrl(ConventionSubmission $c): ?string
    {
        return $c->vEventBanner && Storage::disk('public')->exists($c->vEventBanner) ? $this->fileUrl('storage/' . $c->vEventBanner) : null;
    }

    private function row(ConventionSubmission $c): array
    {
        return [
            'id' => $c->iConventionSubmissionId,
            'eventName' => $c->vEventName,
            'eventId' => $c->vEventId,
            'contactPerson' => $c->vContactPerson,
            'contactEmail' => $c->vContactEmail,
            'phoneNumber' => $c->vPhoneNumber,
            'eventLocationName' => $c->vEventLocationName,
            'streetAddress' => $c->vStreetAddress,
            'city' => $c->vCity,
            'state' => $c->vState,
            'zip' => $c->vZip,
            'startDate' => $this->day($c->dEventStartDate),
            'endDate' => $this->day($c->dEventEndDate),
            'status' => $c->eStatus,
            'rejectReason' => $c->vRejectReason,
            'bannerUrl' => $this->bannerUrl($c),
            'createdAt' => $this->stamp($c->created_at),
        ];
    }

    private function detail(ConventionSubmission $c): array
    {
        return $this->row($c) + [
            'description' => $c->tEventDescription,
            'facebook' => $c->vFacebook,
            'instagram' => $c->vInstagram,
            'website' => $c->vWebsite,
            'tickets' => $c->vTickets,
            'email' => $c->vEmail,
            'boothInformation' => $c->tBoothInformation,
            'numberOfArtists' => $c->iNumberOfTattooArtists !== null ? (int) $c->iNumberOfTattooArtists : null,
            'numberOfVendors' => $c->iNumberOfVendors !== null ? (int) $c->iNumberOfVendors : null,
            'bannerName' => $c->vEventBannerName,
            'images' => $c->eventImages->sortBy('iSortOrder')->values()->map(fn (ConventionEventImage $i) => [
                'id' => $i->iConventionEventImageId,
                'name' => $i->vImageName,
                'url' => $i->vImagePath && Storage::disk('public')->exists($i->vImagePath) ? $this->fileUrl('storage/' . $i->vImagePath) : null,
            ])->filter(fn ($i) => $i['url'])->values(),
        ];
    }

    /** Copied from Admin\ConventionController::formatUrl. */
    private function formatUrl($url, $prefix)
    {
        if (empty($url)) {
            return null;
        }
        $prefixDomain = parse_url($prefix)['host'] ?? '';
        if (preg_match('/^(https?:\/\/|www\.)/i', $url)) {
            if (str_starts_with($url, 'http://')) {
                $url = str_replace('http://', 'https://', $url);
            }
            if (str_starts_with($url, 'www.')) {
                $url = 'https://' . $url;
            }
            return $url;
        }
        $url = ltrim($url, '/');
        if (str_contains($url, $prefixDomain)) {
            return 'https://' . $url;
        }
        return $prefix . $url;
    }
}
