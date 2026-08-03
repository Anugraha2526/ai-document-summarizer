<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * REGISTER — POST /api/auth/register
     *
     * The RegisterRequest runs its validation rules BEFORE this method is
     * called. If validation fails, Laravel returns a 422 automatically.
     * We never reach this code with invalid data.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        // User::create() mass-assigns the validated fields.
        // 'password' is auto-hashed because of the 'hashed' cast in User model —
        // no need to call Hash::make() manually.
        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => $request->password,
            // role is not set here — it defaults to 'user' at the database level
        ]);

        // createToken() is provided by the HasApiTokens (Sanctum) trait.
        // 'api-token' is just a human-readable token name stored in personal_access_tokens.
        // plainTextToken is the raw string the client must store and send in future requests.
        $token = $user->createToken('api-token')->plainTextToken;

        // 201 Created — standard HTTP status for a successful resource creation.
        return response()->json([
            'message' => 'Account created successfully.',
            'user'    => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
                'role'  => $user->role,
            ],
            'token' => $token,
        ], 201);
    }

    /**
     * LOGIN — POST /api/auth/login
     *
     * LoginRequest ensures email and password are present before we get here.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        // Auth::attempt() checks the email/password combo against the database.
        // It automatically handles password hash comparison using bcrypt.
        // Returns true on success, false on failure.
        if (! Auth::attempt($request->only('email', 'password'))) {
            // 401 Unauthorized — credentials are wrong.
            return response()->json([
                'message' => 'Invalid credentials.',
            ], 401);
        }

        // Auth::user() gives us the authenticated user after a successful attempt.
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Delete all previous tokens for this user so only one active session exists.
        // This is optional but good practice for API security.
        $user->tokens()->delete();

        $token = $user->createToken('api-token')->plainTextToken;

        // 200 OK — successful login.
        return response()->json([
            'message' => 'Login successful.',
            'user'    => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
                'role'  => $user->role,
            ],
            'token' => $token,
        ], 200);
    }

    /**
     * LOGOUT — POST /api/auth/logout
     *
     * Only accessible to authenticated users (protected by auth:sanctum middleware
     * in the route definition).
     * Deletes the current token so it can no longer be used.
     */
    public function logout(): JsonResponse
    {
        // currentAccessToken() is the token that was used to authenticate this request.
        // delete() invalidates it — the client must log in again to get a new token.
        Auth::user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully.',
        ], 200);
    }
}
