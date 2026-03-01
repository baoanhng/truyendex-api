<?php

namespace App\Http\Controllers\Auth;

use App\Helper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Traits\Socialite\Google;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use OpenApi\Annotations as OA;
use Socialite;

class AuthenticatedSessionController extends Controller
{
    use Google;

    /**
     * Authenticate user and create session.
     *
     * @OA\Post(
     *     path="/login",
     *     operationId="authLogin",
     *     tags={"Auth"},
     *     summary="Login",
     *     description="Authenticates user credentials and regenerates session.",
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"email", "password", "cf-turnstile-response"},
     *
     *             @OA\Property(property="email", type="string", format="email", example="user@gmail.com"),
     *             @OA\Property(property="password", type="string", format="password"),
     *             @OA\Property(property="remember", type="boolean", example=true),
     *             @OA\Property(property="cf-turnstile-response", type="string", example="token-from-turnstile")
     *         )
     *     ),
     *
     *     @OA\Response(response=204, description="Login successful"),
     *     @OA\Response(response=422, ref="#/components/responses/ValidationError"),
     *     @OA\Response(response=429, ref="#/components/responses/TooManyRequests"),
     *     @OA\Response(response=500, ref="#/components/responses/ServerError")
     * )
     */
    public function store(LoginRequest $request): Response
    {
        $request->authenticate();

        $request->session()->regenerate();

        return response()->noContent();
    }

    /**
     * Logout authenticated user.
     *
     * @OA\Post(
     *     path="/logout",
     *     operationId="authLogout",
     *     tags={"Auth"},
     *     summary="Logout",
     *     description="Logs out the currently authenticated session.",
     *     security={{"SessionCookieAuth":{}}},
     *
     *     @OA\Response(response=204, description="Logout successful"),
     *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
     *     @OA\Response(response=500, ref="#/components/responses/ServerError")
     * )
     */
    public function destroy(Request $request): Response
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return response()->noContent();
    }

    /**
     * Redirect to social provider.
     *
     * @OA\Get(
     *     path="/sso/{provider}/redirect",
     *     operationId="authSocialRedirect",
     *     tags={"Auth"},
     *     summary="Redirect to SSO provider",
     *     description="Starts social login flow for supported provider.",
     *
     *     @OA\Parameter(
     *         name="provider",
     *         in="path",
     *         required=true,
     *         description="Social auth provider",
     *
     *         @OA\Schema(type="string", enum={"google"})
     *     ),
     *
     *     @OA\Response(response=302, description="Redirect to provider login page"),
     *     @OA\Response(response=400, description="Invalid provider"),
     *     @OA\Response(response=500, ref="#/components/responses/ServerError")
     * )
     */
    public function socialiteRedirect(string $provider)
    {
        Helper::verifySocialiteProvider($provider);

        return Socialite::driver($provider)->redirect();
    }

    /**
     * Handle social provider callback.
     *
     * @OA\Get(
     *     path="/sso/{provider}/callback",
     *     operationId="authSocialCallback",
     *     tags={"Auth"},
     *     summary="Handle SSO callback",
     *     description="Processes social login callback and redirects to frontend.",
     *
     *     @OA\Parameter(
     *         name="provider",
     *         in="path",
     *         required=true,
     *         description="Social auth provider",
     *
     *         @OA\Schema(type="string", enum={"google"})
     *     ),
     *
     *     @OA\Response(response=302, description="Redirect to frontend after callback"),
     *     @OA\Response(response=400, description="Invalid provider"),
     *     @OA\Response(response=500, ref="#/components/responses/ServerError")
     * )
     */
    public function socialiteCallback(string $provider)
    {
        Helper::verifySocialiteProvider($provider);

        $this->googleCallback();

        return redirect()->away(config('app.frontend_url').'/nettrom');
    }
}
