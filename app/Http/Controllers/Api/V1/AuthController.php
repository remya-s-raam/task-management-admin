<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService
    ) {}

    public function register(
        RegisterRequest $request
    ): JsonResponse {
        $user = $this->authService->register(
            $request->validated()
        );

        return ApiResponse::success(
            'Registration completed successfully.',
            new UserResource($user),
            201
        );
    }

    public function login(
        LoginRequest $request
    ): JsonResponse {
        $user = $this->authService->login(
            $request->validated(),
            $request
        );

        if ($user === null) {
            return ApiResponse::error(
                'Invalid email or password.',
                401
            );
        }

        return ApiResponse::success(
            'Login successful.',
            new UserResource($user)
        );
    }

    public function me(
        Request $request
    ): JsonResponse {
        return ApiResponse::success(
            'Authenticated user retrieved.',
            new UserResource($request->user())
        );
    }

    public function logout(
        Request $request
    ): JsonResponse {
        $this->authService->logout($request);

        return ApiResponse::success(
            'Logout successful.'
        );
    }
}