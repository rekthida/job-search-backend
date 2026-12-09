
<?php

use App\Http\Controllers\API\AdminDashboardController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\CategoryController;
use App\Http\Controllers\API\CompanyController;
use App\Http\Controllers\API\JobController;
use App\Http\Controllers\API\JobSeekerProfileController;
use App\Http\Controllers\API\ResumeController;
use App\Http\Controllers\API\ApplicationController;
use App\Http\Controllers\API\SavedJobController;


// PUBLIC ROUTES


// Authentication
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Public browsing
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/companies', [CompanyController::class, 'index']);
Route::get('/jobs', [JobController::class, 'index']);

// AUTHENTICATED ROUTES
Route::middleware('auth:sanctum')->group(function () {

    // Authentication
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Account profile
    Route::put('/profile', [AuthController::class, 'updateProfile']);

    // JOB SEEKER ROUTES
    Route::middleware('role:job_seeker')->prefix('job-seeker')
        ->name('job-seeker.')
        ->group(function () {

            // Job Seeker Profile
            Route::post('/profile', [JobSeekerProfileController::class, 'store'])->name('profile.store');
            Route::put('/profile/{profile}', [JobSeekerProfileController::class, 'update'])->name('profile.update');
            Route::delete('/profile/{profile}', [JobSeekerProfileController::class, 'destroy'])->name('profile.destroy');

            // Job Details
            Route::get('/jobs/{id}', [JobController::class, 'show'])->name('jobs.show');

            // Resume Management
            Route::get('/resumes', [ResumeController::class, 'index'])->name('resumes.index');
            Route::post('/resumes', [ResumeController::class, 'store'])->name('resumes.store');
            Route::get('/resumes/{id}', [ResumeController::class, 'show'])->name('resumes.show');
            Route::put('/resumes/{id}', [ResumeController::class, 'update'])->name('resumes.update');
            Route::delete('/resumes/{id}', [ResumeController::class, 'destroy'])->name('resumes.destroy');
            Route::patch('/resumes/{id}/default', [ResumeController::class, 'setDefault'])->name('resumes.default');

            // Applications
            Route::apiResource('applications', ApplicationController::class)->only(['index', 'store', 'show', 'destroy']);

            // Saved Jobs
            Route::apiResource('saved-jobs', SavedJobController::class)->only(['index', 'store', 'show', 'destroy']);
            Route::get('/saved-jobs/check/{jobId}', [SavedJobController::class, 'check'])->name('saved-jobs.check');
        });

    // ADMIN ROUTES

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {

        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Category Management
        Route::apiResource('categories', CategoryController::class);

        // Company Management
        Route::apiResource('companies', CompanyController::class);

        // Job Management
        Route::get('/jobs', [JobController::class, 'index']);
        Route::get('/jobs/{id}', [JobController::class, 'show']);
        Route::post('/jobs', [JobController::class, 'store'])->name('jobs.store');
        Route::put('/jobs/{id}', [JobController::class, 'update'])->name('jobs.update');
        Route::delete('/jobs/{id}', [JobController::class, 'destroy'])->name('jobs.destroy');

        // Job Seeker Profile Management
        Route::get('/job-seeker-profiles', [JobSeekerProfileController::class, 'index'])->name('job-seeker-profiles.index');
        Route::get('/job-seeker-profiles/{profile}', [JobSeekerProfileController::class, 'show'])->name('job-seeker-profiles.show');

        // Resume Management
        Route::get('/resumes', [ResumeController::class, 'adminIndex'])->name('resumes.index');
        Route::get('/resumes/{id}', [ResumeController::class, 'adminShow'])->name('resumes.show');
        Route::get('/resumes/{id}/download', [ResumeController::class, 'adminDownload'])->name('resumes.download');
        Route::delete('/resumes/{id}', [ResumeController::class, 'adminDestroy'])->name('resumes.destroy');

        // Application Management
        Route::get('/applications', [ApplicationController::class, 'adminIndex'])->name('applications.index');
        Route::get('/applications/{id}', [ApplicationController::class, 'adminShow'])->name('applications.show');
        Route::patch('/applications/{id}/status', [ApplicationController::class, 'updateStatus'])->name('applications.update-status');

        // Saved Jobs Management
        Route::get('/saved-jobs', [SavedJobController::class, 'adminIndex'])->name('saved-jobs.index');
        Route::get('/saved-jobs/{id}', [SavedJobController::class, 'adminShow'])->name('saved-jobs.show');
    });
});
