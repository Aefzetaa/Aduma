<?php

namespace App\Http\Controllers\API\Pengaduan;

use App\Enums\ComplaintStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Pengaduan\PengaduanResource;
use App\Models\Pengaduan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AdminPusatPengaduanController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'instansi_id' => ['sometimes', 'integer', 'exists:instansis,instansi_id'],
        ]);

        Pengaduan::query()
            ->where('status_pengaduan', ComplaintStatus::AwaitingDelivery->value)
            ->where('created_at', '<=', now()->subMinutes(5))
            ->update([
                'status_pengaduan' => ComplaintStatus::Sent->value,
                'updated_at' => now(),
            ]);

        $pengaduans = Pengaduan::query()
            ->with('instansi')
            ->where('status_pengaduan', ComplaintStatus::Sent->value)
            ->when(
                isset($filters['instansi_id']),
                fn ($query) => $query->where('instansi_id', $filters['instansi_id']),
            )
            ->latest('created_at')
            ->latest('id_pengaduan')
            ->paginate();

        return PengaduanResource::collection($pengaduans);
    }
}
