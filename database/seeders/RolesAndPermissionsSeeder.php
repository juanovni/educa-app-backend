<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            'user.create',
            'user.view',
            'user.update',
            'user.delete',
            'institution.create',
            'institution.view',
            'institution.update',
            'institution.delete',
            'student.create',
            'student.view',
            'student.update',
            'student.delete',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $superAdmin = Role::firstOrCreate(['name' => 'super-admin']);
        $admin = Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'user']);
        Role::firstOrCreate(['name' => 'student']);

        $superAdmin->givePermissionTo(Permission::all());
        $admin->givePermissionTo(Permission::all());
    }
}
