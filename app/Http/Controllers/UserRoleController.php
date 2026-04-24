<?php

namespace App\Http\Controllers;

use App\Services\UserRoleService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;

class UserRoleController extends Controller
{
    public function __construct(
        protected UserRoleService $userRoleService
    ) {}

    public function assignRole(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role' => ['required', 'string', 'exists:roles,name'],
        ]);

        try {
            $user = $this->userRoleService->assignRole($data['user_id'], $data['role']);
        } catch (ModelNotFoundException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 404);
        }

        return response()->json([
            'message' => 'Rol asignado correctamente',
            'user' => $user,
        ]);
    }
}
