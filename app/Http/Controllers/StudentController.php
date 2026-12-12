<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function index() {
        return view('student.list');
    }

    public function show(Student $student) {

        return view('student.detail', [
            'student' => $student,
        ]);
    }

    public function create() {
        return view('student.create');
    }

    public function data(Request $request)
    {
        // Get the search term from the request.
        $search = trim($request->query('search', ''));

        // Rows per page: only allow known values.
        $perPage = (int) $request->query('per_page', 10);
        if (!in_array($perPage, [5, 10, 25, 50], true)) {
            $perPage = 10;
        }

        // Create a Student query.
        $query = Student::query();

        // Apply the search condition if a search term exists.
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', '%' . $search . '%')
                ->orWhere('email', 'LIKE', '%' . $search . '%');
            });
        }

        // Count before take()/skip(), otherwise the total is wrong.
        $total = $query->count();
        $lastPage = max(1, (int) ceil($total / $perPage));

        // Get the requested page, kept between 1 and the last page.
        $page = min(max(1, (int) $request->query('page', 1)), $lastPage);

        // Apply pagination using take() and skip().
        $students = $query
            ->orderBy('id')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        return response()->json([
            'students' => $students,
            'current_page' => $page,
            'last_page' => $lastPage,
            'per_page' => $perPage,
            'total' => $total,
        ]);
    }

    public function store(Request $request) {
        $student = Student::create($request->validate($this->rules()));

        return redirect()
            -> route('students.index')
            -> with('success', "Student {$student -> name} created successfully!");
    }

    public function edit(Student $student) {

        return view('student.edit', [
            'student' => $student,
        ]);
    }

    public function update(Request $request, Student $student) {

        $student->update($request->validate($this->rules($student)));

        return redirect()
            -> route('students.show', $student -> id)
            -> with('success', 'Student updated successfully!');
    }

    public function destroy(Student $student) {
        $student -> delete();

        return redirect()
            -> route('students.index')
            -> with('success', 'Student deleted successfully!');
    }

    private function rules(?Student $student = null): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('students')->ignore($student?->id),],
            'phone' => 'required|string|max:20',
            'address' => 'nullable|string|max:500',
            'date_of_birth' => 'nullable|date',
        ];
    }
}