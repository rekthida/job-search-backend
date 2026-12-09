<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\SavedJob;
use Illuminate\Http\Request;

class SavedJobController extends Controller
{
    // 1. Save a job
    public function store(Request $request)
    {
        $validated = $request->validate([
            'job_id' => 'required|exists:jobs,id',
        ]);

        $user = $request->user();

        // Check if job is already saved
        $existing = SavedJob::where('user_id', $user->id)
            ->where('job_id', $validated['job_id'])
            ->first();

        if ($existing) {
            return response()->json([
                'message' => 'You have already saved this job.',
            ], 409);
        }

        $savedJob = SavedJob::create([
            'user_id' => $user->id,
            'job_id' => $validated['job_id'],
        ]);

        return response()->json([
            'message' => 'Job saved successfully.',
            'data' => $savedJob->load('job'),
        ], 201);
    }

    // 2. Get all saved jobs
    public function index(Request $request)
    {
        $savedJobs = SavedJob::where('user_id', $request->user()->id)
            ->with([
                'job.company',
                'job.category'
            ])
            ->latest()
            ->paginate(10);

        return response()->json([
            'message' => 'Saved jobs retrieved successfully.',
            'data' => $savedJobs,
        ]);
    }
    // 3. View saved job details
    public function show(Request $request, $id)
    {
        $savedJob = SavedJob::where('user_id', $request->user()->id)
            ->with('job')
            ->findOrFail($id);

        return response()->json([
            'message' => 'Saved job details retrieved successfully.',
            'data' => $savedJob,
        ]);
    }

    // 4. Remove saved job
    public function destroy(Request $request, $id)
    {
        $savedJob = SavedJob::where('user_id', $request->user()->id)
            ->findOrFail($id);

        $savedJob->delete();

        return response()->json([
            'message' => 'Job removed from saved jobs successfully.',
        ]);
    }

    // 5. Check whether a job is saved
    public function check(Request $request, $jobId)
    {
        $savedJob = SavedJob::where('user_id', $request->user()->id)
            ->where('job_id', $jobId)
            ->first();

        return response()->json([
            'job_id' => (int) $jobId,
            'is_saved' => $savedJob !== null,
            'saved_job_id' => $savedJob?->id,
        ]);
    }

    // 1. Get all saved jobs
    public function adminIndex()
    {
        $savedJobs = SavedJob::with([
            'user',
            'job.company',
            'job.category'
        ])
            ->latest()
            ->paginate(15);

        return response()->json([
            'message' => 'All saved jobs retrieved successfully.',
            'data' => $savedJobs
        ]);
    }

    // 2. Get saved job details
    public function adminShow($id)
    {
        $savedJob = SavedJob::with([
            'user',
            'job.company',
            'job.category'
        ])->findOrFail($id);

        return response()->json([
            'message' => 'Saved job details retrieved successfully.',
            'data' => $savedJob
        ]);
    }
}
