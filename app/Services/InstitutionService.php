<?php

namespace App\Services;

use App\Models\Institution;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class InstitutionService
{
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return Institution::query()
            ->withCount(['students', 'userProfiles'])
            ->latest()
            ->paginate($perPage);
    }

    public function create(array $data): Institution
    {
        return Institution::create($data)->loadCount(['students', 'userProfiles']);
    }

    public function update(Institution $institution, array $data): Institution
    {
        $institution->update($data);

        return $institution->loadCount(['students', 'userProfiles']);
    }

    public function delete(Institution $institution): void
    {
        $institution->delete();
    }
}
