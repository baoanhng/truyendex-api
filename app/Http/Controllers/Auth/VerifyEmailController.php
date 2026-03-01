<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use OpenApi\Annotations as OA;

class VerifyEmailController extends Controller
{
    /**
     * Verify authenticated user's email from signed link.
     *
     * @OA\Get(
     *     path="/verify-email/{id}/{hash}",
     *     operationId="authVerifyEmail",
     *     tags={"Auth"},
     *     summary="Verify email",
     *     description="Marks authenticated user's email as verified and redirects to login page with verification status.",
     *     security={{"SessionCookieAuth":{}}},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="User id",
     *
     *         @OA\Schema(type="integer", minimum=1)
     *     ),
     *
     *     @OA\Parameter(
     *         name="hash",
     *         in="path",
     *         required=true,
     *         description="Email verification hash",
     *
     *         @OA\Schema(type="string")
     *     ),
     *
     *     @OA\Response(response=302, description="Redirect after verification"),
     *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
     *     @OA\Response(response=403, ref="#/components/responses/Forbidden"),
     *     @OA\Response(response=429, ref="#/components/responses/TooManyRequests"),
     *     @OA\Response(response=500, ref="#/components/responses/ServerError")
     * )
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(
                $this->getCurrentHostAndScheme().'/dang-nhap?verified=true'
            );
        }

        if ($request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
        }

        return redirect()->intended(
            $this->getCurrentHostAndScheme().'/dang-nhap?verified=true'
        );
    }
}
