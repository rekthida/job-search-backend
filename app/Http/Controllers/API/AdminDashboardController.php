<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Category;
use App\Models\Company;
use App\Models\Job;
use App\Models\JobSeekerProfile;
use App\Models\SavedJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    public function index()
    {
        // Basic statistics
        $totalJobSeekers = JobSeekerProfile::count();
        $totalCompanies = Company::count();
        $totalJobs = Job::count();
        $totalApplications = Application::count();

        $pendingApplications = Application::where(
            'status',
            'pending'
        )->count();

        $activeJobs = Job::where(
            'status',
            'published'
        )->count();

        $totalSavedJobs = SavedJob::count();

        // Last 6 months
        $months = collect(range(5, 0))
            ->map(function ($offset) {
                $date = now()->startOfMonth()->subMonths($offset);

                return [
                    'key' => $date->format('Y-m'),
                    'label' => $date->format('M'),
                    'applications' => Application::whereYear(
                        'created_at',
                        $date->year
                    )->whereMonth(
                        'created_at',
                        $date->month
                    )->count(),
                    'job_seekers' => JobSeekerProfile::whereYear(
                        'created_at',
                        $date->year
                    )->whereMonth(
                        'created_at',
                        $date->month
                    )->count(),
                ];
            })->values();

        // Jobs by category
        $jobsByCategory = Category::query()
            ->withCount('jobs')
            ->orderByDesc('jobs_count')
            ->take(6)
            ->get()
            ->map(fn ($category) => [
                'name' => $category->name,
                'total' => $category->jobs_count,
            ]);

        // Application status distribution
        $applicationStatuses = Application::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->get()
            ->map(fn ($item) => [
                'status' => $item->status,
                'total' => $item->total,
            ]);

        // Recent applications
        $recentApplications = Application::with([
            'user',
            'job.company',
        ])
            ->latest()
            ->take(6)
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Dashboard statistics retrieved successfully.',

            'data' => [
                'statistics' => [
                    'total_job_seekers' => $totalJobSeekers,
                    'total_companies' => $totalCompanies,
                    'total_jobs' => $totalJobs,
                    'total_applications' => $totalApplications,
                    'pending_applications' => $pendingApplications,
                    'active_jobs' => $activeJobs,
                    'total_saved_jobs' => $totalSavedJobs,
                ],

                'monthly_trends' => $months,
                'jobs_by_category' => $jobsByCategory,
                'application_statuses' => $applicationStatuses,
                'recent_applications' => $recentApplications,
            ],
        ]);
    }
}