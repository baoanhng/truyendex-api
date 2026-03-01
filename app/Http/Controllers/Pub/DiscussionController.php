<?php

namespace App\Http\Controllers\Pub;

use App\Http\Controllers\Controller;
use App\Http\Requests\DiscussionStoreRequest;
use App\Models\Discussion;
use Illuminate\Http\Request;
use OpenApi\Annotations as OA;

class DiscussionController extends Controller
{
    /**
     * List discussions.
     *
     * @OA\Get(
     *     path="/api/discussion/list",
     *     operationId="discussionList",
     *     tags={"Discussion"},
     *     summary="Get discussion list",
     *     description="Returns paginated discussions ordered by latest updates.",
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
     *         description="Discussions fetched",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(
     *                 property="discussions",
     *                 type="object",
     *                 @OA\Property(property="current_page", type="integer", example=1),
     *                 @OA\Property(property="data", type="array", @OA\Items(type="object")),
     *                 @OA\Property(property="per_page", type="integer", example=10),
     *                 @OA\Property(property="total", type="integer", example=48)
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(response=500, ref="#/components/responses/ServerError")
     * )
     */
    public function list(Request $request)
    {
        $discussions = Discussion::latest('updated_at')->paginate(10);

        return response()->json([
            'discussions' => $discussions,
        ]);
    }

    /**
     * Show a discussion detail.
     *
     * @OA\Get(
     *     path="/api/discussion/show/{id}-{slug}",
     *     operationId="discussionShow",
     *     tags={"Discussion"},
     *     summary="Get discussion detail",
     *     description="Returns a discussion by numeric id. The slug portion is used for route readability.",
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Discussion numeric id",
     *
     *         @OA\Schema(type="integer", minimum=1)
     *     ),
     *
     *     @OA\Parameter(
     *         name="slug",
     *         in="path",
     *         required=true,
     *         description="Discussion slug",
     *
     *         @OA\Schema(type="string", example="my-discussion-title")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Discussion fetched",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="discussion", type="object")
     *         )
     *     ),
     *
     *     @OA\Response(response=404, description="Discussion not found"),
     *     @OA\Response(response=500, ref="#/components/responses/ServerError")
     * )
     */
    public function show(int $id, Request $request)
    {
        $discussion = Discussion::findOrFail($id);

        return response()->json([
            'discussion' => $discussion,
        ]);
    }

    /**
     * Create a new discussion.
     *
     * @OA\Post(
     *     path="/api/discussion/store",
     *     operationId="discussionStore",
     *     tags={"Discussion"},
     *     summary="Create discussion",
     *     description="Creates a discussion for an authenticated verified user.",
     *     security={{"SessionCookieAuth":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"title", "content"},
     *
     *             @OA\Property(property="title", type="string", minLength=5, maxLength=255),
     *             @OA\Property(property="content", type="string", minLength=10)
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Discussion created",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="discussion", type="object")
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
    public function store(DiscussionStoreRequest $request)
    {
        if ($request->user()->can('create discussions')) {
            abort(403);
        }

        $validated = $request->validated();

        $discussion = new Discussion;
        $discussion->uuid = \Str::uuid();
        $discussion->user_id = $request->user()->id();
        $discussion->title = \Purifier::clean($validated['title']);
        $discussion->slug = \Str::slug($validated['title']);
        $discussion->content = \Purifier::clean($validated['content']);
        $discussion->save();

        return response()->json([
            'status' => 'success',
            'discussion' => $discussion,
        ]);
    }
}
