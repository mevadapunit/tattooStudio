<?php

namespace App\Http\Controllers\Spa\Quotes;

use App\Domain\Bookings\DTOs\ConsentClaims;
use App\Domain\Bookings\Services\ConsentLinks;
use App\Models\Appointment;
use App\Models\Quote;
use App\Models\Tattoform;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PDF;

/**
 * Public consent / medical history form opened from the emailed link (/consent/<token>). No
 * sign-in: the token is signed and expires (ConsentLinks) and the form opens only while the quote
 * has no submitted PDF. The old guessable /consent/{user}/{artist}/{quote} links answer "expired".
 * Replaces DashboardController formlinkurl, userformsubmit and success.
 */
class ConsentFormController extends QuotesBase
{
    /** Radio questions (tatto_form column => label). "Yes" needs an explanation, except good health. */
    public const QUESTIONS = [
        'general_good_health' => 'Are you in general good health at this time?',
        'you_under_any_medical_treatment' => 'Are you under any medical treatment now?',
        'you_currently_taking_any_drugs' => 'Are you currently taking any drugs or medications?',
        'you_have_a_history_of_medication' => 'Do you have a history of medication use?',
        'you_have_a_history_of_fainting' => 'Do you have a history of fainting?',
        'are_you_allergic_to_latex' => 'Are you allergic to latex?',
        'have_any_wounds_healed_slowly' => 'Have any wounds healed slowly or presented other complications?',
        'are_you_allergic_to_any_know_materials' => 'Are you allergic to any know materials or medications (or antibiotics) resulting in hives, asthma, eczema, etc.?',
        'any_risk_factors_from_work_or_lifestyle' => 'Any risk factors from work or lifestyle, that lead to exposure for bloodborne pathogens?',
        'are_you_pregnant_or_nursing' => 'Are you pregnant or nursing?',
    ];

    public const CONDITIONS = [
        'cardiac_valve_disease' => 'Cardiac Valve Disease',
        'high_blood_pressure' => 'High Blood Pressure',
        'respiratory_disease' => 'Respiratory Disease',
        'diabetes' => 'Diabetes',
        'tumors_or_growths' => 'Tumors or Growths',
        'hemophilia' => 'Hemophilia',
        'liver_disease' => 'Liver Disease',
        'bleeding_disorder' => 'Bleeding Disorder',
        'kidney_disease' => 'Kidney Disease',
        'epilepsy' => 'Epilepsy',
        'jaundice' => 'Jaundice',
        'exposure_to_aids' => 'Exposure to AIDS',
        'hepatitis' => 'Hepatitis',
        'venereal_disease' => 'Venereal Disease',
        'herpes_infection_at_proposed_procedure_site' => 'Herpes Infection at Proposed Procedure Site',
    ];

