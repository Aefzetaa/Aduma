<?php

namespace App\Http\Controllers\API\Instansi;

use App\Http\Controllers\Controller;
use App\Http\Resources\Instansi\InstansiResource;
use App\Models\Instansi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class InstansiController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return InstansiResource::collection(
            Instansi::query()->orderBy('nama_instansi')->orderBy('instansi_id')->paginate(),
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama_instansi' => ['required', 'string', 'max:255', 'unique:instansis,nama_instansi'],
        ]);

        $instansi = Instansi::query()->create($data);

        return (new InstansiResource($instansi))
            ->response()
            ->setStatusCode(JsonResponse::HTTP_CREATED);
    }

    public function show(Instansi $instansi): InstansiResource
    {
        return new InstansiResource($instansi);
    }

    public function update(Request $request, Instansi $instansi): InstansiResource
    {
        $data = $request->validate([
            'nama_instansi' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('instansis', 'nama_instansi')->ignore($instansi->instansi_id, 'instansi_id'),
            ],
        ]);

        $instansi->update($data);

        return new InstansiResource($instansi);
    }

    public function destroy(Instansi $instansi): JsonResponse
    {
        if ($instansi->pengaduans()->exists() || $instansi->users()->exists()) {
            return response()->json([
                'message' => 'Instansi tidak dapat dihapus karena masih memiliki akun admin atau riwayat pengaduan.',
            ], JsonResponse::HTTP_CONFLICT);
        }

        $instansi->delete();

        return response()->json([], JsonResponse::HTTP_NO_CONTENT);
    }
}
