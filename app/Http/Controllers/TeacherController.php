<?php

namespace App\Http\Controllers;

use App\Http\Requests\TeacherListRequest;
use App\Http\Requests\TeacherRequest;
use App\Http\Resources\TeacherResource;
use App\Models\Teacher;
use App\Services\TeacherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TeacherController extends Controller
{
    public function __construct(private TeacherService $teachers)
    {
        $this->authorizeResource(Teacher::class, 'teacher');
    }

    public function index(TeacherListRequest $request): AnonymousResourceCollection
    {
        return TeacherResource::collection($this->teachers->list($request->validated()));
    }

    public function store(TeacherRequest $request): TeacherResource
    {
        return TeacherResource::make($this->teachers->create($request->validated()))
            ->additional(['message' => 'Teacher added.']);
    }

    public function show(Teacher $teacher): TeacherResource
    {
        return TeacherResource::make($teacher->load(['branch', 'user.profile']));
    }

    public function update(TeacherRequest $request, Teacher $teacher): TeacherResource
    {
        return TeacherResource::make($this->teachers->update($teacher, $request->validated()))
            ->additional(['message' => 'Teacher updated.']);
    }

    public function destroy(Teacher $teacher): JsonResponse
    {
        $this->teachers->delete($teacher);

        return response()->json(['message' => 'Teacher deleted.']);
    }
}
