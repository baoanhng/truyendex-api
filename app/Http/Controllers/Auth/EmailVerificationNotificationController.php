<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use OpenApi\Annotations as OA;

class EmailVerificationNotificationController extends Controller
{
    /**
     * Resend email verification notification.
     *
     * @OA\Post(
     *     path="/email/verification-notification",
     *     operationId="authSendVerificationNotification",
     *     tags={"Auth"},
     *     summary="Resend verification email",
     *     description="Sends a new email verification notification for authenticated user.",
     *     security={{"SessionCookieAuth":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"cf-turnstile-response"},
     *
     *             @OA\Property(property="cf-turnstile-response", type="string", example="token-from-turnstile")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Verification notification sent",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="status", type="string", example="verification-link-sent")
     *         )
     *     ),
     *
     *     @OA\Response(response=302, description="Redirect when email already verified"),
     *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
     *     @OA\Response(response=422, ref="#/components/responses/ValidationError"),
     *     @OA\Response(response=429, ref="#/components/responses/TooManyRequests"),
     *     @OA\Response(response=500, ref="#/components/responses/ServerError")
     * )
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'cf-turnstile-response' => ['required', Rule::turnstile()],
        ]);

        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended('/');
        }

        $request->user()->sendEmailVerificationNotification();

        return response()->json(['status' => 'verification-link-sent']);
    }
}
