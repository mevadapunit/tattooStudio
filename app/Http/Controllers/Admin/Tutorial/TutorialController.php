<?php

namespace App\Http\Controllers\Admin\Tutorial;

use App\Http\Controllers\Controller;
use App\core\tutorial\TutorialInterface;
use App\Models\TutorialWatch;
use App\Models\Tutorial;
use Illuminate\Http\Request;
use getID3;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;

class TutorialController extends Controller
{
    private $tutorialRepository;

    public function __construct(TutorialInterface $tutorialRepository)
    {
        $this->tutorialRepository = $tutorialRepository;
    }

    // ========================================== //
    // ADMIN METHODS                           //
    // ========================================== //

    public function index(Request $request)
    {
        $tutorials = $this->tutorialRepository->getAllTutorials($request);
        return view('admin.tutorial.index', compact('tutorials'));
    }

    public function show($id)
    {
        $tutorial = $this->tutorialRepository->getTutorialById(decrypt($id));
        return view('admin.tutorial.show', compact('tutorial'));
    }

    public function create()
    {
        return view('admin.tutorial.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'title'      => 'required|string|max:255',
            'title_description' => 'nullable|string|max:1000',
            'video_type' => 'required|in:link,upload',
            'link'       => 'required_if:video_type,link|nullable|url',
            'video'      => 'required_if:video_type,upload|nullable|file|mimes:mp4,mov,avi,mkv,webm|max:51200',
            'sort'       => 'nullable|integer',
            'video_duration' => 'nullable|string|max:20',
        ]);

        $data = [
            'title' => $request->title,
            'title_description' => $request->title_description,
            'sort'  => $request->sort ?? 0,
        ];
        $data['category'] = !empty($request->category) ? $request->category : null;
        if ($request->video_type == 'link') {
            $data['link'] = $this->convertToEmbedLink($request->link);
            $data['video'] = null;
            $data['video_duration'] = $request->video_duration ?? '2:48';

        } else {
            $file = $request->file('video');
            $fileName = time() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/tutorials'), $fileName);
            $videoPath = 'uploads/tutorials/' . $fileName;

            $data['video'] = $videoPath;
            $data['link'] = null;

            $data['video_duration'] = $this->getVideoDuration($videoPath);
        }

        $this->tutorialRepository->createTutorial($data);

