<?php

namespace App\Http\Controllers\API\Users;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\Users\UserResource;
use App\Models\Pengaduan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class MahasiswaController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $mahasiswa = User::query()
            ->where('role', UserRole::Mahasiswa->value)
            ->orderBy('id_users')
            ->paginate();

        return UserResource::collection($mahasiswa);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama_depan' => ['required', 'string', 'max:255'],
            'nama_belakang' => ['nullable', 'string', 'max:255'],
            'nim' => ['required', 'string', 'max:255', 'unique:users,nim'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $mahasiswa = User::query()->create([
            ...$data,
            'role' => UserRole::Mahasiswa->value,
        ]);

        return (new UserResource($mahasiswa))->response()->setStatusCode(201);
    }

    public function show(User $user): UserResource
    {
        abort_unless($user->role === UserRole::Mahasiswa->value, 404);

        return new UserResource($user->load('instansi'));
    }

    public function update(Request $request, User $user): UserResource
    {
        abort_unless($user->role === UserRole::Mahasiswa->value, 404);

        $data = $request->validate([
            'nama_depan' => ['sometimes', 'required', 'string', 'max:255'],
            'nama_belakang' => ['sometimes', 'nullable', 'string', 'max:255'],
            'nim' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('users', 'nim')->ignore($user->id_users, 'id_users'),
            ],
            'password' => ['sometimes', 'required', 'string', 'min:8'],
        ]);

        $user->update($data);

        return new UserResource($user->load('instansi'));
    }

    public function destroy(User $user): JsonResponse|Response
    {
        abort_unless($user->role === UserRole::Mahasiswa->value, 404);

        if (Pengaduan::query()->where('id_users', $user->id_users)->exists()) {
            return response()->json([
                'message' => 'Akun mahasiswa tidak dapat dihapus karena memiliki riwayat pengaduan.',
            ], JsonResponse::HTTP_CONFLICT);
        }

        $user->delete();

        return response()->noContent();
    }
}
