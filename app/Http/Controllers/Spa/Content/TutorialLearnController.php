<?php

namespace App\Http\Controllers\Spa\Content;

use App\Http\Controllers\Spa\SpaController;
use App\Models\Tutorial;
use App\Models\TutorialWatch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Artist & sales learning path (replaces artist.tutorials.index / show / complete).
 * Progress is per signed-in user (tutorial_watches.user_id), like the Blade pages.
 */
class TutorialLearnController extends SpaController
{
    use TutorialSupport;

    public function index(Request $request): JsonResponse
    {
        $userId = $this->user()->id;
        $ordered = $this->orderedIds();
        $positions = $ordered->flip();
        $states = $this->lockStates($ordered, $this->watchedIds($userId));
        $search = trim((string) $request->query('q', ''));

        $query = Tutorial::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$search}%")
                ->orWhere('category', 'like', "%{$search}%")
                ->orWhere('title_description', 'like', "%{$search}%")))
            ->when($request->query('category'), fn ($q, $c) => $q->where('category', $c))
            ->orderBy('sort');

        // paginate() adds the id tie-breaker via the 'id' sort key.
        $request->query->set('sort', 'id');

        return response()->json($this->paginate($query, $request, [], fn (Tutorial $t) => $this->tutorialBase($t, ($positions[$t->id] ?? 0) + 1) + [
            'state' => $states[$t->id] ?? 'locked',
        ], 'id') + [
            'progress' => $this->progress($userId),
            'categories' => $this->tutorialCategories(),
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $t = $this->findTutorial($id);
        $userId = $this->user()->id;
        $ordered = $this->orderedIds()->values();
        $states = $this->lockStates($ordered, $this->watchedIds($userId));
        $i = $ordered->search($t->id);
        $neighbour = function ($index) use ($ordered, $states) {
            $nid = $ordered[$index] ?? null;
            $n = $nid ? Tutorial::find($nid) : null;
            return $n ? ['id' => $n->id, 'title' => $n->title, 'locked' => ($states[$n->id] ?? 'locked') === 'locked'] : null;
        };
        $watch = TutorialWatch::where('tutorial_id', $t->id)->where('user_id', $userId)->where('is_completed', true)->first();

        return response()->json($this->tutorialBase($t, $i === false ? null : $i + 1) + $this->tutorialMedia($t) + [
            'state' => $states[$t->id] ?? 'locked',
            'completedAt' => $this->stamp($watch?->completed_at),
            'prev' => $i === false || $i === 0 ? null : $neighbour($i - 1),
            'next' => $i === false ? null : $neighbour($i + 1),
            'progress' => $this->progress($userId),
        ]);
    }

    /** "Mark as completed" (TutorialController::markAsWatched). */
    public function complete(string $id): JsonResponse
    {
        $t = $this->findTutorial($id);
        $userId = $this->user()->id;

        TutorialWatch::updateOrCreate(
            ['tutorial_id' => $t->id, 'user_id' => $userId],
            ['is_completed' => true, 'completed_at' => now()],
        );

        $ordered = $this->orderedIds()->values();
        $i = $ordered->search($t->id);
        $next = $i === false ? null : Tutorial::find($ordered[$i + 1] ?? 0);

        return $this->ok([
            'progress' => $this->progress($userId),
            'next' => $next ? ['id' => $next->id, 'title' => $next->title] : null,
        ]);
    }
}
