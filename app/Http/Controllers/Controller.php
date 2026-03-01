<?php

namespace App\Http\Controllers;

use OpenApi\Annotations as OA;

/**
 * @OA\Info(
 *     title="Truyendex API",
 *     version="1.0.0"
 * )
 * @OA\Server(
 *     url=L5_SWAGGER_CONST_HOST,
 *     description="Truyendex API Server"
 * )
 */
abstract class Controller
{
    /**
     *
     * @return string
     */
    public function getCurrentHostAndScheme()
    {
        return request()->getScheme() . '://' . ltrim(str_replace('api', '', request()->getHost()), '.');
    }
}
