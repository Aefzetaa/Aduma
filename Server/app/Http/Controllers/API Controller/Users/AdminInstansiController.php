<?php

namespace App\Http\Controllers\API\Users;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\Users\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class AdminInstansiController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $admins = User::query()
            ->with('instansi')
            ->where('role', UserRole::AdminInstansi->value)
            ->orderBy('id_users')
            ->paginate();

        return UserResource::collection($admins);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama_depan' => ['required', 'string', 'max:255'],
            'nama_belakang' => ['nullable', 'string', 'max:255'],
            'nomor_induk' => ['required', 'string', 'max:255', 'unique:users,nomor_induk'],
            'instansi_id' => ['required', 'integer', 'exists:instansis,instansi_id'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $admin = User::query()->create([
            ...$data,
            'role' => UserRole::AdminInstansi->value,
        ]);

        return (new UserResource($admin->load('instansi')))->response()->setStatusCode(201);
    }

    public function show(User $user): UserResource
    {
        abort_unless($user->role === UserRole::AdminInstansi->value, 404);

        return new UserResource($user->load('instansi'));
    }

    public function update(Request $request, User $user): UserResource
    {
        abort_unless($user->role === UserRole::AdminInstansi->value, 404);

        $data = $request->validate([
            'nama_depan' => ['sometimes', 'required', 'string', 'max:255'],
            'nama_belakang' => ['sometimes', 'nullable', 'string', 'max:255'],
            'nomor_induk' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('users', 'nomor_induk')->ignore($user->id_users, 'id_users'),
            ],
            'instansi_id' => ['sometimes', 'required', 'integer', 'exists:instansis,instansi_id'],
            'password' => ['sometimes', 'required', 'string', 'min:8'],
        ]);

        $user->update($data);

        return new UserResource($user->load('instansi'));
    }

    public function destroy(User $user): Response
    {
        abort_unless($user->role === UserRole::AdminInstansi->value, 404);

        $user->delete();

        return response()->noContent();
    }
}
