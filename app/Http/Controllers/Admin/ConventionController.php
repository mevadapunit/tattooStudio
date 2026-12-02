<?php
// app/Http/Controllers/Admin/ConventionController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ConventionSubmission;
use App\Mail\ConventionApprovedMail;
use App\Mail\ConventionRejectedMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class ConventionController extends Controller
{
    public function index()
    {
        $pending = ConventionSubmission::where('eStatus', 'Pending')
            ->orderBy('created_at', 'desc')
            ->get();

        $approved = ConventionSubmission::where('eStatus', 'Approved')
            ->orderBy('created_at', 'desc')
            ->get();

        $rejected = ConventionSubmission::where('eStatus', 'Rejected')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('admin.conventions.index', compact('pending', 'approved', 'rejected'));
    }

    public function show($id)
    {
        $convention = ConventionSubmission::with('eventImages')->findOrFail($id);
        return view('admin.conventions.show', compact('convention'));
    }

    public function approve($id)
    {
        try {
            $convention = ConventionSubmission::findOrFail($id);
            $convention->update([
                'eStatus' => 'Approved',
                'vRejectReason' => null,
            ]);

            Mail::to($convention->vContactEmail)->send(
                new ConventionApprovedMail($convention)
            );

            return response()->json([
                'success' => true,
                'message' => 'Convention approved! Email sent to submitter.'
            ]);

        } catch (\Exception $e) {
            Log::error('Convention approval error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error approving convention: ' . $e->getMessage()
            ], 500);
        }
    }

    public function reject(Request $request, $id)
    {
        try {
            $request->validate([
                'reject_reason' => 'required|string|max:500',
            ]);

            $convention = ConventionSubmission::findOrFail($id);
            $convention->update([
                'eStatus' => 'Rejected',
                'vRejectReason' => $request->reject_reason,
            ]);

            Mail::to($convention->vContactEmail)->send(
                new ConventionRejectedMail($convention, $request->reject_reason)
            );

            return response()->json([
                'success' => true,
                'message' => 'Convention rejected! Email sent to submitter.'
            ]);

        } catch (\Exception $e) {
            Log::error('Convention rejection error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error rejecting convention: ' . $e->getMessage()
            ], 500);
        }
    }

        /**
     * Show edit form
     */
    public function edit($id)
    {
        $convention = ConventionSubmission::findOrFail($id);
        return view('admin.conventions.edit', compact('convention'));
    }

    /**
     * Update convention
     */
    public function update(Request $request, $id)
    {
        $convention = ConventionSubmission::findOrFail($id);

        if ($request->filled('vPhoneNumber')) {
            $request->merge([
                'vPhoneNumber' => preg_replace('/\D/', '', $request->vPhoneNumber)
            ]);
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

        try {
            $validated['dEventStartDate'] = Carbon::createFromFormat('m/d/Y', $validated['dEventStartDate'])->format('Y-m-d');
        } catch (\Exception $e) {
            $validated['dEventStartDate'] = Carbon::parse($validated['dEventStartDate'])->format('Y-m-d');
        }

        try {
            $validated['dEventEndDate'] = Carbon::createFromFormat('m/d/Y', $validated['dEventEndDate'])->format('Y-m-d');
        } catch (\Exception $e) {
            $validated['dEventEndDate'] = Carbon::parse($validated['dEventEndDate'])->format('Y-m-d');
        }

        if (!empty($validated['vPhoneNumber'])) {
            $validated['vPhoneNumber'] = preg_replace('/\D/', '', $validated['vPhoneNumber']);
        }

        $validated['vFacebook'] = $this->formatUrl($validated['vFacebook'] ?? null, 'https://www.facebook.com/');
        $validated['vInstagram'] = $this->formatUrl($validated['vInstagram'] ?? null, 'https://www.instagram.com/');
        $validated['vWebsite'] = $this->formatUrl($validated['vWebsite'] ?? null, 'https://');
        $validated['vTickets'] = $this->formatUrl($validated['vTickets'] ?? null, 'https://');

        $convention->update($validated);

        return redirect()->route('admin.conventions.index')
            ->with('success', 'Convention updated successfully!');
    }

    protected function formatUrl($url, $prefix)
    {
        if (empty($url)) {
            return null;
        }

        $prefixParsed = parse_url($prefix);
        $prefixDomain = $prefixParsed['host'] ?? '';

        if (preg_match('/^(https?:\/\/|www\.)/i', $url)) {
            if (strpos($url, 'http://') === 0) {
                $url = str_replace('http://', 'https://', $url);
            }
            if (strpos($url, 'www.') === 0) {
                $url = 'https://' . $url;
            }

            $parsedUrl = parse_url($url);
            $urlDomain = $parsedUrl['host'] ?? '';

            if (str_contains($urlDomain, $prefixDomain)) {
                return $url;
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