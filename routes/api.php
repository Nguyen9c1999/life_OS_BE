<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChildController;
use App\Http\Controllers\DayRecordController;
use App\Http\Controllers\HabitController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ResourceController;
use App\Http\Controllers\WorkspaceController;
use App\Services\ResourceRegistry;
use App\Services\StatisticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/register', [AuthController::class, 'register'])->middleware('throttle:login');
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('auth/forgot-password', [AuthController::class, 'forgot'])->middleware('throttle:login');
    Route::post('auth/reset-password', [AuthController::class, 'reset'])->middleware('throttle:login');
    Route::middleware(['auth:sanctum', 'throttle:api', 'workspace.version'])->group(function () {
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout'])->withoutMiddleware('workspace.version');
        Route::get('workspace', [WorkspaceController::class, 'show']);
        Route::put('workspace', [WorkspaceController::class, 'update']);
        Route::get('profile', [ProfileController::class, 'show']);
        Route::patch('profile', [ProfileController::class, 'update']);
        Route::get('dashboard', function (Request $r, StatisticsService $s) {
            $d = $r->validate(['date' => 'sometimes|date_format:Y-m-d']);

            return response()->json(['data' => $s->dashboard($r->user(), $d['date'] ?? now($r->user()->profile->timezone)->toDateString())]);
        });
        Route::get('finance/summary', function (Request $r, StatisticsService $s) {
            $d = $r->validate(['month' => 'sometimes|date_format:Y-m']);

            return response()->json(['data' => $s->finance($r->user(), $d['month'] ?? now()->format('Y-m'))]);
        });
        Route::put('habits/{id}/checkins/{date}', [HabitController::class, 'checkin'])->whereUuid('id');
        foreach (['health-entries', 'journals'] as $resource) {
            Route::match(['GET', 'PUT', 'DELETE'], $resource.'/{date}', [DayRecordController::class, 'handle'])->where('date', '[0-9]{4}-[0-9]{2}-[0-9]{2}')->defaults('resource', $resource);
        }
        foreach (['goals' => 'milestones', 'courses' => 'lessons', 'savings-goals' => 'contributions'] as $resource => $child) {
            Route::get($resource.'/{parent}/'.$child, [ChildController::class, 'index'])->defaults('child', $child);
            Route::post($resource.'/{parent}/'.$child, [ChildController::class, 'store'])->defaults('child', $child);
            Route::patch($resource.'/{parent}/'.$child.'/{id}', [ChildController::class, 'update'])->defaults('child', $child);
            Route::delete($resource.'/{parent}/'.$child.'/{id}', [ChildController::class, 'destroy'])->defaults('child', $child);
        }
        Route::get('goals/{parent}/history', [ChildController::class, 'index'])->defaults('child', 'history');
        foreach (ResourceRegistry::MAP as $resource => $model) {
            Route::get($resource, [ResourceController::class, 'index'])->defaults('resource', $resource);
            Route::post($resource, [ResourceController::class, 'store'])->defaults('resource', $resource);
            Route::get($resource.'/{id}', [ResourceController::class, 'show'])->whereUuid('id')->defaults('resource', $resource);
            Route::patch($resource.'/{id}', [ResourceController::class, 'update'])->whereUuid('id')->defaults('resource', $resource);
            Route::delete($resource.'/{id}',[ResourceController::class, 'destroy'])->whereUuid('id')->defaults('resource',$resource);
        }
    });
});
