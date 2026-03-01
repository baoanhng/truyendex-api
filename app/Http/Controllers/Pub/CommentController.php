<?php

namespace App\Http\Controllers\Pub;

use App\Http\Controllers\Controller;
use App\Http\Requests\CommentStoreRequest;
use App\Http\Requests\CommentUpdateRequest;
use App\Models\Comment;
use App\Services\CommentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use OpenApi\Annotations as OA;

class CommentController extends Controller
{
    /**
     * List comments by target entity.
     *
     * @OA\Get(
     *     path="/api/comment/list",
     *     operationId="commentList",
     *     tags={"Comment"},
     *     summary="List comments",
     *     description="Returns paginated top-level comments with initial replies for the given target.",
     *
     *     @OA\Parameter(
     *         name="type",
     *         in="query",
     *         required=true,
     *         description="Comment target type",
     *
     *         @OA\Schema(type="string", enum={"series", "chapter", "discussion"})
     *     ),
     *
     *     @OA\Parameter(
     *         name="type_id",
     *         in="query",
     *         required=true,
     *         description="UUID of the target entity",
     *
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Pagination page number",
     *
     *         @OA\Schema(type="integer", minimum=1)
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Comments fetched",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(
     *                 property="comments",
     *                 type="object",
     *                 @OA\Property(property="current_page", type="integer", example=1),
     *                 @OA\Property(property="data", type="array", @OA\Items(type="object")),
     *                 @OA\Property(property="per_page", type="integer", example=15),
     *                 @OA\Property(property="total", type="integer", example=220)
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(response=404, description="Target entity not found"),
     *     @OA\Response(response=500, ref="#/components/responses/ServerError")
     * )
     */
    public function list(Request $request)
    {
        $comments = CommentService::list($request);

        return response()->json([
            'comments' => $comments,
        ]);
    }

    /**
     * Get recent comments.
     *
     * @OA\Get(
     *     path="/api/comment/recent",
     *     operationId="commentRecent",
     *     tags={"Comment"},
     *     summary="Get recent comments",
     *     description="Returns the most recent comments across the site.",
     *
     *     @OA\Response(
     *         response=200,
     *         description="Recent comments fetched",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(
     *                 property="comments",
     *                 type="array",
     *
     *                 @OA\Items(type="object")
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(response=500, ref="#/components/responses/ServerError")
     * )
     */
    public function recent(Request $request)
    {
        $comments = CommentService::recent(15);

        return response()->json([
            'comments' => $comments,
        ]);
    }

    /**
     * Fetch newer replies in a reply thread.
     *
     * @OA\Post(
     *     path="/api/comment/fetch-reply",
     *     operationId="commentFetchReply",
     *     tags={"Comment"},
     *     summary="Fetch comment replies",
     *     description="Returns up to 10 replies newer than the given tail comment id.",
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"last_id"},
     *
     *             @OA\Property(property="last_id", type="integer", minimum=1, example=1234)
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Replies fetched",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(
     *                 property="replies",
     *                 type="array",
     *
     *                 @OA\Items(type="object")
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(response=400, description="Invalid tail comment for reply fetching"),
     *     @OA\Response(response=422, ref="#/components/responses/ValidationError"),
     *     @OA\Response(response=500, ref="#/components/responses/ServerError")
     * )
     */
    public function fetchReply(Request $request)
    {
        $validated = $request->validate([
            'last_id' => ['required', 'integer', 'min:1'],
        ]);

        $tailComment = Comment::find($validated['last_id']);

        if (! $tailComment || $tailComment->parent_id == 0) {
            abort(400);
        }

        $replies = CommentService::fetchReply($tailComment, 10);

        return response()->json([
            'replies' => $replies,
        ]);
    }

