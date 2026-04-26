<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\InstitutionController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\UserProfileController;
use App\Http\Controllers\UserRoleController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
});

Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logout']);

Route::middleware('auth:sanctum')->post('/user-roles/assign', [UserRoleController::class, 'assignRole']);

Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('institutions', InstitutionController::class);
    Route::apiResource('students', StudentController::class);

    Route::get('/user-profiles', [UserProfileController::class, 'index']);
    Route::get('/user-profiles/{id}', [UserProfileController::class, 'show']);
    Route::post('/user-profiles', [UserProfileController::class, 'store']);
    Route::put('/user-profiles/{id}', [UserProfileController::class, 'update']);
    Route::delete('/user-profiles/{id}', [UserProfileController::class, 'destroy']);
});
