<?php

namespace App\Services;

use App\Models\Student;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class StudentService
{
    public function paginateForInstitution(int $institutionId, int $perPage = 15): LengthAwarePaginator
    {
        return Student::query()
            ->with(['institution', 'user.profile'])
            ->where('institution_id', $institutionId)
            ->latest()
            ->paginate($perPage);
    }

    public function create(array $data): Student
    {
        return Student::create($data)->load(['institution', 'user.profile']);
    }

    public function update(Student $student, array $data): Student
    {
        $student->update($data);

        return $student->load(['institution', 'user.profile']);
    }

    public function delete(Student $student): void
    {
        $student->delete();
    }
}
