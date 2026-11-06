<?php

namespace App\Http\Controllers\API\Pengaduan;

use App\Enums\ComplaintStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Pengaduan\PengaduanResource;
use App\Models\Pengaduan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MahasiswaPengaduanController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->user()
            ->pengaduans()
            ->where('status_pengaduan', ComplaintStatus::AwaitingDelivery->value)
            ->where('created_at', '<=', now()->subMinutes(5))
            ->update([
                'status_pengaduan' => ComplaintStatus::Sent->value,
                'updated_at' => now(),
            ]);

        $pengaduans = $request->user()
            ->pengaduans()
            ->with('instansi')
            ->latest('created_at')
            ->latest('id_pengaduan')
            ->paginate();

        return PengaduanResource::collection($pengaduans);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'instansi_id' => ['required', 'integer', 'exists:instansis,instansi_id'],
            'judul_pengaduan' => ['required', 'string', 'max:255'],
            'isi_pengaduan' => ['required', 'string', 'max:10000'],
        ]);

        return DB::transaction(function () use ($request, $data): JsonResponse {
            $mahasiswa = User::query()
                ->lockForUpdate()
                ->findOrFail($request->user()->getKey());

            $jumlahPengaduanBulanIni = Pengaduan::query()
                ->where('id_users', $mahasiswa->getKey())
                ->where('instansi_id', $data['instansi_id'])
                ->where('status_pengaduan', '!=', ComplaintStatus::Cancelled->value)
                ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->count();

            if ($jumlahPengaduanBulanIni >= 3) {
                throw ValidationException::withMessages([
                    'instansi_id' => 'Batas pengaduan untuk instansi ini adalah tiga kali per bulan.',
                ]);
            }

            $pengaduan = $mahasiswa->pengaduans()->create([
                'instansi_id' => $data['instansi_id'],
                'judul_pengaduan' => $data['judul_pengaduan'],
                'isi_pengaduan' => $data['isi_pengaduan'],
                'status_pengaduan' => ComplaintStatus::AwaitingDelivery->value,
            ]);

            return (new PengaduanResource($pengaduan->load('instansi')))
                ->response()
                ->setStatusCode(JsonResponse::HTTP_CREATED);
        });
    }

    public function show(Request $request, int $pengaduan): PengaduanResource
    {
        $record = $request->user()->pengaduans()->with('instansi')->findOrFail($pengaduan);
        $record->publishIfReady();

        return new PengaduanResource($record);
    }

    public function update(Request $request, int $pengaduan): PengaduanResource
    {
        $record = $request->user()->pengaduans()->findOrFail($pengaduan);
        $record->publishIfReady();
        $this->ensureEditable($record);

        $data = $request->validate([
            'judul_pengaduan' => ['sometimes', 'required', 'string', 'max:255'],
            'isi_pengaduan' => ['sometimes', 'required', 'string', 'max:10000'],
        ]);

        $record->update($data);

        return new PengaduanResource($record->load('instansi'));
    }

    public function destroy(Request $request, int $pengaduan): JsonResponse
    {
        $record = $request->user()->pengaduans()->findOrFail($pengaduan);
        $record->publishIfReady();
        $this->ensureEditable($record);
        $record->update(['status_pengaduan' => ComplaintStatus::Cancelled->value]);

        return response()->json([], JsonResponse::HTTP_NO_CONTENT);
    }

    private function ensureEditable(Pengaduan $pengaduan): void
    {
        abort_if(
            now()->greaterThan($pengaduan->created_at->copy()->addMinutes(5)),
            JsonResponse::HTTP_FORBIDDEN,
            'Pengaduan hanya dapat diubah atau dibatalkan dalam lima menit setelah dibuat.',
        );

        abort_if(
            $pengaduan->status_pengaduan !== ComplaintStatus::AwaitingDelivery->value,
            JsonResponse::HTTP_FORBIDDEN,
            'Pengaduan hanya dapat diubah atau dibatalkan dalam lima menit setelah dibuat.',
        );
    }
}
