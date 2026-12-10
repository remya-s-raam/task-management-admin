<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ProjectController;
use App\Http\Controllers\Api\V1\TaskController;
use App\Http\Controllers\Api\V1\UserController;
use App\Support\ApiResponse;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Public Routes
    |--------------------------------------------------------------------------
    */

    Route::get('/health', function () {
        return ApiResponse::success(
            'Task Management API is running.',
            ['version' => '1.0.0']
        );
    });

    /*
    |--------------------------------------------------------------------------
    | Authenticated Routes
    |--------------------------------------------------------------------------
    */

    Route::middleware('auth:sanctum')
        ->group(function () {

            Route::get(
                '/auth/me',
                [AuthController::class, 'me']
            );

            // Project read routes

            Route::get(
                '/projects',
                [ProjectController::class, 'index']
            );

            Route::get(
                '/projects/{project}',
                [ProjectController::class, 'show']
            )->whereNumber('project');

            // Task read routes

            Route::get(
                '/tasks',
                [TaskController::class, 'index']
            );

            Route::get(
                '/tasks/{task}',
                [TaskController::class, 'show']
            )->whereNumber('task');

            Route::get(
                '/projects/{project}/tasks',
                [TaskController::class, 'projectTasks']
            )->whereNumber('project');

            // Task status update

            Route::patch(
                '/tasks/{task}/status',
                [TaskController::class, 'updateStatus']
            )->whereNumber('task');

            /*
            |--------------------------------------------------------------------------
            | Admin Only Routes
            |--------------------------------------------------------------------------
            */

            Route::middleware('role:ADMIN')
                ->group(function () {

                    Route::get(
                        '/users',
                        [UserController::class, 'index']
                    );

                    // Project management

                    Route::post(
                        '/projects',
                        [ProjectController::class, 'store']
                    );

                    Route::patch(
                        '/projects/{project}',
                        [ProjectController::class, 'update']
                    )->whereNumber('project');

                    Route::delete(
                        '/projects/{project}',
                        [ProjectController::class, 'destroy']
                    )->whereNumber('project');

                    // Task management

                    Route::post(
                        '/projects/{project}/tasks',
                        [TaskController::class, 'store']
                    )->whereNumber('project');

                    Route::patch(
                        '/tasks/{task}',
                        [TaskController::class, 'update']
                    )->whereNumber('task');

                    Route::patch(
                        '/tasks/{task}/close',
                        [TaskController::class, 'close']
                    )->whereNumber('task');
                });
        });
});