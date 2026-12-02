<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\PublicSite;

use App\Domain\Auth\Services\MathCaptcha;
use App\Domain\PublicSite\Actions\SubmitAdvertiseRequest;
use App\Domain\PublicSite\Actions\SubmitContactMessage;
use App\Domain\PublicSite\Actions\SubmitConvention;
use App\Domain\PublicSite\Services\TattooAnalyzer;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Auth\CaptchaCheckRequest;
use App\Http\Requests\Spa\PublicSite\AdvertiseRequestRequest;
use App\Http\Requests\Spa\PublicSite\AnalyzeTattooRequest;
use App\Http\Requests\Spa\PublicSite\ContactMessageRequest;
use App\Http\Requests\Spa\PublicSite\ConventionSubmissionRequest;
use App\Http\Requests\Spa\PublicSite\PublicFormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

/**
 * Public website forms (no sign-in, throttled per IP and per email): contact us, advertise here, convention
 * submission (tattoome-next modules/public/site-forms.ts), the math CAPTCHA they share, and the AI tattoo analyzer.
 * A filled honeypot gets a fake success; the CAPTCHA is checked before anything is stored or mailed.
 */
final class FormsController extends SpaController
{
    public function __construct(private readonly MathCaptcha $captcha) {}

    /** GET /public/captcha: `{ id, question }` (the answer stays on the server, single use). */
    public function captcha(): JsonResponse
    {
        return response()->json($this->captcha->create())->header('Cache-Control', 'no-store');
    }

    /** POST /public/captcha/check: early check when the visitor leaves the box; the submit verifies again. */
    public function checkCaptcha(CaptchaCheckRequest $request): JsonResponse
    {
        $this->captcha->precheck($request->input('captchaId'), $request->input('captchaAnswer'));

        return $this->ok();
    }

    /** Map key for the convention form's address autocomplete (from config, never hard-coded). */
    public function conventionConfig(): JsonResponse
    {
        return response()->json(['mapsKey' => config('services.google.maps_key')]);
    }

    public function contact(ContactMessageRequest $request, SubmitContactMessage $submit): JsonResponse
    {
        if ($this->passes($request)) {
            $submit->handle($request->toInput());
        }

        return $this->ok();
    }

    public function advertise(AdvertiseRequestRequest $request, SubmitAdvertiseRequest $submit): JsonResponse
    {
        if ($this->passes($request)) {
            $submit->handle($request->toInput());
        }

        return $this->ok();
    }

    public function convention(ConventionSubmissionRequest $request, SubmitConvention $submit): JsonResponse
    {
        if ($this->passes($request)) {
            $submit->handle($request->toInput());
        }

        return $this->ok();
    }

    /** GET /public/ai-artwork/config: whether the analyzer is on, and its limits. */
    public function analyzerConfig(TattooAnalyzer $analyzer): JsonResponse
    {
        return response()->json(['enabled' => $analyzer->enabled(), 'maxMb' => TattooAnalyzer::MAX_MB, 'perIpDay' => TattooAnalyzer::PER_IP_DAY]);
    }

    /** POST /public/ai-artwork/analyze: subject, placement, body spot, style, colours, size and confidence. */
    public function analyze(AnalyzeTattooRequest $request, TattooAnalyzer $analyzer): JsonResponse
    {
        return response()->json($analyzer->analyze($request->file('image'), (string) $request->ip()));
    }

    /** False for a bot (honeypot filled: pretend success); throws 422 on a wrong CAPTCHA answer. */
    private function passes(PublicFormRequest $request): bool
    {
        if ($request->isSpam()) {
            Log::warning('public form: honeypot filled, submission dropped', ['path' => $request->path()]);

            return false;
        }
        $this->captcha->verify($request->input('captchaId'), $request->input('captchaAnswer'));

        return true;
    }
}
