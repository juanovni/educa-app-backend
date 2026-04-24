<?php

namespace App\Http\Controllers;

use App\Services\UserProfileService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserProfileController extends Controller
{
    public function __construct(
        protected UserProfileService $userProfileService
    ) {}

    public function index()
    {
        return response()->json($this->userProfileService->getAll());
    }

    public function show(int $id)
    {
        try {
            $profile = $this->userProfileService->getById($id);
        } catch (ModelNotFoundException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 404);
        }

        return response()->json($profile);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());

        $profile = $this->userProfileService->create($data);

        return response()->json([
            'message' => 'Perfil creado correctamente',
            'data' => $profile,
        ], 201);
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate($this->rules($id, true));

        try {
            $profile = $this->userProfileService->update($id, $data);
        } catch (ModelNotFoundException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 404);
        }

        return response()->json([
            'message' => 'Perfil actualizado correctamente',
            'data' => $profile,
        ]);
    }

    public function destroy(int $id)
    {
        try {
            $this->userProfileService->delete($id);
        } catch (ModelNotFoundException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 404);
        }

        return response()->json([
            'message' => 'Perfil eliminado correctamente',
        ]);
    }

    private function rules(?int $profileId = null, bool $isUpdate = false): array
    {
        $required = $isUpdate ? 'sometimes' : 'required';

        return [
            'user_id' => [
                $required,
                'integer',
                'exists:users,id',
                Rule::unique('user_profiles', 'user_id')->ignore($profileId),
            ],
            'profile_type' => [$required, Rule::in(['student', 'teacher', 'admin', 'provider'])],
            'first_name' => [$required, 'string', 'max:255'],
            'last_name' => [$required, 'string', 'max:255'],
            'birth_date' => [$required, 'date'],
            'gender' => ['nullable', 'string', 'max:50'],
            'phone' => [$required, 'string', 'max:50'],
            'avatar_url' => [$required, 'url', 'max:2048'],
            'bio' => ['nullable', 'string'],
            'country' => [$required, 'string', 'max:100'],
            'city' => [$required, 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'education_level' => [$required, 'string', 'max:150'],
            'institution_name' => [$required, 'string', 'max:255'],
            'career' => [$required, 'string', 'max:255'],
        ];
    }
}
