<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudentListRequest;
use App\Http\Requests\StudentRequest;
use App\Http\Resources\StudentResource;
use App\Models\Student;
use App\Services\StudentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StudentController extends Controller
{
    public function __construct(private StudentService $students)
    {
        $this->authorizeResource(Student::class, 'student');
    }

    public function index(StudentListRequest $request): AnonymousResourceCollection
    {
        return StudentResource::collection($this->students->list($request->validated()));
    }

    public function store(StudentRequest $request): StudentResource
    {
        return StudentResource::make($this->students->create($request->validated()))
            ->additional(['message' => 'Student added.']);
    }

    public function show(Student $student): StudentResource
    {
        return StudentResource::make($student->load(['branch', 'user.profile']));
    }

    public function update(StudentRequest $request, Student $student): StudentResource
    {
        return StudentResource::make($this->students->update($student, $request->validated()))
            ->additional(['message' => 'Student updated.']);
    }

    public function destroy(Student $student): JsonResponse
    {
        $this->students->delete($student);

        return response()->json(['message' => 'Student deleted.']);
    }
}
