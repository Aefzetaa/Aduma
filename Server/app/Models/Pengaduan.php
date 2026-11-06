<?php

namespace App\Models;

use App\Enums\ComplaintStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengaduan extends Model
{
    protected $primaryKey = 'id_pengaduan';

    protected $fillable = [
        'instansi_id',
        'id_users',
        'judul_pengaduan',
        'isi_pengaduan',
        'status_pengaduan',
    ];

    public function instansi(): BelongsTo
    {
        return $this->belongsTo(Instansi::class, 'instansi_id', 'instansi_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_users', 'id_users');
    }

    public function publishIfReady(): void
    {
        if (
            $this->status_pengaduan === ComplaintStatus::AwaitingDelivery->value
            && $this->created_at !== null
            && $this->created_at->lte(now()->subMinutes(5))
        ) {
            $this->update([
                'status_pengaduan' => ComplaintStatus::Sent->value,
            ]);
        }
    }
}
