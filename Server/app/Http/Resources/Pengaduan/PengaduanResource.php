<?php

namespace App\Http\Resources\Pengaduan;

use App\Enums\ComplaintStatus;
use App\Http\Resources\Instansi\InstansiResource;
use App\Models\Instansi;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PengaduanResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->status_pengaduan;

        if ($status === ComplaintStatus::AwaitingDelivery->value) {
            $status = $this->created_at?->lte(now()->subMinutes(5)) ?? false
                ? ComplaintStatus::Sent->value
                : null;
        }

        // Keep reporter identifiers out of complaint responses to preserve anonymity.
        return [
            'id_pengaduan' => $this->id_pengaduan,
            'judul_pengaduan' => $this->judul_pengaduan,
            'isi_pengaduan' => $this->isi_pengaduan,
            'status_pengaduan' => $this->when($status !== null, $status),
            'instansi_id' => $this->instansi_id,
            'instansi' => $this->whenLoaded(
                'instansi',
                fn (Instansi $instansi): InstansiResource => new InstansiResource($instansi),
            ),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
