<?php

namespace App\Services;

use App\Models\UserProfile;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class UserProfileService
{
    public function getAll(): Collection
    {
        return UserProfile::with(['institution', 'user'])->get();
    }

    public function getById(int $id): UserProfile
    {
        $profile = UserProfile::with(['institution', 'user'])->find($id);

        if (!$profile) {
            throw new ModelNotFoundException('Perfil no encontrado');
        }

        return $profile;
    }

    public function create(array $data): UserProfile
    {
        $profile = UserProfile::create($data);

        return $profile->load(['institution', 'user']);
    }

    public function update(int $id, array $data): UserProfile
    {
        $profile = UserProfile::find($id);

        if (!$profile) {
            throw new ModelNotFoundException('Perfil no encontrado');
        }

        $profile->update($data);

        return $profile->load(['institution', 'user']);
    }

    public function delete(int $id): void
    {
        $profile = UserProfile::find($id);

        if (!$profile) {
            throw new ModelNotFoundException('Perfil no encontrado');
        }

        $profile->delete();
    }
}
