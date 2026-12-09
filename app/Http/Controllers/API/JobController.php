<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Job;
use Illuminate\Http\Request;

class JobController extends Controller
{
    // 1. Get all jobs

    public function index(Request $request)
    {
        $query = Job::with(['company', 'category']);

        // Only show published jobs to non-admin users
        if (auth()->user()?->role !== 'admin') {
            $query->where('status', 'published');
        }

        $jobs = $query
            ->when($request->category_id, function ($query, $categoryId) {
                $query->where('category_id', $categoryId);
            })
            ->latest()
            ->paginate(10);

        return response()->json([
            'success' => true,
            'message' => 'Jobs retrieved successfully',
            'data' => $jobs
        ], 200);
    }


    // 2. Get job by ID
    public function show($id)
    {
        $job = Job::with(['company', 'category'])
            ->find($id);

        if (!$job) {
            return response()->json([
                'success' => false,
                'message' => 'Job not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Job retrieved successfully',
            'data' => $job
        ], 200);
    }

    // 3. Create job
    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'category_id' => 'required|exists:categories,id',

            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'requirements' => 'nullable|string',
            'location' => 'nullable|string|max:255',

            'salary_min' => 'nullable|numeric|min:0',
            'salary_max' => 'nullable|numeric|min:0|gte:salary_min',

            'employment_type' => 'nullable|string|max:50',
            'deadline' => 'nullable|date|after_or_equal:today',

            'status' => 'nullable|in:draft,published,closed',
        ]);

        // Automatically get authenticated admin ID
        $validated['admin_id'] = auth()->id();

        $job = Job::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Job created successfully',
            'data' => $job
        ], 201);
    }

    // 4. Update job
    public function update(Request $request, $id)
    {
        $job = Job::find($id);

        if (!$job) {
            return response()->json([
                'success' => false,
                'message' => 'Job not found'
            ], 404);
        }

        $validated = $request->validate([
            'company_id' => 'sometimes|required|exists:companies,id',
            'category_id' => 'sometimes|required|exists:categories,id',

            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'requirements' => 'nullable|string',
            'location' => 'nullable|string|max:255',

            'salary_min' => 'nullable|numeric|min:0',
            'salary_max' => 'nullable|numeric|min:0|gte:salary_min',

            'employment_type' => 'nullable|string|max:50',
            'deadline' => 'nullable|date',
            'status' => 'sometimes|required|in:draft,published,closed',
        ]);

        $job->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Job updated successfully',
            'data' => $job
        ], 200);
    }

    // 5. Delete job
    public function destroy($id)
    {
        $job = Job::find($id);

        if (!$job) {
            return response()->json([
                'success' => false,
                'message' => 'Job not found'
            ], 404);
        }

        $job->delete();

        return response()->json([
            'success' => true,
            'message' => 'Job deleted successfully'
        ], 200);
    }
}
