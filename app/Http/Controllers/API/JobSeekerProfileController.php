<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\JobSeekerProfile;
use Illuminate\Http\Request;

class JobSeekerProfileController extends Controller
{
    // 1. Get all job seeker profiles
    public function index()
    {
        $profiles = JobSeekerProfile::with('user')
            ->latest()
            ->paginate(10);

        return response()->json([
            'success' => true,
            'message' => 'Job seeker profiles retrieved successfully.',
            'data' => $profiles
        ], 200);
    }

    // 2. Get one profile
    public function show(JobSeekerProfile $profile)
    {
        return response()->json([
            'success' => true,
            'message' => 'Profile retrieved successfully.',
            'data' => $profile->load('user')
        ], 200);
    }

    // 3. Create profile
    public function store(Request $request)
    {
        $validated = $request->validate([
            'address' => 'nullable|string|max:255',
            'date_of_birth' => 'nullable|date|before:today',
            'gender' => 'nullable|string|max:20',
            'bio' => 'nullable|string',
            'education' => 'nullable|string|max:255',
            'experience_years' => 'nullable|integer|min:0',
        ]);

        // Automatically get authenticated user ID
        $validated['user_id'] = auth()->id();

        // Prevent duplicate profiles
        if (JobSeekerProfile::where('user_id', auth()->id())->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'You already have a job seeker profile.'
            ], 409);
        }

        $profile = JobSeekerProfile::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Job seeker profile created successfully.',
            'data' => $profile
        ], 201);
    }

    // 4. Update profile
    public function update(Request $request, JobSeekerProfile $profile)
    {
        // Only the profile owner can update it
        if ($profile->user_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized to update this profile.'
            ], 403);
        }

        $validated = $request->validate([
            'address' => 'sometimes|nullable|string|max:255',
            'date_of_birth' => 'sometimes|nullable|date|before:today',
            'gender' => 'sometimes|nullable|string|max:20',
            'bio' => 'sometimes|nullable|string',
            'education' => 'sometimes|nullable|string|max:255',
            'experience_years' => 'sometimes|nullable|integer|min:0',
        ]);

        $profile->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Job seeker profile updated successfully.',
            'data' => $profile
        ], 200);
    }

    // 5. Delete profile
    public function destroy(JobSeekerProfile $profile)
    {
        // Only the profile owner can delete it
        if ($profile->user_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized to delete this profile.'
            ], 403);
        }

        $profile->delete();

        return response()->json([
            'success' => true,
            'message' => 'Job seeker profile deleted successfully.'
        ], 200);
    }
}