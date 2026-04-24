<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\AuthService;

class AuthController extends Controller
{
  public function __construct(
    protected AuthService $authService
  ) {}

  public function register(Request $request)
  {
    $data = $request->only('name', 'email', 'password');

    $result = $this->authService->register($data);

    return response()->json([
      'user' => $result['user'],
      'token' => $result['token']
    ], 201);
  }

  public function login(Request $request)
  {
    $credentials = $request->only('email', 'password');

    $result = $this->authService->login($credentials);

    return response()->json([
      'user' => $result['user'],
      'token' => $result['token']
    ]);
  }


  public function logout(Request $request)
  {
    $this->authService->logout($request->user());

    return response()->json([
      'message' => 'Logout exitoso'
    ]);
  }
}
