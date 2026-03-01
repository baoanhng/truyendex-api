<?php

namespace App\Http\Controllers\Pub;

use App\Helper;
use App\Http\Controllers\Controller;
use App\Models\ReadList;
use App\Models\User;
use App\Services\ReadListService;
use File;
use Http;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules;
use Intervention\Image\Laravel\Facades\Image;
use OpenApi\Annotations as OA;
use Spatie\Activitylog\Models\Activity;

class UserController extends Controller
{
    /**
     * Get authenticated user info.
     *
     * @OA\Get(
     *     path="/api/user",
     *     operationId="userInfo",
     *     tags={"User"},
     *     summary="Get current user",
     *     description="Returns the currently authenticated user's profile.",
     *     security={{"SessionCookieAuth":{}}},
     *
     *     @OA\Response(
     *         response=200,
     *         description="User info fetched",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="user", type="object")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
     *     @OA\Response(response=500, ref="#/components/responses/ServerError")
     * )
     */
    public function info(Request $request)
    {
        $user = $request->user();
        $user->makeVisible(['email', 'email_verified_at']);

        return response()->json([
            'user' => $user,
        ]);
    }

    /**
     * Get authenticated user's read list.
     *
     * @OA\Get(
     *     path="/api/user/read-list",
     *     operationId="userReadList",
     *     tags={"User"},
     *     summary="Get user read list",
     *     description="Returns paginated followed series for an authenticated verified user.",
     *     security={{"SessionCookieAuth":{}}},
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
     *         description="Read list fetched",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="data", type="array", @OA\Items(type="object")),
     *             @OA\Property(property="per_page", type="integer", example=20),
     *             @OA\Property(property="total", type="integer", example=80)
     *         )
     *     ),
     *
     *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
     *     @OA\Response(response=409, ref="#/components/responses/EmailNotVerified"),
     *     @OA\Response(response=500, ref="#/components/responses/ServerError")
     * )
     */
    public function readList(Request $request)
    {
        $list = ReadListService::userList($request->user());

        return $list;
    }

    /**
     * Sync external read list into current account.
     *
     * @OA\Post(
     *     path="/api/user/read-list/sync",
     *     operationId="userReadListSync",
     *     tags={"User"},
     *     summary="Sync read list",
     *     description="Maps external source ids then upserts followed series for an authenticated verified user.",
     *     security={{"SessionCookieAuth":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"source", "ids"},
     *
     *             @OA\Property(property="source", type="string", example="mangadex"),
     *             @OA\Property(property="ids", type="array", @OA\Items(type="string"))
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Sync completed",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="followed", type="integer", example=12)
     *         )
     *     ),
     *
     *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
     *     @OA\Response(response=409, ref="#/components/responses/EmailNotVerified"),
     *     @OA\Response(response=422, ref="#/components/responses/ValidationError"),
     *     @OA\Response(response=500, ref="#/components/responses/ServerError")
     * )
     */
    public function syncReadList(Request $request)
    {
        $validated = $request->validate([
            'source' => ['required', 'string'],
            'ids' => ['required', 'array'],
            'ids.*' => ['required', 'string'],
        ]);

        $response = Http::get('https://directus.truyendex.xyz/directus-endpoint-truyendex/map', [
            'source' => $validated['source'],
            'ids' => implode(',', $validated['ids']),
        ]);

        if ($response->failed()) {
            return response()->json([
                'message' => 'Đã có lỗi xảy ra khi lấy thông tin đồng bộ',
            ], 500);
        }

        $data = $response->json(); // {"result":{"2101":["fee73e75-075d-423a-b597-5d96cd9cb554"],"2147":["ab541412-f0d0-4fcf-a7a3-084a835d9d4a"]}}

        $uuids = collect($data['result'])->flatten();

        $inserts = $uuids->map(function ($uuid) use ($request) {
            return ['user_id' => $request->user()->id, 'series_uuid' => $uuid];
        });

        $result = ReadList::upsert($inserts->toArray(), ['user_id', 'series_uuid']);

        return response()->json([
            'followed' => $result,
        ]);
    }

    /**
     * Change current user's password.
     *
     * @OA\Post(
     *     path="/api/user/change-password",
     *     operationId="userChangePassword",
     *     tags={"User"},
     *     summary="Change password",
     *     description="Updates password and logs the user out on success.",
     *     security={{"SessionCookieAuth":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"current_password", "password", "password_confirmation"},
     *
     *             @OA\Property(property="current_password", type="string", format="password"),
     *             @OA\Property(property="password", type="string", format="password", minLength=8),
     *             @OA\Property(property="password_confirmation", type="string", format="password")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Password changed",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="changed", type="boolean", example=true)
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=400,
     *         description="Current password invalid or unchanged password",
     *
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage")
     *     ),
     *
     *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
     *     @OA\Response(response=409, ref="#/components/responses/EmailNotVerified"),
     *     @OA\Response(response=422, ref="#/components/responses/ValidationError"),
     *     @OA\Response(response=500, ref="#/components/responses/ServerError")
     * )
     */
    public function changePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = $request->user();

