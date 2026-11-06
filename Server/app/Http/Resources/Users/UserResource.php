<?php

namespace App\Http\Resources\Users;

use App\Http\Resources\Instansi\InstansiResource;
use App\Models\Instansi;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_users' => $this->id_users,
            'role' => $this->role,
            'nama_depan' => $this->nama_depan,
            'nama_belakang' => $this->nama_belakang,
            'nim' => $this->nim,
            'nomor_induk' => $this->nomor_induk,
            'name' => $this->name,
            'instansi' => $this->whenLoaded(
                'instansi',
                fn (Instansi $instansi): InstansiResource => new InstansiResource($instansi),
            ),
        ];
    }
}
