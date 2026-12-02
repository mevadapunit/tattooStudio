<?php

namespace App\Http\Controllers\Spa\Quotes;

use App\Models\Artwork;
use App\Models\Comment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

/**
 * Comments on artworks (Admin ArtworkController allComment / deleteComment).
 * ARTIST: comments on their artworks; SALES: on their artists' artworks; ADMIN: all.
 */
class CommentController extends QuotesBase
{
    public function index(Request $request): JsonResponse
    {
        $query = $this->scoped(Comment::with(['user', 'artwork.user:id,name']), $request);
        if ($s = trim((string) $request->query('q'))) {
            $query->where(fn ($w) => $w->where('comment', 'like', "%{$s}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$s}%")->orWhere('username', 'like', "%{$s}%")));
        }

        return response()->json($this->paginate($query, $request, ['createdAt' => 'id'], fn (Comment $c) => [
            'id' => $c->id,
            'comment' => $c->comment,
            'createdAt' => $this->stamp($c->created_at),
            'user' => $c->user ? ['id' => $c->user->id, 'name' => $c->user->name, 'username' => $c->user->username, 'avatarUrl' => $this->avatar($c->user->profile_image)] : null,
            'artwork' => $c->artwork ? [
                'id' => $c->artwork->id,
                'title' => $c->artwork->title,
                'imageUrl' => $c->artwork->image && File::exists(public_path('storage/ArtworkImage/' . $c->artwork->image)) ? asset('storage/ArtworkImage/' . $c->artwork->image) : null,
                'artist' => $c->artwork->user ? ['id' => $c->artwork->user->id, 'name' => $c->artwork->user->name] : null,
            ] : null,
        ], '-createdAt') + ['artists' => $this->artistOptions()]);
    }

    public function destroy(int $id): JsonResponse
    {
        $comment = $this->scoped(Comment::query(), null)->find($id) ?? $this->notFound('This comment');
        $comment->delete();
        return $this->ok(['message' => 'Comment deleted successfully!']);
    }

    private function scoped(Builder $query, ?Request $request): Builder
    {
        $ids = $this->scopedArtistIds($request);
        return $ids === null ? $query : $query->whereIn('artwork_id', Artwork::whereIn('user_id', $ids)->select('id'));
    }
}