    /** The release text of the Blade form, with the artist's name filled in. */
    public static function legal(string $n): array
    {
        return [
            "I am signing this agreement to induce {$n} and the Subcontracted Tattoo Artist (STA) to modify my tattoo and/or tattoo my person. In consideration of doing so, I hereby release {$n} and its employees and agents from all manner of liabilities, claims, actions and demands in law or in equity which I or my heirs have or might have now or hereafter by reason of complying with my request to be tattooed.",
            'I am promising to disclose on this medical form and to my STA if I have any of the following conditions, including but not limited to, a history or Herpes Infection at the proposed procedure site, Diabetes, Allergic reactions to latex or antibiotics, Hemophilia or other bleeding disorders, or Cardiac Vascular Disease, Epilepsy, Keloiding (excessive scarring), AIDS or HIV, AIDS Related Complex (ARC), under the influence of drugs or alcohol, and Swelling, Lumps, or signs of irritation of the area to be tattooed or any related health risks. I will disclose if I am currently using medication, including being prescribed antibiotics prior to dental or surgical procedures. Additionally, I will share if other risk factors for bloodborne pathogen exposure exist in my daily life. To my knowledge I do not have any physical, mental, or medical impairments or disability which might affect my well being as a direct or indirect result from my decision to have tattoo work done at this time. Some of these conditions include pregnancy and but not limited to a history of severe asthma attacks',
            "The procedure of getting a tattoo means the insertion of pigment in human skin tissue by piercing it with a needle. It is permanent. I am aware that tattooing is a hazardous activity, and am voluntarily participating with knowledge of the risks involved, which include infection or other injury. I understand it can be expensive and painful to remove a tattoo and that the process is not always successful and may result in scarring. Additional information regarding this procedure are furnished in {$n}'s Post Procedure Instructions. With full knowledge of the dangers and risks involved I hereby agree and accept all risks of any kind or nature. Being of sound mind and body, I hereby release any and all persons representing {$n} from all responsibility and liability for any consequences",
            "that may stem from my decision to have tattoo work done. I hereby agree to hold harmless all owners, agents, employees, and representatives of {$n}. I further agree not to file any suit, claim, or action for any damages, demands, rights, or causes of action for any nature, including but not limited to injury, maiming, property damage or death to myself or any other person arising from my decision to have tattoo work done by {$n}, its owners, agents, employees or representatives harmless of all damages, actions, causes of action, claim judgements, cost of litigation, attorney fees, and any and all costs and expenses which may arise from my decision to have tattoo work done by {$n}",
            "I agree to leave the premises of {$n} promptly upon request by any owner, agent, employee, or representative of {$n} for any reason whatsoever. I agree these waivers and releases pertain to and are directed to protect {$n}.",
        ];
    }

    /** formlinkurl: the form context, or { state: 'error', title, message } like the Blade error page. */
    public function show(string $token): JsonResponse
    {
        [$artist, $quote, $error] = $this->resolve($token);
        if ($error) {
            return response()->json(['state' => 'error'] + $error)->header('Cache-Control', 'private, no-store');
        }
        $customer = User::find($quote->user_id);
        $appointment = Appointment::where('quote_id', $quote->id)->latest('id')->first(['appointment_identifier', 'start_datetime']);
        $n = $artist->name ?? '!name not found';

        return response()->json([
            'state' => 'ok',
            'artist' => ['name' => $artist->name, 'address' => $this->artistAddress($artist)],
            'designName' => $quote->design_name,
            'appointment' => $appointment ? ['identifier' => $appointment->appointment_identifier, 'startAt' => $this->stamp($appointment->start_datetime)] : null,
            'prefill' => [
                'name' => $customer && $customer->name !== $customer->email ? (string) $customer->name : '',
                'phone' => (string) ($customer->phone ?? ''),
            ],
            'today' => now(self::TZ)->format('Y-m-d'),
            'legal' => self::legal($n),
            'fdaNotice' => 'Tattoo inks and pigments are subject to FDA oversight, but no tattoo pigments are currently approved for injection into the skin.',
            'pigmentAck' => 'I acknowledge that allergic reactions or unforeseen responses to pigments may occur.',
            'sterilization' => 'I acknowledge that the tattoo procedure will be performed using single-use, disposable needles and equipment where applicable, and that all re-usable equipment is cleaned, disinfected, and sterilized in accordance with applicable state and local health regulations.  I understand that despite the use of sterile techniques, infection or allergic reactions may occur.',
            'disclosurePrompt' => 'If you answered "YES" to ANY question above or checked ANY medical condition, please explain in detail (include condition, medications, dosage, and dates):',
            'disclosureWarning' => 'Failure to disclose medical information may increase health risks and releases the artist and studio from responsibility for resulting complications.',
            'signatureDeclaration' => 'Your signature declares your understanding and agreement of this Informed Consent, truthfulness in response of your medical history, and acknowledgment of being 18 years of age or older. Additionally, I acknowledge that post-procedure (aftercare) instructions will be provided to me electronically or in writing following the tattoo procedure and that I will have the opportunity to ask questions regarding aftercare.',
            'ipNotice' => "This intellectual property belongs to the owner of {$n} and may not be copied",
            'questions' => collect(self::QUESTIONS)->map(fn ($label, $key) => ['key' => $key, 'label' => $label, 'default' => $key === 'general_good_health'])->values(),
            'conditions' => collect(self::CONDITIONS)->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values(),
            // Places autocomplete key from config (services.google.maps_key = GOOGLE_MAPS_API_KEY).
            'mapsKey' => config('services.google.maps_key'),
        ]);
    }

