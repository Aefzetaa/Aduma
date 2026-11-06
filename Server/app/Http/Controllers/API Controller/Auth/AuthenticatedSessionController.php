<?php

namespace App\Http\Controllers\API\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\Users\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AuthenticatedSessionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'role' => ['required', Rule::enum(UserRole::class)],
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $identifierColumn = $credentials['role'] === UserRole::Mahasiswa->value
            ? 'nim'
            : 'nomor_induk';

        $user = User::query()
            ->where('role', $credentials['role'])
            ->where($identifierColumn, $credentials['identifier'])
            ->first();

        if ($user === null || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'Kredensial yang diberikan tidak valid.',
            ], JsonResponse::HTTP_UNAUTHORIZED);
        }

        $user->load('instansi');
        $token = $user->createToken('aduma-client', ['*'], now()->addHours(12))->plainTextToken;

        return response()->json([
            'user' => (new UserResource($user))->resolve($request),
            'token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([], JsonResponse::HTTP_NO_CONTENT);
    }

    public function show(Request $request): UserResource
    {
        return new UserResource($request->user()->load('instansi'));
    }
}
