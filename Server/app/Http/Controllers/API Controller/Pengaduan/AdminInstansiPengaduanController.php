<?php

namespace App\Http\Controllers\API\Pengaduan;

use App\Enums\ComplaintStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Pengaduan\PengaduanResource;
use App\Models\Pengaduan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AdminInstansiPengaduanController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Pengaduan::query()
            ->where('instansi_id', $request->user()->instansi_id)
            ->where('status_pengaduan', ComplaintStatus::AwaitingDelivery->value)
            ->where('created_at', '<=', now()->subMinutes(5))
            ->update([
                'status_pengaduan' => ComplaintStatus::Sent->value,
                'updated_at' => now(),
            ]);

        $pengaduans = Pengaduan::query()
            ->with('instansi')
            ->where('instansi_id', $request->user()->instansi_id)
            ->where('status_pengaduan', ComplaintStatus::Sent->value)
            ->latest('created_at')
            ->latest('id_pengaduan')
            ->paginate();

        return PengaduanResource::collection($pengaduans);
    }
}
