<?php

namespace App\Http\Controllers\Spa\Content;

use App\Http\Controllers\Spa\SpaController;
use App\Models\Tutorial;
use getID3;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Admin › Tutorials (replaces admin.tutorials.* in App\Http\Controllers\Admin\Tutorial\TutorialController).
 * Same validation, upload folder (public/uploads/tutorials), getID3 duration and embed-link conversion.
 */
class TutorialAdminController extends SpaController
{
    use TutorialSupport;

    /** The whole list (it is short and reordered by drag & drop), optionally searched / filtered. */
    public function index(Request $request): JsonResponse
    {
        $positions = $this->orderedIds()->flip();
        $search = trim((string) $request->query('q', ''));

        $rows = Tutorial::withCount(['watches as completions' => fn ($q) => $q->where('is_completed', true)])
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$search}%")
                ->orWhere('category', 'like', "%{$search}%")
                ->orWhere('title_description', 'like', "%{$search}%")))
            ->when($request->query('category'), fn ($q, $c) => $q->where('category', $c))
            ->orderBy('sort')->orderBy('id')
            ->get();

        return response()->json([
            'data' => $rows->map(fn (Tutorial $t) => $this->row($t, ($positions[$t->id] ?? 0) + 1))->values(),
            'total' => Tutorial::count(),
            'categories' => $this->tutorialCategories(),
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $t = Tutorial::withCount(['watches as completions' => fn ($q) => $q->where('is_completed', true)])->find($this->tutorialId($id)) ?? $this->notFound('This tutorial');
        $position = $this->orderedIds()->search($t->id);
        return response()->json($this->row($t, $position === false ? null : $position + 1));
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'title_description' => 'nullable|string|max:1000',
            'category' => 'nullable|string|max:255',
            'video_type' => 'required|in:link,upload',
            'link' => 'required_if:video_type,link|nullable|url',
            'video' => 'required_if:video_type,upload|nullable|file|mimes:mp4,mov,avi,mkv,webm|max:51200',
            'sort' => 'nullable|integer',
            'video_duration' => 'nullable|string|max:20',
        ]);

        $data = $this->baseData($request);
        if ($request->video_type === 'link') {
            $data['link'] = $this->convertToEmbedLink($request->link);
            $data['video'] = null;
            $data['video_duration'] = $request->video_duration ?: '2:48';
        } else {
            $data['video'] = $this->storeVideo($request);
            $data['link'] = null;
            $data['video_duration'] = $this->getVideoDuration($data['video']);
        }

        $t = Tutorial::create($data);
        return $this->ok(['message' => 'Tutorial created successfully!', 'id' => $t->id]);
    }

    /** Multipart POST (Laravel can't read multipart PUT). */
    public function update(Request $request, string $id): JsonResponse
    {
        $tutorial = $this->findTutorial($id);

        $request->validate([
            'title' => 'required|string|max:255',
            'title_description' => 'nullable|string|max:1000',
            'category' => 'nullable|string|max:255',
            'video_type' => 'required|in:link,upload',
            'link' => 'required_if:video_type,link|nullable|url',
            'video' => 'nullable|file|mimes:mp4,mov,avi,mkv,webm|max:51200',
            'sort' => 'nullable|integer',
            'video_duration' => 'nullable|string|max:20',
        ]);

        $data = $this->baseData($request, $tutorial);
        if ($request->video_type === 'link') {
            $data['link'] = $this->convertToEmbedLink($request->link);
            $data['video'] = null;
            $data['video_duration'] = $request->video_duration ?: '2:48';
        } elseif ($request->hasFile('video')) {
            if ($tutorial->video && file_exists(public_path($tutorial->video))) {
                @unlink(public_path($tutorial->video));
            }
            $data['video'] = $this->storeVideo($request);
            $data['link'] = null;
            $data['video_duration'] = $this->getVideoDuration($data['video']);
        } else {
            if (!$tutorial->video) {
                throw ValidationException::withMessages(['video' => 'Choose a video to upload.']);
            }
            $data['video'] = $tutorial->video;
            $data['link'] = null;
            $data['video_duration'] = $request->video_duration ?: $tutorial->video_duration;
        }

        $tutorial->update($data);
        return $this->ok(['message' => 'Tutorial updated successfully!']);
    }

    public function destroy(string $id): JsonResponse
    {
        $this->findTutorial($id)->delete();
        return $this->ok(['message' => 'Tutorial deleted successfully!']);
    }

    /**
     * New order for the full list: ids in order → sort 0..n-1 (the Blade drag & drop wrote
     * page offset + index for one page of 10; the SPA reorders the whole list at once).
     */
    public function reorder(Request $request): JsonResponse
    {
        $request->validate(['ids' => 'required|array|max:1000', 'ids.*' => 'integer']);
        $ids = collect($request->input('ids'))->map(fn ($v) => (int) $v)->unique()->values();
        $known = Tutorial::whereIn('id', $ids)->pluck('id')->map(fn ($v) => (int) $v);
        foreach ($ids->filter(fn ($id) => $known->contains($id))->values() as $index => $id) {
            Tutorial::where('id', $id)->update(['sort' => $index]);
        }
        return $this->ok(['message' => 'Tutorial order saved.']);
    }

    private function baseData(Request $request, ?Tutorial $existing = null): array
    {
        return [
            'title' => $request->title,
            'title_description' => $request->title_description,
            // The form always sends the current sort; Blade defaulted a missing one to 0.
            'sort' => $request->filled('sort') ? (int) $request->sort : ($existing?->sort ?? 0),
            'category' => $request->filled('category') ? $request->category : null,
        ];
    }

    private function storeVideo(Request $request): string
    {
        $file = $request->file('video');
        $fileName = time() . '.' . $file->getClientOriginalExtension();
        $file->move(public_path('uploads/tutorials'), $fileName);
        return 'uploads/tutorials/' . $fileName;
    }

    private function row(Tutorial $t, ?int $position): array
    {
        return $this->tutorialBase($t, $position) + $this->tutorialMedia($t) + [
            'completions' => (int) ($t->completions ?? 0),
            'createdAt' => $this->stamp($t->created_at),
            'updatedAt' => $this->stamp($t->updated_at),
        ];
    }

    /** Copied from TutorialController::convertToEmbedLink. */
    private function convertToEmbedLink($url)
    {
        if (empty($url)) {
            return $url;
        }

        if (str_contains($url, 'youtube.com') || str_contains($url, 'youtu.be')) {
            $videoId = null;
            if (str_contains($url, 'youtu.be')) {
                $parts = explode('/', $url);
                $videoId = explode('?', end($parts))[0];
            } elseif (str_contains($url, 'watch?v=')) {
                parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
                $videoId = $query['v'] ?? null;
            } elseif (str_contains($url, 'embed/')) {
                $videoId = explode('?', explode('embed/', $url)[1])[0];
            } elseif (str_contains($url, 'shorts/')) {
                $videoId = explode('?', explode('shorts/', $url)[1])[0];
            } elseif (str_contains($url, '/v/')) {
                $videoId = explode('?', explode('/v/', $url)[1])[0];
            }
            if ($videoId) {
                return 'https://www.youtube.com/embed/' . $videoId;
            }
        }

        if (str_contains($url, 'vimeo.com')) {
            $parts = explode('/', $url);
            $videoId = explode('?', end($parts))[0];
            if (is_numeric($videoId)) {
                return 'https://player.vimeo.com/video/' . $videoId;
            }
        }

        return $url;
    }

    /** Copied from TutorialController::getVideoDuration (getID3, "m:ss", 2:48 fallback). */
    private function getVideoDuration($videoPath)
    {
        $fullPath = public_path($videoPath);
        if (!file_exists($fullPath)) {
            return '2:48';
        }
        try {
            $info = (new getID3)->analyze($fullPath);
            $duration = $info['playtime_seconds'] ?? 0;
            return sprintf('%d:%02d', floor($duration / 60), floor($duration % 60));
        } catch (\Throwable) {
            return '2:48';
        }
    }
}
