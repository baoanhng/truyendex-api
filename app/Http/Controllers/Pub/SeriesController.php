<?php

namespace App\Http\Controllers\Pub;

use App\Http\Controllers\Controller;
use App\Http\Requests\SeriesInfoRequest;
use App\Models\ReadList;
use App\Models\Series;
use App\Services\ReadListService;
use Illuminate\Http\Request;
use OpenApi\Annotations as OA;

class SeriesController extends Controller
{
    /**
     * Get series for homepage.
     *
     * @OA\Get(
     *     path="/api/series/homepage",
     *     operationId="seriesHomepage",
     *     tags={"Series"},
     *     summary="Get homepage series list",
     *     description="Returns paginated series with up to 3 latest chapters for each entry.",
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
     *         description="Successful response",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="data", type="array", @OA\Items(type="object")),
     *             @OA\Property(property="per_page", type="integer", example=28),
     *             @OA\Property(property="total", type="integer", example=120)
     *         )
     *     ),
     *
     *     @OA\Response(response=500, ref="#/components/responses/ServerError")
     * )
     */
    public function homepage()
    {
        $series = Series::latest('last_chapter_updated_at')
            ->with(['chapters' => fn ($query) => $query->limit(3)->latest('id')])
            ->paginate(28);

        return response()->json($series);
    }

    /**
     * Toggle follow status for a series.
     *
     * @OA\Post(
     *     path="/api/series/follow",
     *     operationId="seriesFollowToggle",
     *     tags={"Series"},
     *     summary="Follow or unfollow a series",
     *     description="Toggles follow status for the authenticated verified user.",
     *     security={{"SessionCookieAuth":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"series_uuid"},
     *
     *             @OA\Property(
     *                 property="series_uuid",
     *                 type="string",
     *                 format="uuid",
     *                 example="fee73e75-075d-423a-b597-5d96cd9cb554"
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Follow state toggled",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="followed", type="boolean", example=true)
     *         )
     *     ),
     *
     *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
     *     @OA\Response(response=409, ref="#/components/responses/EmailNotVerified"),
     *     @OA\Response(response=422, ref="#/components/responses/ValidationError"),
     *     @OA\Response(response=500, ref="#/components/responses/ServerError")
     * )
     */
    public function follow(SeriesInfoRequest $request)
    {
        $validated = $request->validated();

        $followed = ReadListService::createOrDelete($validated['series_uuid'], $request->user()->id);

        return response()->json([
            'followed' => $followed,
        ]);
    }

    /**
     * Follow multiple series.
     *
     * @OA\Post(
     *     path="/api/series/follows",
     *     operationId="seriesFollowMultiple",
     *     tags={"Series"},
     *     summary="Follow multiple series",
     *     description="Adds multiple series to the authenticated verified user's read list.",
     *     security={{"SessionCookieAuth":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"series_uuids"},
     *
     *             @OA\Property(
     *                 property="series_uuids",
     *                 type="array",
     *
     *                 @OA\Items(type="string", format="uuid")
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Follow operation result",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="followed", type="integer", example=2)
     *         )
     *     ),
     *
     *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
     *     @OA\Response(response=409, ref="#/components/responses/EmailNotVerified"),
     *     @OA\Response(response=422, ref="#/components/responses/ValidationError"),
     *     @OA\Response(response=500, ref="#/components/responses/ServerError")
     * )
     */
    public function follows(Request $request)
    {
        $validated = $request->validate([
            'series_uuids' => ['required', 'array'],
            'series_uuids.*' => ['required', 'uuid'],
        ]);

        $inserts = Series::where('uuid', $validated['series_uuids'])->pluck('uuid')->map(function ($uuid) use ($request) {
            return ['user_id', $request->user()->id, 'series_uuid' => $uuid];
        });

        $result = ReadList::upsert($inserts->toArray(), ['user_id', 'series_uuid']);

        return response()->json([
            'followed' => $result,
        ]);
    }

    /**
     * Get follow and comment info for a series.
     *
     * @OA\Post(
     *     path="/api/series/check-info",
     *     operationId="seriesCheckInfo",
     *     tags={"Series"},
     *     summary="Check series info for current user",
     *     description="Returns follow status and comment count for a series.",
     *     security={{"SessionCookieAuth":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"series_uuid"},
     *
     *             @OA\Property(
     *                 property="series_uuid",
     *                 type="string",
     *                 format="uuid",
     *                 example="fee73e75-075d-423a-b597-5d96cd9cb554"
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Series info fetched",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="followed", type="boolean", nullable=true, example=true),
     *             @OA\Property(property="comment_count", type="integer", example=35)
     *         )
     *     ),
     *
     *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
     *     @OA\Response(response=404, description="Series not found"),
     *     @OA\Response(response=409, ref="#/components/responses/EmailNotVerified"),
     *     @OA\Response(response=422, ref="#/components/responses/ValidationError"),
     *     @OA\Response(response=500, ref="#/components/responses/ServerError")
     * )
     */
    public function checkInfo(SeriesInfoRequest $request)
    {
        $validated = $request->validated();

        $series = Series::where('uuid', $validated['series_uuid'])->firstOrFail();

        if (\Auth::check()) {
            $read = ReadListService::getFollow($validated['series_uuid'], $request->user()->id);
        } else {
            $read = null;
        }

        return response()->json([
            'followed' => \Auth::check() ? ($read ? true : false) : null,
            'comment_count' => $series->comment_count,
        ]);
    }
}
