<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInstitutionRequest;
use App\Http\Requests\UpdateInstitutionRequest;
use App\Http\Resources\InstitutionResource;
use App\Models\Institution;
use App\Services\InstitutionService;
use Illuminate\Http\Request;

class InstitutionController extends Controller
{
    public function __construct(
        protected InstitutionService $institutionService
    ) {}

    public function index(Request $request)
    {
        $this->authorizeAdmin($request);

        $perPage = min((int) $request->integer('per_page', 15), 100);

        return InstitutionResource::collection(
            $this->institutionService->paginate($perPage)
        )->additional([
            'message' => 'Institutions retrieved successfully.',
        ]);
    }

    public function store(StoreInstitutionRequest $request)
    {
        $institution = $this->institutionService->create($request->validated());

        return (new InstitutionResource($institution))
            ->additional([
                'message' => 'Institution created successfully.',
            ])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Institution $institution)
    {
        $this->authorizeAdmin($request);

        return (new InstitutionResource($institution->loadCount(['students', 'userProfiles'])))
            ->additional([
                'message' => 'Institution retrieved successfully.',
            ]);
    }

    public function update(UpdateInstitutionRequest $request, Institution $institution)
    {
        $institution = $this->institutionService->update($institution, $request->validated());

        return (new InstitutionResource($institution))
            ->additional([
                'message' => 'Institution updated successfully.',
            ]);
    }

    public function destroy(Request $request, Institution $institution)
    {
        $this->authorizeAdmin($request);

        if ($institution->students()->exists() || $institution->userProfiles()->exists()) {
            return response()->json([
                'message' => 'Institution cannot be deleted while it has related records.',
                'errors' => [
                    'institution' => ['Detach students and user profiles before deleting this institution.'],
                ],
            ], 409);
        }

        $this->institutionService->delete($institution);

        return response()->json([
            'message' => 'Institution deleted successfully.',
            'data' => null,
        ]);
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->hasRole('admin') === true, 403, 'This action is unauthorized.');
    }
}
