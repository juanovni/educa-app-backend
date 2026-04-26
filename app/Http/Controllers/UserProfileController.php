<?php

namespace App\Http\Controllers;

use App\Models\Institution;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\UserProfileService;
use Illuminate\Database\QueryException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;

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
        $data = $this->validatePayload($request);

        try {
            $profile = $this->userProfileService->create($data);
        } catch (QueryException $exception) {
            return response()->json([
                'message' => 'No se pudo crear el perfil',
                'errors' => [
                    'user_id' => ['El usuario ya tiene un perfil registrado.'],
                ],
            ], 422);
        }

        return response()->json([
            'message' => 'Perfil creado correctamente',
            'data' => $profile,
        ], 201);
    }

    public function update(Request $request, int $id)
    {
        $data = $this->validatePayload($request, $id, true);

        try {
            $profile = $this->userProfileService->update($id, $data);
        } catch (ModelNotFoundException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 404);
        } catch (QueryException $exception) {
            return response()->json([
                'message' => 'No se pudo actualizar el perfil',
                'errors' => [
                    'user_id' => ['El usuario ya tiene un perfil registrado.'],
                ],
            ], 422);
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

    private function validatePayload(Request $request, ?int $profileId = null, bool $isUpdate = false): array
    {
        $input = $request->all();
        $errors = [];
        $requiredFields = [
            'user_id',
            'profile_type',
            'first_name',
            'last_name',
            'birth_date',
            'phone',
            'country',
            'city',
            'education_level',
            'institution_name',
            'career',
        ];

        foreach ($requiredFields as $field) {
            if (!$isUpdate && !array_key_exists($field, $input)) {
                $errors[$field][] = 'Este campo es obligatorio.';
                continue;
            }

            if (array_key_exists($field, $input) && $this->isBlank($input[$field])) {
                $errors[$field][] = 'Este campo es obligatorio.';
            }
        }

        if (array_key_exists('user_id', $input) && !$this->isBlank($input['user_id'])) {
            if (!is_numeric($input['user_id']) || (int) $input['user_id'] <= 0) {
                $errors['user_id'][] = 'El user_id debe ser un entero valido.';
            } else {
                $userId = (int) $input['user_id'];

                if (!User::whereKey($userId)->exists()) {
                    $errors['user_id'][] = 'El usuario seleccionado no existe.';
                }

                $profileExists = UserProfile::where('user_id', $userId)
                    ->when($profileId, fn ($query) => $query->where('id', '!=', $profileId))
                    ->exists();

                if ($profileExists) {
                    $errors['user_id'][] = 'El usuario ya tiene un perfil registrado.';
                }

                $input['user_id'] = $userId;
            }
        }

        if (array_key_exists('profile_type', $input) && !$this->isBlank($input['profile_type'])) {
            $validTypes = ['student', 'teacher', 'admin', 'provider'];

            if (!in_array($input['profile_type'], $validTypes, true)) {
                $errors['profile_type'][] = 'El tipo de perfil no es valido.';
            }
        }

        if (array_key_exists('institution_id', $input) && !$this->isBlank($input['institution_id'])) {
            if (!is_numeric($input['institution_id']) || (int) $input['institution_id'] <= 0) {
                $errors['institution_id'][] = 'El institution_id debe ser un entero valido.';
            } else {
                $input['institution_id'] = (int) $input['institution_id'];

                if (!Institution::whereKey($input['institution_id'])->exists()) {
                    $errors['institution_id'][] = 'La institucion seleccionada no existe.';
                }
            }
        }

        if (array_key_exists('birth_date', $input) && !$this->isBlank($input['birth_date'])) {
            $timestamp = strtotime((string) $input['birth_date']);

            if ($timestamp === false) {
                $errors['birth_date'][] = 'La fecha de nacimiento no es valida.';
            } else {
                $input['birth_date'] = date('Y-m-d', $timestamp);
            }
        }

        foreach (['latitude' => [-90, 90], 'longitude' => [-180, 180]] as $field => [$min, $max]) {
            if (array_key_exists($field, $input) && !$this->isBlank($input[$field])) {
                if (!is_numeric($input[$field])) {
                    $errors[$field][] = 'Este campo debe ser numerico.';
                    continue;
                }

                $value = (float) $input[$field];

                if ($value < $min || $value > $max) {
                    $errors[$field][] = "El valor debe estar entre {$min} y {$max}.";
                }
            }
        }

        if (array_key_exists('avatar_url', $input) && !$this->isBlank($input['avatar_url'])) {
            if (filter_var($input['avatar_url'], FILTER_VALIDATE_URL) === false) {
                $errors['avatar_url'][] = 'El avatar_url debe ser una URL valida.';
            }
        }

        if (!empty($errors)) {
            throw new HttpResponseException(response()->json([
                'message' => 'Los datos enviados no son validos.',
                'errors' => $errors,
            ], 422));
        }

        return $this->sanitizePayload($input, $isUpdate);
    }

    private function sanitizePayload(array $input, bool $isUpdate): array
    {
        $allowedFields = [
            'user_id',
            'profile_type',
            'institution_id',
            'first_name',
            'last_name',
            'birth_date',
            'gender',
            'phone',
            'avatar_url',
            'bio',
            'country',
            'city',
            'address',
            'latitude',
            'longitude',
            'education_level',
            'institution_name',
            'career',
        ];

        $data = [];

        foreach ($allowedFields as $field) {
            if (!array_key_exists($field, $input)) {
                continue;
            }

            if ($isUpdate && $this->isBlank($input[$field])) {
                $data[$field] = null;
                continue;
            }

            $data[$field] = $input[$field];
        }

        return $data;
    }

    private function isBlank(mixed $value): bool
    {
        return $value === null || (is_string($value) && trim($value) === '');
    }
}
