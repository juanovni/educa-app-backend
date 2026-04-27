<?php

namespace Database\Seeders;

use App\Models\Institution;
use App\Models\Student;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class BaseUsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $institution = Institution::updateOrCreate(
            ['code' => 'UELCM'],
            [
                'name' => 'Unidad Educativa Luis Chiriboga Manrique',
                'email' => 'contacto@demo.edu',
                'phone' => '+57 300 000 0000',
                'country' => 'Ecuador',
                'city' => 'Guayaquil - Posorja',
                'address' => 'Av Nery Chalén, Posorja',
                'website_url' => 'https://demo.edu',
                'status' => 'active',
            ]
        );

        $superAdmin = User::updateOrCreate(
            ['email' => 'superadmin@example.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
            ]
        );
        $superAdmin->syncRoles(['super-admin', 'admin']);

        $admin = User::updateOrCreate(
            ['email' => 'admin.demo@example.com'],
            [
                'name' => 'Admin Demo',
                'password' => Hash::make('password'),
            ]
        );
        $admin->syncRoles(['admin']);

        UserProfile::updateOrCreate(
            ['user_id' => $admin->id],
            [
                'profile_type' => 'admin',
                'institution_id' => $institution->id,
                'first_name' => 'Admin',
                'last_name' => 'Demo',
                'birth_date' => '1990-01-01',
                'gender' => 'other',
                'phone' => '+57 300 000 0001',
                'avatar_url' => 'https://example.com/avatar-admin.png',
                'bio' => 'Administrador base de la institucion demo.',
                'country' => 'Ecuador',
                'city' => 'Guayaquil - Posorja',
                'address' => 'Av Nery Chalén, Posorja',
                'latitude' => 4.710989,
                'longitude' => -74.072090,
                'education_level' => 'Profesional',
                'institution_name' => $institution->name,
                'career' => 'Administracion educativa',
            ]
        );

        $studentUser = User::updateOrCreate(
            ['email' => 'student.demo@example.com'],
            [
                'name' => 'Student Demo',
                'password' => Hash::make('password'),
            ]
        );
        $studentUser->syncRoles(['student']);

        UserProfile::updateOrCreate(
            ['user_id' => $studentUser->id],
            [
                'profile_type' => 'student',
                'institution_id' => $institution->id,
                'first_name' => 'Student',
                'last_name' => 'Demo',
                'birth_date' => '2008-01-01',
                'gender' => 'other',
                'phone' => '+57 300 000 0002',
                'avatar_url' => 'https://example.com/avatar-student.png',
                'bio' => 'Estudiante base de la institucion demo.',
                'country' => 'Ecuador',
                'city' => 'Guayaquil - Posorja',
                'address' => 'Av Nery Chalén, Posorja   ',
                'latitude' => 4.710989,
                'longitude' => -74.072090,
                'education_level' => 'Secundaria',
                'institution_name' => $institution->name,
                'career' => 'Bachillerato',
            ]
        );

        Student::updateOrCreate(
            ['user_id' => $studentUser->id],
            [
                'institution_id' => $institution->id,
                'student_code' => 'UELCM-001',
                'enrollment_date' => '2026-04-27',
                'graduation_date' => null,
                'status' => 'active',
            ]
        );
    }
}
