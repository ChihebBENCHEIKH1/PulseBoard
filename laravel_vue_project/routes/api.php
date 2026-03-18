<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\WorkflowController;
use App\Http\Controllers\Api\WorkflowEdgeController;
use App\Http\Controllers\Api\WorkflowNodeController;
use App\Http\Controllers\Api\WebhookController;
use App\Http\Controllers\Api\WorkflowRunController;
use Illuminate\Support\Facades\Route;

// Public webhook endpoint — rate limited, no auth required
Route::match(['GET', 'POST', 'PUT'], 'webhooks/{workflowId}/{token}', [WebhookController::class, 'handle'])
    ->middleware('throttle:60,1');

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
    });
});

Route::middleware('auth:sanctum')->group(function () {
    // Node catalog
    Route::get('node-catalog', [WorkflowController::class, 'catalog']);

    // Dashboard stats
    Route::get('stats', [WorkflowRunController::class, 'stats']);

    // Workflows
    Route::apiResource('workflows', WorkflowController::class);
    Route::post('workflows/{workflow}/duplicate', [WorkflowController::class, 'duplicate']);
    Route::get('workflows/{workflow}/export', [WorkflowController::class, 'export']);
    Route::post('workflows/import', [WorkflowController::class, 'import']);
    Route::post('workflows/{workflow}/trigger', [WorkflowController::class, 'trigger']);

    // Workflow nodes
    Route::post('workflows/{workflow}/nodes', [WorkflowNodeController::class, 'store']);
    Route::put('workflows/{workflow}/nodes/{node}', [WorkflowNodeController::class, 'update']);
    Route::delete('workflows/{workflow}/nodes/{node}', [WorkflowNodeController::class, 'destroy']);

    // Workflow edges
    Route::post('workflows/{workflow}/edges', [WorkflowEdgeController::class, 'store']);
    Route::delete('workflows/{workflow}/edges/{edge}', [WorkflowEdgeController::class, 'destroy']);

    // Workflow runs
    Route::get('workflows/{workflow}/runs', [WorkflowRunController::class, 'index']);
    Route::get('workflows/{workflow}/runs/{run}', [WorkflowRunController::class, 'show']);
    Route::post('workflows/{workflow}/runs/{run}/retry', [WorkflowRunController::class, 'retry']);
    Route::post('workflows/{workflow}/runs/{run}/cancel', [WorkflowRunController::class, 'cancel']);
});
