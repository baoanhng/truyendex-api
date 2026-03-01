<?php

namespace App\OpenApi;

use OpenApi\Annotations as OA;

/**
 * @OA\Info(
 *     title="Truyendex API",
 *     version="1.0.0",
 *     description="API documentation for public, authenticated, and account endpoints."
 * )
 *
 * @OA\Server(
 *     url=L5_SWAGGER_CONST_HOST,
 *     description="Application base URL"
 * )
 *
 * @OA\Tag(
 *     name="Auth",
 *     description="Authentication and account lifecycle operations"
 * )
 * @OA\Tag(
 *     name="User",
 *     description="Authenticated user profile and read-list operations"
 * )
 * @OA\Tag(
 *     name="Series",
 *     description="Series listing and follow operations"
 * )
 * @OA\Tag(
 *     name="Comment",
 *     description="Comment listing and management"
 * )
 * @OA\Tag(
 *     name="Discussion",
 *     description="Discussion forum operations"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="SessionCookieAuth",
 *     type="apiKey",
 *     in="cookie",
 *     name="laravel_session",
 *     description="Laravel session cookie for authenticated requests."
 * )
 *
 * @OA\Response(
 *     response="Unauthorized",
 *     description="Unauthenticated.",
 *
 *     @OA\JsonContent(ref="#/components/schemas/ErrorMessage")
 * )
 *
 * @OA\Response(
 *     response="Forbidden",
 *     description="Forbidden.",
 *
 *     @OA\JsonContent(ref="#/components/schemas/ErrorMessage")
 * )
 *
 * @OA\Response(
 *     response="EmailNotVerified",
 *     description="Authenticated but email is not verified.",
 *
 *     @OA\JsonContent(
 *         type="object",
 *
 *         @OA\Property(
 *             property="message",
 *             type="string",
 *             example="Your email address is not verified."
 *         )
 *     )
 * )
 *
 * @OA\Response(
 *     response="ValidationError",
 *     description="The given data was invalid.",
 *
 *     @OA\JsonContent(ref="#/components/schemas/ValidationError")
 * )
 *
 * @OA\Response(
 *     response="TooManyRequests",
 *     description="Too many requests.",
 *
 *     @OA\JsonContent(ref="#/components/schemas/ErrorMessage")
 * )
 *
 * @OA\Response(
 *     response="ServerError",
 *     description="Internal server error.",
 *
 *     @OA\JsonContent(ref="#/components/schemas/ErrorMessage")
 * )
 *
 * @OA\Schema(
 *     schema="ErrorMessage",
 *     type="object",
 *     required={"message"},
 *
 *     @OA\Property(property="message", type="string", example="Unauthenticated.")
 * )
 *
 * @OA\Schema(
 *     schema="ValidationError",
 *     type="object",
 *     required={"message", "errors"},
 *
 *     @OA\Property(property="message", type="string", example="The given data was invalid."),
 *     @OA\Property(
 *         property="errors",
 *         type="object",
 *
 *         @OA\AdditionalProperties(
 *             type="array",
 *
 *             @OA\Items(type="string")
 *         )
 *     )
 * )
 */
final class ApiSpec {}
