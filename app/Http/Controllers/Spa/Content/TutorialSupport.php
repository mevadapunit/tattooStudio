<?php

namespace App\Http\Controllers\Spa\Content;

use App\Models\Tutorial;
use App\Models\TutorialWatch;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Collection;

/**
 * Shared by the admin tutorial screens and the artist/sales learning path.
 * Order is `sort` ascending like the Blade repository (id breaks ties so the order is stable).
 */
trait TutorialSupport
{
    /** Numeric id, or the encrypted id the Blade URLs and copied links use. */
    protected function tutorialId(string|int $id): int
    {
        if (is_numeric($id)) {
            return (int) $id;
        }
        try {
            return (int) decrypt($id);
        } catch (DecryptException) {
            $this->notFound('This tutorial');
        }
    }

    protected function findTutorial(string|int $id): Tutorial
    {
        return Tutorial::find($this->tutorialId($id)) ?? $this->notFound('This tutorial');
    }

    /** Every tutorial id in learning-path order. */
    protected function orderedIds(): Collection
    {
        return Tutorial::orderBy('sort')->orderBy('id')->pluck('id');
    }

    /** Tutorial ids this user has completed. */
    protected function watchedIds(int $userId): Collection
    {
        return TutorialWatch::where('user_id', $userId)->where('is_completed', true)->pluck('tutorial_id')->map(fn ($v) => (int) $v);
    }

    /**
     * id => 'watched' | 'current' | 'locked', computed over ALL tutorials (not the filtered page),
     * exactly like TutorialController::artistIndex: the first unwatched one is current, later unwatched ones are locked.
     */
    protected function lockStates(Collection $ordered, Collection $watched): array
    {
        $states = [];
        $unlockNext = true;
        foreach ($ordered as $id) {
            $isWatched = $watched->contains((int) $id);
            $states[$id] = $isWatched ? 'watched' : ($unlockNext ? 'current' : 'locked');
            if (!$isWatched) {
                $unlockNext = false;
            }
        }
        return $states;
    }

    protected function progress(int $userId): array
    {
        $total = Tutorial::count();
        $watched = TutorialWatch::where('user_id', $userId)->where('is_completed', true)->whereHas('tutorial')->count();
        return ['watched' => $watched, 'total' => $total, 'percent' => $total > 0 ? (int) round($watched / $total * 100) : 0];
    }

    protected function tutorialKind(Tutorial $t): string
    {
        return $t->video ? 'video' : ($t->link ? 'embed' : 'none');
    }

    /** YouTube still for embed links; null otherwise (the UI shows a branded placeholder). */
    protected function tutorialThumb(Tutorial $t): ?string
    {
        if (!$t->video && $t->link && preg_match('#youtube\.com/embed/([\w-]{6,})#', $t->link, $m)) {
            return "https://img.youtube.com/vi/{$m[1]}/mqdefault.jpg";
        }
        return null;
    }

    protected function tutorialBase(Tutorial $t, ?int $position = null): array
    {
        return [
            'id' => $t->id,
            'title' => $t->title,
            'titleDescription' => $t->title_description,
            'category' => $t->category,
            'videoDuration' => $t->video_duration,
            'sort' => (int) $t->sort,
            'kind' => $this->tutorialKind($t),
            'thumbnailUrl' => $this->tutorialThumb($t),
            'position' => $position,
        ];
    }

    protected function tutorialMedia(Tutorial $t): array
    {
        return [
            'link' => $t->video ? null : $t->link,
            'videoUrl' => $t->video ? $this->fileUrl($t->video) : null,
        ];
    }

    protected function tutorialCategories(): array
    {
        return Tutorial::whereNotNull('category')->where('category', '!=', '')->distinct()->orderBy('category')->pluck('category')->values()->all();
    }
}
