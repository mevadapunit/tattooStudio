<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Settings;

use App\Domain\Auth\Services\AttemptLimiter;
use App\Domain\Auth\Services\MailSettingsService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Spa\Auth\MailSettingsRequest;
use App\Http\Requests\Spa\Auth\MailTestRequest;
use App\Http\Resources\Spa\Auth\MailSettingsResource;
use App\Models\Spa\Auth\MailSetting;
use Illuminate\Http\JsonResponse;

/** Admin › Settings › Email (SMTP) (tattoome-next /admin/mail-settings). */
final class MailSettingsController extends Controller
{
    public function __construct(private readonly MailSettingsService $service) {}

    public function show(): JsonResponse
    {
        return (new MailSettingsResource(MailSetting::current(), $this->service->fallback()))->response();
    }

    public function update(MailSettingsRequest $request): JsonResponse
    {
        $saved = $this->service->save($request->validated(), (int) $request->actor()?->id);

        return response()->json(['ok' => true, 'message' => $saved->enabled ? 'Email settings saved. New emails use them.' : 'Email settings saved. Emails use the server default.']);
    }

    public function test(MailTestRequest $request, AttemptLimiter $limiter): JsonResponse
    {
        $limiter->hit('mail-test:'.$request->actor()?->id, 10, 600, 'Too many test emails. Please wait a few minutes.');

        return response()->json($this->service->sendTest($request->validated()));
    }
}
