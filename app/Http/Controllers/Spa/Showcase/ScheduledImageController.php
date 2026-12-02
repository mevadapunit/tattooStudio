<?php

namespace App\Http\Controllers\Spa\Showcase;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Banners and carousel images share one shape: an image, an artist, a description and a date
 * window. Each subclass names its model, repository, file column, folder and upload rules, and the
 * Blade repositories do the image processing (Intervention, 60% quality) exactly as before.
 *
 * For artists both are behind the Limited Access plan check (Blade: restrict.limited.tier).
 */
abstract class ScheduledImageController extends ShowcaseController
{
    /** @return class-string<Model> */
    abstract protected function model(): string;

    /** BannerInterface / CarouselInterface repository from the Blade app. */
    abstract protected function repo(): object;

    /** Column holding the file name, also the key the repository expects in $data. */
    abstract protected function fileColumn(): string;

    /** Folder under public/storage. */
    abstract protected function folder(): string;

    abstract protected function imageRules(bool $creating): array;

    abstract protected function imageMessages(): array;

    /** "Banner" / "Carousel image" for messages. */
    abstract protected function noun(): string;

    public function index(Request $request): JsonResponse
    {
        $this->ensurePlan();
        $class = $this->model();
        $today = now(self::TZ)->toDateString();

        $query = $this->artistScope($class::query()->with('artist'), 'user_id', $request);
        if ($s = trim((string) $request->query('q', ''))) {
            $query->where(fn ($w) => $w->whereHas('artist', fn ($a) => $a->where('name', 'like', "%{$s}%")->orWhere('username', 'like', "%{$s}%"))
                ->orWhere('description', 'like', "%{$s}%"));
        }
        // Blade date filter: start date between from and to.
        if ($request->filled('from') && $request->filled('to')) {
            $query->whereBetween('from_date', [$request->query('from') . ' 00:00:00', $request->query('to') . ' 23:59:59']);
        }
        $this->status($query, (string) $request->query('status', ''), $today);

        $out = $this->paginate($query, $request, ['createdAt' => 'created_at', 'fromDate' => 'from_date'], fn ($r) => $this->row($r, $today), '-createdAt');

        $base = fn () => $this->artistScope($class::query(), 'user_id', $request);
        $out['counts'] = [
            'all' => $base()->count(),
            'live' => $this->status($base(), 'live', $today)->count(),
            'scheduled' => $this->status($base(), 'scheduled', $today)->count(),
            'expired' => $this->status($base(), 'expired', $today)->count(),
        ];

        return response()->json($out);
    }

    public function store(Request $request): JsonResponse
    {
        $this->ensurePlan();
        $artistId = $this->targetArtistId($request);
        $request->validate([
            'image' => $this->imageRules(true),
            'description' => 'nullable|string|max:5000',
            'fromDate' => 'required|date_format:Y-m-d',
            'toDate' => 'required|date_format:Y-m-d|after_or_equal:fromDate',
        ], $this->messages(), ['fromDate' => 'start date', 'toDate' => 'end date']);

        $store = $this->repo()->storeBannerImage([
            'user_id' => $artistId,
            'description' => $request->description,
            'from_date' => $request->fromDate,
            'to_date' => $request->toDate,
            $this->fileColumn() => $request->file('image'),
        ]);
        if (!$store) {
            $this->fail(500, 'SAVE_FAILED', 'Some error occurred.');
        }

        return response()->json(['ok' => true, 'message' => "New {$this->lower()} uploaded successfully."], 201);
    }

    /** POST …/{id} (multipart). The artist can't be changed. */
    public function update(Request $request, int $id): JsonResponse
    {
        $this->ensurePlan();
        $row = $this->find($id);
        $request->validate([
            'image' => $this->imageRules(false),
            'description' => 'nullable|string|max:5000',
            'fromDate' => 'required|date_format:Y-m-d',
            'toDate' => 'required|date_format:Y-m-d|after_or_equal:fromDate',
        ], $this->messages(), ['fromDate' => 'start date', 'toDate' => 'end date']);

        $data = ['description' => $request->description, 'from_date' => $request->fromDate, 'to_date' => $request->toDate];
        if ($request->hasFile('image')) {
            $data[$this->fileColumn()] = $request->file('image');
        }
        if (!$this->repo()->updateBannerImage($row->id, $data)) {
            $this->fail(500, 'SAVE_FAILED', 'Some error occurred while updating.');
        }

        return response()->json(['ok' => true, 'message' => "{$this->noun()} updated successfully."]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->ensurePlan();
        $row = $this->find($id);
        $this->repo()->deleteBannerImage($row->id);
        return $this->ok(['message' => "{$this->noun()} deleted successfully."]);
    }

    // ------------------------------------------------------------------

    private function find(int $id): Model
    {
        $class = $this->model();
        $row = $class::find($id);
        if (!$row || !$this->canSeeArtist((int) $row->user_id)) {
            $this->notFound("This {$this->lower()}");
        }
        return $row;
    }

    private function status($query, string $status, string $today)
    {
        return match ($status) {
            'live' => $query->whereDate('from_date', '<=', $today)->whereDate('to_date', '>=', $today),
            'scheduled' => $query->whereDate('from_date', '>', $today),
            'expired' => $query->whereDate('to_date', '<', $today),
            default => $query,
        };
    }

    private function row(Model $r, string $today): array
    {
        $from = $this->day($r->from_date);
        $to = $this->day($r->to_date);
        $status = !$from || !$to ? 'undated' : ($today < $from ? 'scheduled' : ($today > $to ? 'expired' : 'live'));

        return [
            'id' => $r->id,
            'imageUrl' => $this->imageUrl($this->folder(), $r->{$this->fileColumn()}),
            'description' => $r->description,
            'fromDate' => $from,
            'toDate' => $to,
            'status' => $status,
            'artistId' => (int) $r->user_id,
            'artist' => $this->artistBrief($r->artist),
            'createdAt' => $this->stamp($r->created_at),
        ];
    }

    private function messages(): array
    {
        return $this->imageMessages() + ['toDate.after_or_equal' => 'The end date must be the same or later than the start date.'];
    }

    private function lower(): string
    {
        return strtolower($this->noun());
    }
}