        if (! \Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'message' => 'Mật khẩu cũ không chính xác',
            ], 400);
        }

        if ($validated['current_password'] === $validated['password']) {
            return response()->json([
                'message' => 'Mật khẩu mới phải khác mật khẩu cũ',
            ], 400);
        }

        $user->password = \Hash::make($validated['password']);
        $user->save();

        \Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'changed' => true,
        ]);
    }

    /**
     * Change current user's display name.
     *
     * @OA\Post(
     *     path="/api/user/change-name",
     *     operationId="userChangeName",
     *     tags={"User"},
     *     summary="Change username",
     *     description="Changes the user's name. Name can only be changed every 60 days.",
     *     security={{"SessionCookieAuth":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"name"},
     *
     *             @OA\Property(property="name", type="string", minLength=6, maxLength=25)
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Name changed",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="changed", type="boolean", example=true)
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=400,
     *         description="Name change blocked by cooldown",
     *
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage")
     *     ),
     *
     *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
     *     @OA\Response(response=409, ref="#/components/responses/EmailNotVerified"),
     *     @OA\Response(response=422, ref="#/components/responses/ValidationError"),
     *     @OA\Response(response=500, ref="#/components/responses/ServerError")
     * )
     */
    public function changeName(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:6', 'max:25', 'unique:'.User::class],
        ]);

        $lastChange = Activity::causedBy($request->user())
            ->where('description', 'Change name')->latest('id')
            ->first();

        if ($lastChange && ($lastChange->created_at->diffInDays() < 60)) {
            return response()->json([
                'message' => 'Bạn chỉ có thể đổi tên mỗi 60 ngày',
            ], 400);
        }

        $result = \DB::transaction(function () use ($request, $validated) {
            $user = $request->user();
            $user->name = $validated['name'];
            $user->save();

            activity()
                ->performedOn($user)
                ->causedBy($user)
                ->log('Change name');

            return true;
        });

        return response()->json([
            'changed' => $result,
        ]);
    }

    /**
     * Change current user's avatar.
     *
     * @OA\Post(
     *     path="/api/user/change-avatar",
     *     operationId="userChangeAvatar",
     *     tags={"User"},
     *     summary="Change avatar",
     *     description="Uploads and sets a new avatar image (max 1MB).",
     *     security={{"SessionCookieAuth":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *
     *             @OA\Schema(
     *                 required={"avatar"},
     *
     *                 @OA\Property(
     *                     property="avatar",
     *                     type="string",
     *                     format="binary",
     *                     description="Image file up to 1024KB"
     *                 )
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Avatar changed",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="avatar_url", type="string", format="uri")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
     *     @OA\Response(response=409, ref="#/components/responses/EmailNotVerified"),
     *     @OA\Response(response=422, ref="#/components/responses/ValidationError"),
     *     @OA\Response(response=500, ref="#/components/responses/ServerError")
     * )
     */
    public function changeAvatar(Request $request)
    {
        $validated = $request->validate([
            'avatar' => ['required', 'image', 'max:1024'],
        ]);

        try {
            $user = $request->user();

            if ($user->avatar_path) {
                \Storage::delete($user->avatar_path);
            }

            $upload = $validated['avatar'];
            $image = Image::read($upload)->scale(width: 300)
                ->encodeByExtension($upload->getClientOriginalExtension(), quality: 70);

            $uploadPath = Helper::makePath(
                app()->environment() === 'production' ? 'avatars' : 'temp',
                \Str::random(40).'.'.$upload->getClientOriginalExtension()
            );

            $result = \Storage::put(
                $uploadPath,
                $image,
            );

            if (! $result) {
                return response()->json([
                    'message' => 'Đã có lỗi xảy ra khi cập nhật ảnh đại diện',
                ], 500);
            }

            $user->avatar_path = $uploadPath;
            $user->save();

            return response()->json([
                'avatar_url' => \Storage::url($uploadPath),
            ]);
        } catch (\Exception $e) {
            \Log::error($e->getMessage());

            return response()->json([
                'message' => 'Đã có lỗi xảy ra khi cập nhật ảnh đại diện',
            ], 500);
        }
    }
}
