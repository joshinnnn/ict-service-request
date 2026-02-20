<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'division' => 'required|string',
        ]);

        // Check if user with same first name and last name already exists
        $existingUser = User::where('first_name', $validated['first_name'])
            ->where('last_name', $validated['last_name'])
            ->first();

        if ($existingUser) {
            throw ValidationException::withMessages([
                'first_name' => ['A user with this first name and last name already exists. Please login instead.'],
            ]);
        }

        $user = User::create([
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role_id' => 3, // Default to 'user' role
            'division' => $validated['division'],
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'user' => $user->load('role'),
            'token' => $token,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'nullable|string', // Password optional; required for non-User roles
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (!$user->is_active) {
            throw ValidationException::withMessages([
                'email' => ['Your account has been deactivated. Please contact the administrator.'],
            ]);
        }

        // For User role (role_id = 3), password is optional
        if ($user->isUser()) {
            // User role: password is optional; use passwordless login if not provided
            if (!$request->filled('password')) {
                $token = $user->createToken('auth_token')->plainTextToken;
                return response()->json([
                    'user' => $user->load('role'),
                    'token' => $token,
                ]);
            }
            // If password provided, validate it
            if (!Hash::check($request->password, $user->password)) {
                throw ValidationException::withMessages([
                    'email' => ['The provided credentials are incorrect.'],
                ]);
            }
        } else {
            // Admin and IT Personnel: password is required
            if (!$request->filled('password')) {
                throw ValidationException::withMessages([
                    'password' => ['Password is required for this account.'],
                ]);
            }
            if (!Hash::check($request->password, $user->password)) {
                throw ValidationException::withMessages([
                    'email' => ['The provided credentials are incorrect.'],
                ]);
            }
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'user' => $user->load('role'),
            'token' => $token,
        ]);
    }

    public function passwordlessLogin(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            throw ValidationException::withMessages([
                'email' => ['No user found with this email.'],
            ]);
        }

        // Only allow passwordless login for regular users (role_id = 3) and active accounts
        if (!$user->isUser() || !$user->is_active) {
            throw ValidationException::withMessages([
                'email' => ['Passwordless login is not allowed for this account.'],
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'user' => $user->load('role'),
            'token' => $token,
        ]);
    }

    /**
     * Check email for adaptive login UI.
     * Returns { exists: bool, role: string|null, is_active: bool|null }
     */
    public function checkEmail(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', $request->email)->with('role')->first();

        if (!$user) {
            return response()->json([
                'exists' => false,
                'role' => null,
                'is_active' => null,
            ]);
        }

        $roleName = $user->role ? $user->role->name : null;
        
        return response()->json([
            'exists' => true,
            'role' => $roleName,
            'is_active' => (bool) $user->is_active,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $request->user()->load('role'),
        ]);
    }
}
