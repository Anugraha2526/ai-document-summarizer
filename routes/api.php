<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| All routes here are automatically prefixed with /api by Laravel.
| So Route::post('/auth/register') maps to POST /api/auth/register.
|
*/

// ── Public auth routes (no token required) ────────────────────────────────
Route::prefix('auth')->group(function () {
    // POST /api/auth/register → creates an account, returns token
    Route::post('/register', [AuthController::class, 'register']);

    // POST /api/auth/login → validates credentials, returns token
    Route::post('/login', [AuthController::class, 'login']);
});

// ── Protected auth routes (Bearer token required) ─────────────────────────
// auth:sanctum middleware reads the Authorization: Bearer <token> header,
// looks up the token in personal_access_tokens, and injects the User.
// Any request without a valid token gets a 401 Unauthenticated response.
Route::middleware('auth:sanctum')->group(function () {
    // POST /api/auth/logout → deletes the current token
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Document routes will be added in Commit 7
});
