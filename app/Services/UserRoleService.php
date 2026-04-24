<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Spatie\Permission\Models\Role;

class UserRoleService
{
    public function assignRole(int $userId, string $roleName): User
    {
        $user = User::find($userId);

        if (!$user) {
            throw new ModelNotFoundException('Usuario no encontrado');
        }

        $role = Role::where('name', $roleName)->first();

        if (!$role) {
            throw new ModelNotFoundException('Rol no encontrado');
        }

        $user->syncRoles([$role->name]);

        return $user->load('roles');
    }
}
