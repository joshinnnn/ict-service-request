<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::with('role');

        // Filter by role (only if value is not empty)
        if ($request->filled('role_id')) {
            $query->where('role_id', $request->role_id);
        }

        // Filter by status (only if value is not empty)
        if ($request->filled('is_active')) {
            $query->where('is_active', $request->is_active);
        }

        // Search functionality (only if value is not empty)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->latest()->paginate($request->per_page ?? 15);

        return response()->json($users);
    }

    public function store(Request $request): JsonResponse
    {
        // Determine password requirement based on role
        $isUserRole = $request->input('role_id') == 3; // User role ID
        
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => $isUserRole ? 'nullable|string|min:8' : 'required|string|min:8',
            'role_id' => 'required|exists:roles,id',
            'division' => 'nullable|string',
            'is_active' => 'sometimes|boolean',
        ]);

        // If no password provided for User role, generate a temporary placeholder
        $password = $validated['password'] ?? bin2hex(random_bytes(8));

        $user = User::create([
            ...$validated,
            'password' => Hash::make($password),
        ]);

        return response()->json([
            'message' => 'User created successfully',
            'data' => $user->load('role'),
        ], 201);
    }

    public function show(string $id): JsonResponse
    {
        $user = User::with(['role', 'serviceRequests', 'assignedRequests'])
            ->findOrFail($id);

        return response()->json($user);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'first_name' => 'sometimes|string|max:255',
            'last_name' => 'sometimes|string|max:255',
            'email' => 'sometimes|string|email|max:255|unique:users,email,' . $id,
            'password' => 'sometimes|string|min:8',
            'role_id' => 'sometimes|exists:roles,id',
            'division' => 'sometimes|nullable|string',
            'is_active' => 'sometimes|boolean',
        ]);

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $user->update($validated);

        return response()->json([
            'message' => 'User updated successfully',
            'data' => $user->load('role'),
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        $user = User::findOrFail($id);

        // Prevent deleting yourself
        if ($user->id === auth()->id()) {
            return response()->json([
                'message' => 'You cannot delete your own account',
            ], 403);
        }

        $user->delete();

        return response()->json([
            'message' => 'User deleted successfully',
        ]);
    }

    public function getITPersonnel(): JsonResponse
    {
        $itPersonnel = User::where('role_id', 2) // IT Personnel role
            ->where('is_active', true)
            ->select('id', 'first_name', 'last_name', 'email')
            ->get();

        return response()->json($itPersonnel);
    }
}
