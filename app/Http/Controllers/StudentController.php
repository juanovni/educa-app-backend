<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Http\Resources\StudentResource;
use App\Models\Student;
use App\Services\StudentService;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function __construct(
        protected StudentService $studentService
    ) {}

    public function index(Request $request)
    {
        $institutionId = $this->adminInstitutionId($request);
        $perPage = min((int) $request->integer('per_page', 15), 100);

        return StudentResource::collection(
            $this->studentService->paginateForInstitution($institutionId, $perPage)
        )->additional([
            'message' => 'Students retrieved successfully.',
        ]);
    }

    public function store(StoreStudentRequest $request)
    {
        $student = $this->studentService->create($request->validated());

        return (new StudentResource($student))
            ->additional([
                'message' => 'Student created successfully.',
            ])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Student $student)
    {
        $this->authorizeInstitutionAccess($request, $student);

        return (new StudentResource($student->load(['institution', 'user.profile'])))
            ->additional([
                'message' => 'Student retrieved successfully.',
            ]);
    }

    public function update(UpdateStudentRequest $request, Student $student)
    {
        $student = $this->studentService->update($student, $request->validated());

        return (new StudentResource($student))
            ->additional([
                'message' => 'Student updated successfully.',
            ]);
    }

    public function destroy(Request $request, Student $student)
    {
        $this->authorizeInstitutionAccess($request, $student);

        $this->studentService->delete($student);

        return response()->json([
            'message' => 'Student deleted successfully.',
            'data' => null,
        ]);
    }

    private function authorizeInstitutionAccess(Request $request, Student $student): void
    {
        abort_unless(
            $request->user()?->hasRole('admin') === true
                && $student->institution_id === $this->adminInstitutionId($request),
            403,
            'This action is unauthorized.'
        );
    }

    private function adminInstitutionId(Request $request): int
    {
        abort_unless($request->user()?->hasRole('admin') === true, 403, 'This action is unauthorized.');

        $institutionId = $request->user()?->profile?->institution_id;

        abort_unless($institutionId !== null, 403, 'The authenticated admin does not have an institution assigned.');

        return (int) $institutionId;
    }
}
