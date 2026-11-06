<?php

namespace App\Http\Resources\Instansi;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InstansiResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'instansi_id' => $this->instansi_id,
            'nama_instansi' => $this->nama_instansi,
        ];
    }
}
