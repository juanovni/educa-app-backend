<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
  public function register(array $data): array
  {
    $user = User::create([
      'name' => $data['name'],
      'email' => $data['email'],
      'password' => Hash::make($data['password']),
    ]);

    $user->assignRole('user');

    return [
      'user' => $user,
      'token' => $user->createToken('auth_token')->plainTextToken
    ];
  }

  public function login(array $credentials): array
  {
    if (!Auth::attempt($credentials)) {
      throw ValidationException::withMessages([
        'email' => ['Credenciales incorrectas'],
      ]);
    }

    $user = Auth::user();

    if (!$user) return ['token' => null]; 
      
    $user_info = User::find($user->id);

    return [
      'user' => $user_info,
      'token' => $user_info->createToken('auth_token')->plainTextToken
    ];
  }

  public function logout($user): void
  {
    $user->currentAccessToken()->delete();
  }
}
