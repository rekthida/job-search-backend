<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Resume;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;


class ResumeController extends Controller
{
    // 1. Get all resumes of authenticated user
    public function index()
    {
        $resumes = Resume::where('user_id', auth()->id())
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Resumes retrieved successfully.',
            'data' => $resumes
        ], 200);
    }

    // 2. Get one resume
    public function show($id)
    {
        $resume = Resume::where('user_id', auth()->id())
            ->find($id);

        if (!$resume) {
            return response()->json([
                'success' => false,
                'message' => 'Resume not found.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Resume retrieved successfully.',
            'data' => $resume
        ], 200);
    }


    public function store(Request $request)
    {
        $validated = $request->validate([
            'file' => 'required|file|mimes:pdf,doc,docx|max:5120',
            'is_default' => 'nullable|boolean',
        ]);

        $userId = auth()->id();

        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.'
            ], 401);
        }

        $isFirstResume = !Resume::where('user_id', $userId)->exists();

        $isDefault = $isFirstResume ||
            ($validated['is_default'] ?? false);

        $file = $request->file('file');

        $filePath = $file->store('resumes', 'public');

        if (!$filePath) {
            return response()->json([
                'success' => false,
                'message' => 'Resume upload failed.'
            ], 500);
        }

        try {
            $resume = DB::transaction(function () use (
                $userId,
                $file,
                $filePath,
                $isDefault
            ) {
                if ($isDefault) {
                    Resume::where('user_id', $userId)
                        ->update(['is_default' => false]);
                }

                return Resume::create([
                    'user_id' => $userId,
                    'file_path' => $filePath,
                    'file_name' => $file->getClientOriginalName(),
                    'is_default' => $isDefault,
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Resume uploaded successfully.',
                'data' => $resume
            ], 201);
        } catch (\Exception $e) {

            Storage::disk('public')->delete($filePath);

            return response()->json([
                'success' => false,
                'message' => 'Failed to save resume.'
            ], 500);
        }
    }


    // 4. Update resume
    public function update(Request $request, $id)
    {
        $resume = Resume::where('user_id', auth()->id())
            ->find($id);

        if (!$resume) {
            return response()->json([
                'success' => false,
                'message' => 'Resume not found.'
            ], 404);
        }

        $validated = $request->validate([
            'file' => 'nullable|file|mimes:pdf,doc,docx|max:5120',
            'file_name' => 'sometimes|nullable|string|max:255',
            'is_default' => 'sometimes|boolean',
        ]);

        // Replace resume file if a new file is uploaded
        if ($request->hasFile('file')) {
            $oldPath = $resume->file_path;

            $newFile = $request->file('file');
            $newPath = $newFile->store('resumes', 'public');

            if (!$newPath) {
                return response()->json([
                    'success' => false,
                    'message' => 'Resume replacement failed.'
                ], 500);
            }

            $resume->file_path = $newPath;
            $resume->file_name = $newFile->getClientOriginalName();

            Storage::disk('public')->delete($oldPath);
        }

        if (array_key_exists('file_name', $validated)) {
            $resume->file_name = $validated['file_name'];
        }

        if (isset($validated['is_default']) && $validated['is_default']) {
            Resume::where('user_id', auth()->id())
                ->where('id', '!=', $resume->id)
                ->update(['is_default' => false]);
        }

        if (array_key_exists('is_default', $validated)) {
            $resume->is_default = $validated['is_default'];
        }

        $resume->save();

        return response()->json([
            'success' => true,
            'message' => 'Resume updated successfully.',
            'data' => $resume
        ], 200);
    }

    // 5. Delete resume
    public function destroy($id)
    {
        $resume = Resume::where('user_id', auth()->id())
            ->find($id);

        if (!$resume) {
            return response()->json([
                'success' => false,
                'message' => 'Resume not found.'
            ], 404);
        }

        Storage::disk('public')->delete($resume->file_path);

        $resume->delete();

        return response()->json([
            'success' => true,
            'message' => 'Resume deleted successfully.'
        ], 200);
    }

    // 6. Set default resume
    public function setDefault($id)
    {
        $resume = Resume::where('user_id', auth()->id())
            ->find($id);

        if (!$resume) {
            return response()->json([
                'success' => false,
                'message' => 'Resume not found.'
            ], 404);
        }

        DB::transaction(function () use ($resume) {
            Resume::where('user_id', auth()->id())
                ->update(['is_default' => false]);

            $resume->update(['is_default' => true]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Default resume updated successfully.',
            'data' => $resume->fresh()
        ], 200);
    }

    // 7. Get all resumes from all job seekers
    public function adminIndex()
    {
        $resumes = Resume::with('user')
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'All resumes retrieved successfully.',
            'data' => $resumes
        ], 200);
    }

    // 8. Get one resume (Admin)
    public function adminShow($id)
    {
        $resume = Resume::with('user')->find($id);

        if (!$resume) {
            return response()->json([
                'success' => false,
                'message' => 'Resume not found.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Resume details retrieved successfully.',
            'data' => $resume
        ], 200);
    }
    // Download resume (Admin)
    public function adminDownload($id)
    {
        $resume = Resume::find($id);

        if (!$resume) {
            return response()->json([
                'success' => false,
                'message' => 'Resume not found.'
            ], 404);
        }

        $filePath = storage_path('app/public/' . $resume->file_path);

        if (!file_exists($filePath)) {
            return response()->json([
                'success' => false,
                'message' => 'Resume file not found.'
            ], 404);
        }

        return response()->download(
            $filePath,
            $resume->file_name
        );
    }

    // 10. Delete resume (Admin)
    public function adminDestroy($id)
    {
        $resume = Resume::find($id);

        if (!$resume) {
            return response()->json([
                'success' => false,
                'message' => 'Resume not found.'
            ], 404);
        }

        Storage::disk('public')->delete($resume->file_path);

        $resume->delete();

        return response()->json([
            'success' => true,
            'message' => 'Resume deleted successfully.'
        ], 200);
    }
}
