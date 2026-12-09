<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // REGISTER
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'phone' => 'nullable|string|max:30',
        ]);

        $user = User::create([
            'role' => 'job_seeker',
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'phone' => $validated['phone'] ?? null,
            'status' => 'active',
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Registration successful',
            'data' => [
                'user' => $user,
                'token' => $token,
                'role' => $user->role,
            ],
        ], 201);
    }

    // LOGIN
    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $validated['email'])
            ->first();

        if (
            !$user ||
            !Hash::check($validated['password'], $user->password)
        ) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if ($user->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Your account is inactive.',
            ], 403);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'data' => [
                'user' => $user,
                'token' => $token,
                'role' => $user->role,
            ],
        ]);
    }

    // LOGOUT
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout successful',
        ]);
    }

    // GET AUTHENTICATED USER
    public function me(Request $request)
    {
        $user = $request->user()->load([
            'jobSeekerProfile',
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $user,
            ],
        ]);
    }

    // UPDATE PROFILE

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        // Validate common fields
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'phone' => 'sometimes|nullable|string|max:30',

            // Job seeker fields
            'address' => 'sometimes|nullable|string|max:255',
            'date_of_birth' => 'sometimes|nullable|date',
            'gender' => 'sometimes|nullable|string|max:20',
            'bio' => 'sometimes|nullable|string',
            'education' => 'sometimes|nullable|string|max:255',
            'experience_years' => 'sometimes|nullable|integer|min:0',
        ]);

        // 1. Update common user information
        $userData = array_intersect_key(
            $validated,
            array_flip(['name', 'phone'])
        );

        if (!empty($userData)) {
            $user->update($userData);
        }

        // 2. Update Job Seeker Profile
        if ($user->role === 'job_seeker') {

            $profileFields = [
                'address',
                'date_of_birth',
                'gender',
                'bio',
                'education',
                'experience_years',
            ];

            $profileData = array_intersect_key(
                $validated,
                array_flip($profileFields)
            );

            if (!empty($profileData)) {
                $user->jobSeekerProfile()->updateOrCreate(
                    ['user_id' => $user->id],
                    $profileData
                );
            }
        }

        // 3. Return updated user
        $user = $user->fresh();

        if ($user->role === 'job_seeker') {
            $user->load('jobSeekerProfile');
        }

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully',
            'data' => [
                'user' => $user,
            ],
        ]);
    }
}
