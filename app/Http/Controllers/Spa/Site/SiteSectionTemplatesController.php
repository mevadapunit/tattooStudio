<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Site;

use App\Domain\Site\Services\SectionTemplateStore;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Site\ManageSiteRequest;
use App\Http\Requests\Spa\Site\StoreSectionTemplateRequest;
use App\Http\Requests\Spa\Site\ViewSiteRequest;
use Illuminate\Http\JsonResponse;

/** "My sections" in the page editor's Add section library (shared by every admin). */
final class SiteSectionTemplatesController extends SpaController
{
    public function __construct(private readonly SectionTemplateStore $templates) {}

    public function index(ViewSiteRequest $request): JsonResponse
    {
        return response()->json($this->templates->all());
    }

    public function store(StoreSectionTemplateRequest $request): JsonResponse
    {
        $name = (string) $request->validated('name');
        $template = $this->templates->add($name, (array) $request->input('block'), $this->user()?->id);

        return $this->ok(['template' => $template, 'message' => "“{$name}” saved to My sections."]);
    }

    public function destroy(ManageSiteRequest $request, string $id): JsonResponse
    {
        $name = preg_match('/^[\w-]{6,40}$/', $id) === 1 ? $this->templates->remove($id) : $this->notFound('Saved section');

        return $this->ok(['message' => "“{$name}” deleted from My sections."]);
    }
}
