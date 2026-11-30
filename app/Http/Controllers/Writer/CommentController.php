<?php

namespace App\Http\Controllers\Writer;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Services\StoryStatsService;
use App\Support\ListQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CommentController extends Controller
{
    private const SORTS = [
        'newest' => ['id', 'desc'],
        'oldest' => ['id', 'asc'],
    ];

    public function index(Request $request): View
    {
        $term = ListQuery::term($request);
        $state = ListQuery::choice($request, 'state', ['visible', 'hidden']);
        $sort = ListQuery::choice($request, 'sort', self::SORTS, 'newest');

        $query = Comment::query()
            ->whereHas('story', fn ($story) => $story->where('user_id', Auth::id()))
            ->with(['user', 'story', 'chapter'])
            ->when($state !== '', fn ($q) => $q->where('is_hidden', $state === 'hidden'));

        if ($term !== '') {
            $query->where(function ($group) use ($term) {
                ListQuery::whereContains($group, ['content'], $term);
                $group->orWhereHas('user', fn ($user) => ListQuery::whereContains($user, ['name', 'username'], $term))
                    ->orWhereHas('story', fn ($story) => ListQuery::whereContains($story, ['title'], $term));
            });
        }

        ListQuery::applySort($query, self::SORTS, $sort, 'newest');

        $comments = $query->paginate(20)->withQueryString();
        $active = $term !== '' || $state !== '' || $sort !== 'newest';

        return view('writer.comments.index', compact('comments', 'term', 'state', 'sort', 'active'));
    }

    public function toggleHidden(Comment $comment): RedirectResponse
    {
        $this->ensureOwnStory($comment);

        DB::transaction(function () use ($comment) {
            $lockedComment = Comment::query()->lockForUpdate()->findOrFail($comment->id);
            $wasHidden = (bool) $lockedComment->is_hidden;
            $isHidden = ! $wasHidden;

            // Số đếm chỉ đổi đúng phần đóng góp hiển thị của comment này
            // trước và sau khi đổi trạng thái (xem Admin
            // CommentController@toggleHidden, C-L2).
            $amountBefore = StoryStatsService::countedCommentAmount($lockedComment);

            // Dùng save() như bản Admin để updated_at và model event
            // nhất quán (F14); bản cũ dùng query builder nên không chạm
            // updated_at và không chạy event.
            $lockedComment->is_hidden = $isHidden;
            $lockedComment->save();

            $amountAfter = StoryStatsService::countedCommentAmount($lockedComment);
            $delta = $amountAfter - $amountBefore;

            if ($delta !== 0) {
                if ($lockedComment->story) {
                    if ($delta < 0) {
                        StoryStatsService::decrementCommentCount('stories', $lockedComment->story_id, -$delta);
                    } else {
                        DB::table('stories')->where('id', $lockedComment->story_id)->increment('comment_count', $delta);
                    }
                }

                if ($lockedComment->chapter_id && $lockedComment->chapter) {
                    if ($delta < 0) {
                        StoryStatsService::decrementCommentCount('chapters', $lockedComment->chapter_id, -$delta);
                    } else {
                        DB::table('chapters')->where('id', $lockedComment->chapter_id)->increment('comment_count', $delta);
                    }
                }
            }
        });

        return back()->with('success', 'Đã cập nhật trạng thái bình luận.');
    }

    private function ensureOwnStory(Comment $comment): void
    {
        abort_unless(
            $comment->story && $comment->story->user_id === Auth::id(),
            403
        );
    }
}
