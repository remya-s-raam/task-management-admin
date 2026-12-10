<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(
        Request $request
    ): JsonResponse {
        $validated = $request->validate([
            'per_page' => [
                'sometimes',
                'integer',
                'min:1',
                'max:100',
            ],
            'page' => [
                'sometimes',
                'integer',
                'min:1',
            ],
        ]);

        $users = User::query()
            ->where('role', UserRole::USER->value)
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(
                (int) ($validated['per_page'] ?? 15)
            );

        return ApiResponse::success(
            'Users retrieved successfully.',
            [
                'items' => UserResource::collection(
                    $users->getCollection()
                )->resolve($request),

                'pagination' => [
                    'current_page' => $users->currentPage(),
                    'per_page' => $users->perPage(),
                    'total' => $users->total(),
                    'last_page' => $users->lastPage(),
                ],
            ]
        );
    }
}