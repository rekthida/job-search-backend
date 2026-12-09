<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Job;
use App\Models\Resume;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    // 1. Apply for a job
    public function store(Request $request)
    {
        $validated = $request->validate([
            'job_id' => 'required|exists:jobs,id',
            'resume_id' => 'nullable|exists:resumes,id',
            'cover_letter' => 'nullable|string',
        ]);

        $user = $request->user();

        // Check whether job is available
        // Check whether job exists
        $job = Job::findOrFail($validated['job_id']);

        // Check whether job is published
        if ($job->status !== 'published') {
            return response()->json([
                'message' => 'This job is no longer accepting applications.'
            ], 422);
        }

        // Check application deadline
        if ($job->deadline && now()->startOfDay()->gt($job->deadline)) {
            return response()->json([
                'message' => 'The application deadline has passed.'
            ], 422);
        }

        // Check duplicate application
        $existing = Application::where('user_id', $user->id)
            ->where('job_id', $job->id)
            ->exists();

        if ($existing) {
            return response()->json([
                'message' => 'You have already applied for this job.'
            ], 409);
        }

        // Check duplicate application
        $existing = Application::where('user_id', $user->id)
            ->where('job_id', $job->id)
            ->exists();

        if ($existing) {
            return response()->json([
                'message' => 'You have already applied for this job.'
            ], 409);
        }

        // Verify resume belongs to authenticated user
        if (!empty($validated['resume_id'])) {
            $resume = Resume::where('id', $validated['resume_id'])
                ->where('user_id', $user->id)
                ->first();

            if (!$resume) {
                return response()->json([
                    'message' => 'Invalid resume selected.'
                ], 403);
            }
        }

        $application = Application::create([
            'user_id' => $user->id,
            'job_id' => $job->id,
            'resume_id' => $validated['resume_id'] ?? null,
            'cover_letter' => $validated['cover_letter'] ?? null,
            'status' => 'pending',
            'applied_at' => now(),
        ]);

        return response()->json([
            'message' => 'Application submitted successfully.',
            'data' => $application->load(['job', 'resume'])
        ], 201);
    }

    // 2. Get my applications
    public function index(Request $request)
    {
        $applications = Application::where('user_id', $request->user()->id)
            ->with(['job', 'resume'])
            ->latest()
            ->paginate(10);

        return response()->json([
            'message' => 'Applications retrieved successfully.',
            'data' => $applications
        ]);
    }

    // 3. View my application details
    public function show(Request $request, $id)
    {
        $application = Application::where('user_id', $request->user()->id)
            ->with(['job', 'resume'])
            ->findOrFail($id);

        return response()->json([
            'data' => $application
        ]);
    }

    // 4. Withdraw application
    public function destroy(Request $request, $id)
    {
        $application = Application::where('user_id', $request->user()->id)
            ->findOrFail($id);

        if ($application->status !== 'pending') {
            return response()->json([
                'message' => 'Only pending applications can be withdrawn.'
            ], 422);
        }

        $application->delete();

        return response()->json([
            'message' => 'Application withdrawn successfully.'
        ]);
    }

    // 5. Get all applications
    public function adminIndex()
    {
        $applications = Application::with([
            'user',
            'job',
            'resume'
        ])->latest()->paginate(15);

        return response()->json([
            'message' => 'All applications retrieved successfully.',
            'data' => $applications
        ]);
    }

    // 6. View application details
    public function adminShow($id)
    {
        $application = Application::with([
            'user',
            'job',
            'resume'
        ])->findOrFail($id);

        return response()->json([
            'data' => $application
        ]);
    }

    // 7. Update application status
    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,reviewing,shortlisted,rejected,accepted',
        ]);

        $application = Application::findOrFail($id);

        $application->update([
            'status' => $validated['status']
        ]);

        return response()->json([
            'message' => 'Application status updated successfully.',
            'data' => $application
        ]);
    }
}