    /**
     * userformsubmit: saves tatto_form, renders the PDF (admin.email.tatto-submited-form), marks the
     * quote submitted (link_send_status 2 + pdf_path) and emails the customer the PDF link.
     */
    public function submit(Request $request, string $token): JsonResponse
    {
        [$artist, $quote, $error] = $this->resolve($token);
        if ($error) {
            $this->fail(($error['submitted'] ?? false) ? 409 : 400, 'CLOSED', $error['title']);
        }
        $userId = (int) $quote->user_id;
        $artistId = (int) $quote->artist_id;

        $rules = [
            'consent' => ['accepted'],
            'name' => ['required', 'string', 'max:191'],
            'birthdate' => ['required', 'date_format:Y-m-d', 'before_or_equal:' . now(self::TZ)->subYears(18)->format('Y-m-d')],
            'phone' => ['required', 'string', 'max:40'],
            'address' => ['required', 'string', 'max:255'],
            'address2' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'zipcode' => ['nullable', 'string', 'max:20'],
            'note' => ['nullable', 'string', 'max:5000'],
            'signature' => ['nullable', 'image', 'max:10240'],
            'digitalSignature' => ['nullable', 'string', 'max:3000000'],
            'drivingLicenceFront' => ['required', 'image', 'max:15360'],
            'drivingLicenceBack' => ['required', 'image', 'max:15360'],
        ];
        foreach (array_keys(self::QUESTIONS) as $k) {
            $rules[$k] = ['required', 'in:0,1'];
        }
        foreach (array_keys(self::CONDITIONS) as $k) {
            $rules[$k] = ['nullable', 'in:0,1'];
        }
        $data = $request->validate($rules, [
            'consent.accepted' => 'You must acknowledge this consent to continue.',
            'birthdate.before_or_equal' => 'You must be at least 18 years old.',
            'birthdate.required' => 'Enter your birth date.',
            'drivingLicenceFront.required' => "Add a photo of the front of your driver's licence.",
            'drivingLicenceBack.required' => "Add a photo of the back of your driver's licence.",
        ]);

        $flagged = ($data['general_good_health'] ?? '1') === '0'
            || collect(self::QUESTIONS)->keys()->reject(fn ($k) => $k === 'general_good_health')->contains(fn ($k) => ($data[$k] ?? '0') === '1')
            || collect(self::CONDITIONS)->keys()->contains(fn ($k) => ($data[$k] ?? '0') === '1');
        if ($flagged && trim((string) ($data['note'] ?? '')) === '') {
            throw ValidationException::withMessages(['note' => ['Explanation is required when any medical condition is selected.']]);
        }

        $digital = null;
        if (!$request->hasFile('signature') && !empty($data['digitalSignature'])) {
            $raw = preg_replace('#^data:image/png;base64,#', '', $data['digitalSignature']);
            $digital = base64_decode(str_replace(' ', '+', $raw), true);
            if ($digital === false || !str_starts_with($digital, "\x89PNG")) {
                $digital = null;
            }
        }
        if (!$request->hasFile('signature') && !$digital) {
            throw ValidationException::withMessages(['signature' => ['Please sign the form before submitting.']]);
        }

        // Files (stored on the public disk under tattoform/, like the Blade form; random names).
        if ($request->hasFile('signature')) {
            $signaturePath = $request->file('signature')->store('tattoform', 'public');
        } else {
            $signaturePath = 'tattoform/digital_signature_' . time() . '_' . Str::random(6) . '.png';
            Storage::disk('public')->put($signaturePath, $digital);
        }
        $front = $request->file('drivingLicenceFront')->store('tattoform', 'public');
        $back = $request->file('drivingLicenceBack')->store('tattoform', 'public');

        $tatto = new Tattoform();
        $tatto->quote_id = $quote->id;
        $tatto->user_id = $userId;
        $tatto->artist_id = $artistId;
        foreach (array_keys(self::QUESTIONS) as $k) {
            $tatto->{$k} = $data[$k];
        }
        foreach (array_keys(self::CONDITIONS) as $k) {
            $tatto->{$k} = ($data[$k] ?? null) === '1' ? '1' : null;
        }
        $tatto->note = $data['note'] ?? null;
        $tatto->name = $data['name'];
        $tatto->todaysdate = now(self::TZ)->format('Y-m-d');
        $tatto->birthdate = Carbon::createFromFormat('Y-m-d', $data['birthdate'])->format('Y-m-d');
        $tatto->phone = $data['phone'];
        $tatto->address = $data['address'];
        $tatto->address2 = $data['address2'] ?? null;
        $tatto->country = $data['country'] ?? null;
        $tatto->state = $data['state'] ?? null;
        $tatto->city = $data['city'] ?? null;
        $tatto->zipcode = $data['zipcode'] ?? null;
        $tatto->stateid = null;
        $tatto->signature = $signaturePath;
        $tatto->driving_licence_front = $front;
        $tatto->driving_licence_back = $back;
        $tatto->save();

        $pdf = PDF::loadView('admin.email.tatto-submited-form', [
            'artistdata' => $artist,
            'tattodata' => Tattoform::where('id', $tatto->id)->first(),
        ]);
        $pdfName = time() . '.pdf';
        Storage::put('public/tattopdf/' . $pdfName, $pdf->download()->getOriginalContent());
        $path = asset('storage/tattopdf/' . $pdfName);

        Quote::where('id', $quote->id)->update(['link_send_status' => '2', 'pdf_path' => $path]);

        $toEmail = User::whereKey($userId)->value('email');
        if ($toEmail) {
            try {
                Mail::send('admin.email.view-tatto', ['fullpath' => $path], function ($message) use ($toEmail) {
                    $message->to($toEmail);
                    $message->subject('User Tattoo Submitted Data.');
                });
            } catch (\Throwable $e) {
                \Log::error('Consent PDF email failed: ' . $e->getMessage());
            }
        }

        return $this->ok(['message' => 'Record added successfully!']);
    }