        return redirect()->route('admin.tutorials.index')
            ->with('success', 'Tutorial created successfully!');
    }

    public function edit($id)
    {
        $tutorial = $this->tutorialRepository->getTutorialById(decrypt($id));
        return view('admin.tutorial.edit', compact('tutorial'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'title'      => 'required|string|max:255',
            'title_description' => 'nullable|string|max:1000',
            'video_type' => 'required|in:link,upload',
            'link'       => 'required_if:video_type,link|nullable|url',
            'video'      => 'nullable|file|mimes:mp4,mov,avi,mkv,webm|max:51200',
            'sort'       => 'nullable|integer',
            'video_duration' => 'nullable|string|max:20',
        ]);

        $tutorial = $this->tutorialRepository->getTutorialById(decrypt($id));

        $data = [
            'title' => $request->title,
            'title_description' => $request->title_description,
            'sort'  => $request->sort ?? 0,
        ];
        $data['category'] = !empty($request->category) ? $request->category : null;
        if ($request->video_type == 'link') {
            // Link - Manual duration
            $data['link'] = $this->convertToEmbedLink($request->link);
            $data['video'] = null;
            $data['video_duration'] = $request->video_duration ?? '2:48';

        } else {
            // Upload - Check if new file uploaded
            if ($request->hasFile('video')) {
                // Delete old video
                if ($tutorial->video && file_exists(public_path($tutorial->video))) {
                    unlink(public_path($tutorial->video));
                }

                $file = $request->file('video');
                $fileName = time() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/tutorials'), $fileName);
                $videoPath = 'uploads/tutorials/' . $fileName;

                $data['video'] = $videoPath;
                $data['link'] = null;

                // New video - Auto calculate duration
                $data['video_duration'] = $this->getVideoDuration($videoPath);
            } else {
                // No new video - Keep existing
                $data['video'] = $tutorial->video;
                $data['link'] = null;

                // Keep existing duration or use manual input
                $data['video_duration'] = $request->video_duration ?? $tutorial->video_duration;
            }
        }

        $this->tutorialRepository->updateTutorial(decrypt($id), $data);

        return redirect()->route('admin.tutorials.index')
            ->with('success', 'Tutorial updated successfully!');
    }

    public function destroy($id)
    {
        $this->tutorialRepository->deleteTutorial(decrypt($id));
        return redirect()->route('admin.tutorials.index')
            ->with('success', 'Tutorial deleted successfully!');
    }

    public function updateSortOrder(Request $request)
    {
        $sortedIds = $request->input('tutorial_ids', []);
        $currentPage = $request->input('page', 1);
        $perPage = 10;
        $offset = ($currentPage - 1) * $perPage;

        foreach ($sortedIds as $index => $id) {
            try {
                $tutorialId = decrypt($id);
            } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
                $tutorialId = $id;
            }
            $this->tutorialRepository->updateTutorial($tutorialId, ['sort' => $offset + $index]);
        }
        return response()->json(['success' => true]);
    }

    // ========================================== //
    // ARTIST + SALES METHODS                  //
    // ========================================== //

    public function artistIndex(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('artistLogin')->with('error', 'Please login first.');
        }

        $userId = $user->id;

        $categories = Tutorial::select('category')
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category')
            ->toArray();

        // ✅ Get ALL tutorials for lock/unlock logic (unfiltered)
        $allTutorialsForLock = $this->tutorialRepository->getAllTutorialsForLockUnlock();

        if ($request->ajax() || $request->has('_ajax')) {
            $tutorials = $this->tutorialRepository->getAllTutorials($request);

            // ✅ Build watched statuses for filtered list
            $watchedStatuses = [];
            foreach($tutorials as $tutorial) {
                $status = TutorialWatch::where('tutorial_id', $tutorial->id)
                                    ->where('user_id', $userId)
                                    ->where('is_completed', true)
                                    ->exists();
                $watchedStatuses[$tutorial->id] = $status;
            }

            // ✅ Build lock/unlock status based on ALL tutorials (not filtered)
            $lockStatuses = [];
            $unlockNext = true;
            foreach($allTutorialsForLock as $tutorial) {
                $isWatched = TutorialWatch::where('tutorial_id', $tutorial->id)
                                        ->where('user_id', $userId)
                                        ->where('is_completed', true)
                                        ->exists();

                $lockStatuses[$tutorial->id] = [
                    'is_watched' => $isWatched,
                    'is_current' => !$isWatched && $unlockNext,
                    'is_locked' => !$isWatched && !$unlockNext,
                ];

                if (!$isWatched) {
                    $unlockNext = false;
                }
            }

            $allTutorials = Tutorial::count();
            $watchedCount = TutorialWatch::where('user_id', $userId)
                                        ->where('is_completed', true)
                                        ->count();
            $progressPercentage = $allTutorials > 0 ? round(($watchedCount / $allTutorials) * 100) : 0;

            $html = view('artists.tutorials.tutorial_ajax_listing', [
                'tutorials' => $tutorials,
                'watchedStatuses' => $watchedStatuses,
                'lockStatuses' => $lockStatuses,  // ✅ Pass lock statuses
            ])->render();

            return response()->json([
                'success' => true,
                'html' => $html,
                'pagination' => $tutorials->links()->toHtml(),
                'progress_percentage' => $progressPercentage,
                'watched_count' => $watchedCount,
                'all_tutorials' => $allTutorials
            ]);
        }

        // ✅ Non-AJAX - Same logic
        $tutorials = $this->tutorialRepository->getAllTutorials($request);
        $allTutorials = Tutorial::count();
        $watchedCount = TutorialWatch::where('user_id', $userId)
                                    ->where('is_completed', true)
                                    ->count();
        $progressPercentage = $allTutorials > 0 ? round(($watchedCount / $allTutorials) * 100) : 0;

        $watchedStatuses = [];
        $lockStatuses = [];
        $unlockNext = true;
        foreach($allTutorialsForLock as $tutorial) {
            $isWatched = TutorialWatch::where('tutorial_id', $tutorial->id)
                                    ->where('user_id', $userId)
                                    ->where('is_completed', true)
                                    ->exists();

            $lockStatuses[$tutorial->id] = [
                'is_watched' => $isWatched,
                'is_current' => !$isWatched && $unlockNext,
                'is_locked' => !$isWatched && !$unlockNext,
            ];

            if (!$isWatched) {
                $unlockNext = false;
            }
        }

        foreach($tutorials as $tutorial) {
            $status = TutorialWatch::where('tutorial_id', $tutorial->id)
                                ->where('user_id', $userId)
                                ->where('is_completed', true)
                                ->exists();
            $watchedStatuses[$tutorial->id] = $status;
        }

        return view('artists.tutorials.index', compact(
            'tutorials',
            'watchedStatuses',
            'watchedCount',
            'allTutorials',
            'progressPercentage',
            'categories',
            'lockStatuses'
        ));
    }

    public function artistShow($id)
    {
        $tutorial = $this->tutorialRepository->getTutorialById(decrypt($id));

        $user = Auth::user();

        if (!$user) {
            return redirect()->route('artistLogin')->with('error', 'Please login first.');
        }

        $userId = $user->id;

        $isWatched = TutorialWatch::where('tutorial_id', $tutorial->id)
                                   ->where('user_id', $userId)
                                   ->where('is_completed', true)
                                   ->exists();

        $watchedCount = TutorialWatch::where('user_id', $userId)
                                     ->where('is_completed', true)
                                     ->count();

        $totalCount = $this->tutorialRepository->getAllTutorials(new Request())->total();
        $progressPercentage = $totalCount > 0 ? round(($watchedCount / $totalCount) * 100) : 0;

        return view('artists.tutorials.show', compact(
            'tutorial',
            'isWatched',
            'watchedCount',
            'totalCount',
            'progressPercentage'
        ));
    }

    public function markAsWatched($id)
    {
        try {
            $tutorial = $this->tutorialRepository->getTutorialById(decrypt($id));
            $user = Auth::user();

            if (!$user) {
                return redirect()->route('artistLogin')->with('error', 'Please login first.');
            }

            TutorialWatch::updateOrCreate(
                [
                    'tutorial_id' => $tutorial->id,
                    'user_id' => $user->id
                ],
                [
                    'is_completed' => true,
                    'completed_at' => now()
                ]
            );

            $watchedCount = TutorialWatch::where('user_id', $user->id)
                                        ->where('is_completed', true)
                                        ->count();

            $totalCount = $this->tutorialRepository->getAllTutorials(new Request())->total();
            $progressPercentage = $totalCount > 0 ? round(($watchedCount / $totalCount) * 100) : 0;

            // Get next tutorial
            $nextTutorial = Tutorial::where('sort', '>', $tutorial->sort)
                                    ->orderBy('sort', 'asc')
                                    ->first();

            return redirect()->route('artist.tutorials.show', encrypt($tutorial->id))
                ->with('showSuccessPopup', true)
                ->with('watchedCount', $watchedCount)
                ->with('totalCount', $totalCount)
                ->with('progressPercentage', $progressPercentage)
                ->with('nextTutorial', $nextTutorial);

        } catch (\Exception $e) {
            return redirect()->route('artist.tutorials.index')
                ->with('error', 'Something went wrong!');
        }
    }
    // ========================================== //
    // HELPER FUNCTION                         //
    // ========================================== //

    private function convertToEmbedLink($url)
    {
        if (empty($url)) {
            return $url;
        }

        $isYouTube = strpos($url, 'youtube.com') !== false ||
                     strpos($url, 'youtu.be') !== false;

        if ($isYouTube) {
            $videoId = null;

            if (strpos($url, 'youtu.be') !== false) {
                $parts = explode('/', $url);
                $lastPart = end($parts);
                $videoId = explode('?', $lastPart)[0];
            }
            elseif (strpos($url, 'watch?v=') !== false) {
                parse_str(parse_url($url, PHP_URL_QUERY), $query);
                $videoId = $query['v'] ?? null;
            }
            elseif (strpos($url, 'embed/') !== false) {
                $parts = explode('embed/', $url);
                $videoId = explode('?', $parts[1])[0];
            }
            elseif (strpos($url, 'shorts/') !== false) {
                $parts = explode('shorts/', $url);
                $videoId = explode('?', $parts[1])[0];
            }
            elseif (strpos($url, '/v/') !== false) {
                $parts = explode('/v/', $url);
                $videoId = explode('?', $parts[1])[0];
            }

            if ($videoId) {
                return "https://www.youtube.com/embed/" . $videoId;
            }
        }

        if (strpos($url, 'vimeo.com') !== false) {
            $parts = explode('/', $url);
            $videoId = end($parts);
            $videoId = explode('?', $videoId)[0];
            if (is_numeric($videoId)) {
                return "https://player.vimeo.com/video/" . $videoId;
            }
        }

        return $url;
    }

    private function getVideoDuration($videoPath)
    {
        $fullPath = public_path($videoPath);

        if (!file_exists($fullPath)) {
            return '2:48'; // Default fallback
        }

        try {
            $getID3 = new getID3;
            $fileInfo = $getID3->analyze($fullPath);
            $duration = $fileInfo['playtime_seconds'] ?? 0;

            $minutes = floor($duration / 60);
            $seconds = floor($duration % 60);

            return sprintf("%d:%02d", $minutes, $seconds);
        } catch (\Exception $e) {
            return '2:48';
        }
    }
}