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
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminPusatController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return UserResource::collection(
            User::query()
                ->where('role', UserRole::AdminPusat->value)
                ->orderBy('id_users')
                ->paginate(),
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama_depan' => ['required', 'string', 'max:255'],
            'nama_belakang' => ['nullable', 'string', 'max:255'],
            'nomor_induk' => ['required', 'string', 'max:255', 'unique:users,nomor_induk'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $admin = User::query()->create([
            ...$data,
            'role' => UserRole::AdminPusat->value,
        ]);

        return (new UserResource($admin))->response()->setStatusCode(JsonResponse::HTTP_CREATED);
    }

    public function show(User $user): UserResource
    {
        abort_unless($user->role === UserRole::AdminPusat->value, 404);

        return new UserResource($user);
    }

    public function update(Request $request, User $user): UserResource
    {
        abort_unless($user->role === UserRole::AdminPusat->value, 404);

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
            'password' => ['sometimes', 'required', 'string', 'min:8'],
        ]);

        $user->update($data);

        return new UserResource($user);
    }

    public function destroy(Request $request, User $user): JsonResponse|Response
    {
        abort_unless($user->role === UserRole::AdminPusat->value, 404);

        return DB::transaction(function () use ($request, $user): JsonResponse|Response {
            $isCurrentAdmin = $request->user()->is($user);
            $isLastAdmin = User::query()
                ->where('role', UserRole::AdminPusat->value)
                ->lockForUpdate()
                ->count() <= 1;

            if ($isCurrentAdmin || $isLastAdmin) {
                return response()->json([
                    'message' => 'Akun Admin Pusat sendiri atau Admin Pusat terakhir tidak dapat dihapus.',
                ], JsonResponse::HTTP_CONFLICT);
            }

            $user->delete();

            return response()->noContent();
        });
    }
}