    /** Old /consent/{user}/{artist}/{quote} links (and /form-link-url): no longer valid. */
    public function legacy(): JsonResponse
    {
        return response()->json(['state' => 'error', 'code' => 'expired'] + self::MESSAGES['expired']);
    }

    private const MESSAGES = [
        'invalid' => ['title' => "This link isn't valid.", 'message' => 'Please use the latest link from your email, or ask your artist to send a new one.'],
        'expired' => ['title' => 'This link has expired.', 'message' => 'For your privacy consent links expire. Ask your artist to send you a new one.'],
        'submitted' => ['title' => 'We have already received your form.', 'message' => "Thanks! Your artist has your informed consent and medical history. We'll be in touch shortly.", 'submitted' => true],
        'artist_missing' => ['title' => 'Artist not found.', 'message' => 'Please contact support.'],
    ];

    /** [artist, quote, error] for a signed token (messages from tattoome-next). */
    private function resolve(string $token): array
    {
        $claims = app(ConsentLinks::class)->read($token);
        if (! $claims instanceof ConsentClaims) {
            return [null, null, ['code' => $claims] + self::MESSAGES[$claims]];
        }
        $quote = Quote::find($claims->quoteId);
        if (! $quote || ! $quote->user_id || ! User::whereKey($quote->user_id)->exists()) {
            return [null, null, ['code' => 'invalid'] + self::MESSAGES['invalid']];
        }
        $artist = User::find($quote->artist_id);
        if (! $artist) {
            return [null, $quote, ['code' => 'artist_missing'] + self::MESSAGES['artist_missing']];
        }
        if ((string) $quote->link_send_status === '2' || ! is_null($quote->pdf_path) || Tattoform::where('quote_id', $quote->id)->exists()) {
            return [$artist, $quote, ['code' => 'submitted'] + self::MESSAGES['submitted']];
        }

        return [$artist, $quote, null];
    }
}
