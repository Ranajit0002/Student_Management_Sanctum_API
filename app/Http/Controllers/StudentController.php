<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $query = Student::query();

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('course', 'like', "%{$search}%");
            });
        }

        if ($request->has('course')) {
            $query->where('course', $request->course);
        }
        if ($request->has('gender')) {
            $query->where('gender', $request->gender);
        }
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('sort')) {
            if ($request->sort === 'name') {
                $query->orderBy('name', 'asc');
            } elseif ($request->sort === 'latest') {
                $query->orderBy('created_at', 'desc');
            } elseif ($request->sort === 'oldest') {
                $query->orderBy('created_at', 'asc');
            }
        } else {
            $query->latest();
        }

        $students = $query->paginate(10);

        return response()->json([
            'success' => true,
            'message' => 'Students fetched successfully.',
            'data' => $students->items(),
            'pagination' => [
                'total' => $students->total(),
                'per_page' => $students->perPage(),
                'current_page' => $students->currentPage(),
                'last_page' => $students->lastPage()
            ]
        ], 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|min:3|max:100',
            'email' => 'required|email|unique:students,email',
            'phone' => 'required|digits:10',
            'gender' => 'required|in:Male,Female,Other',
            'date_of_birth' => 'required|date',
            'course' => 'required|string',
            'address' => 'required|string',
            'profile_image' => 'nullable|image|mimes:jpg,png,jpeg|max:2048',
            'status' => 'required|in:Active,Inactive',
        ]);

        if ($request->hasFile('profile_image')) {
            $path = $request->file('profile_image')->store('students', 'public');
            $validated['profile_image'] = asset('storage/' . $path);
        }

        $student = Student::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Student created successfully.',
            'data' => $student
        ], 201);
    }

    public function show($id)
    {
        $student = Student::find($id);

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Student not found.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $student
        ], 200);
    }

    public function update(Request $request, $id)
    {
        $student = Student::find($id);

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Student not found.'
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|min:3|max:100',
            'email' => ['sometimes', 'required', 'email', Rule::unique('students', 'email')->ignore($student->id)],
            'phone' => 'sometimes|required|digits:10',
            'gender' => 'sometimes|required|in:Male,Female,Other',
            'date_of_birth' => 'sometimes|required|date',
            'course' => 'sometimes|required|string',
            'address' => 'sometimes|required|string',
            'profile_image' => 'nullable|image|mimes:jpg,png,jpeg|max:2048',
            'status' => 'sometimes|required|in:Active,Inactive',
        ]);

        if ($request->hasFile('profile_image')) {
            // Delete old profile image if it exists
            if ($student->profile_image) {
                $oldPath = str_replace(asset('storage/'), '', $student->profile_image);
                Storage::disk('public')->delete($oldPath);
            }

            $path = $request->file('profile_image')->store('students', 'public');
            $validated['profile_image'] = asset('storage/' . $path);
        }

        $student->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Student updated successfully.',
            'data' => $student
        ], 200);
    }

    public function destroy($id)
    {
        $student = Student::find($id);

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Student not found.'
            ], 404);
        }

        // Delete profile image file if exists
        if ($student->profile_image) {
            $oldPath = str_replace(asset('storage/'), '', $student->profile_image);
            Storage::disk('public')->delete($oldPath);
        }

        $student->delete();

        return response()->json([
            'success' => true,
            'message' => 'Student deleted successfully.'
        ], 200);
    }
}