    /**
     * Create a new comment.
     *
     * @OA\Post(
     *     path="/api/comment/store",
     *     operationId="commentStore",
     *     tags={"Comment"},
     *     summary="Create comment",
     *     description="Creates a comment or top-level reply for the authenticated verified user.",
     *     security={{"SessionCookieAuth":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"type", "type_id", "parent_id", "content"},
     *
     *             @OA\Property(property="type", type="string", enum={"series", "chapter", "discussion"}),
     *             @OA\Property(property="type_id", type="string", format="uuid"),
     *             @OA\Property(property="parent_id", type="integer", minimum=0, example=0),
     *             @OA\Property(property="content", type="string", minLength=10, maxLength=5000)
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Comment created",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="comment", type="object", nullable=true)
     *         )
     *     ),
     *
     *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
     *     @OA\Response(response=403, ref="#/components/responses/Forbidden"),
     *     @OA\Response(response=409, ref="#/components/responses/EmailNotVerified"),
     *     @OA\Response(response=422, ref="#/components/responses/ValidationError"),
     *     @OA\Response(response=429, ref="#/components/responses/TooManyRequests"),
     *     @OA\Response(response=500, ref="#/components/responses/ServerError")
     * )
     */
    public function store(CommentStoreRequest $request)
    {
        if (! $request->user()->can('create', Comment::class)) {
            abort(403);
        }

        if (RateLimiter::tooManyAttempts('send-comment:'.request()->user()->id, $perMinute = 5)) {
            return response()->json([
                'message' => 'Bạn đã gửi quá nhiều bình luận, vui lòng thử lại sau',
            ], 429);
        }

        $comment = CommentService::store($request);

        RateLimiter::increment('send-comment:'.request()->user()->id);

        return response()->json([
            'comment' => $comment,
        ]);
    }

    /**
     * Update a comment.
     *
     * @OA\Post(
     *     path="/api/comment/update",
     *     operationId="commentUpdate",
     *     tags={"Comment"},
     *     summary="Update comment",
     *     description="Updates comment content for an authorized authenticated verified user.",
     *     security={{"SessionCookieAuth":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"id", "content"},
     *
     *             @OA\Property(property="id", type="integer", example=120),
     *             @OA\Property(property="content", type="string", minLength=10, maxLength=5000)
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Comment updated",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="comment", type="object")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
     *     @OA\Response(response=403, ref="#/components/responses/Forbidden"),
     *     @OA\Response(response=409, ref="#/components/responses/EmailNotVerified"),
     *     @OA\Response(response=422, ref="#/components/responses/ValidationError"),
     *     @OA\Response(response=500, ref="#/components/responses/ServerError")
     * )
     */
    public function update(CommentUpdateRequest $request)
    {
        $validated = $request->validated();

        $comment = Comment::find($validated['id']);

        if (! $request->user()->can('update', $comment)) {
            abort(403);
        }

        CommentService::update($validated, $comment);

        return response()->json([
            'comment' => $comment,
        ]);
    }

    /**
     * Delete a comment.
     *
     * @OA\Post(
     *     path="/api/comment/delete",
     *     operationId="commentDelete",
     *     tags={"Comment"},
     *     summary="Delete comment",
     *     description="Deletes a comment for an authorized authenticated verified user.",
     *     security={{"SessionCookieAuth":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"id"},
     *
     *             @OA\Property(property="id", type="integer", example=120)
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Comment deleted",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="status", type="boolean", example=true)
     *         )
     *     ),
     *
     *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
     *     @OA\Response(response=403, ref="#/components/responses/Forbidden"),
     *     @OA\Response(response=409, ref="#/components/responses/EmailNotVerified"),
     *     @OA\Response(response=422, ref="#/components/responses/ValidationError"),
     *     @OA\Response(response=500, ref="#/components/responses/ServerError")
     * )
     */
    public function delete(Request $request)
    {
        $validated = $request->validate([
            'id' => ['required', 'exists:comments,id'],
        ]);

        $comment = Comment::find($validated['id']);

        if (! $request->user()->can('delete', $comment)) {
            abort(403);
        }

        $result = CommentService::delete($comment);

        return response()->json([
            'status' => $result,
        ]);
    }
}
