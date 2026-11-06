<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Instansi extends Model
{
    protected $primaryKey = 'instansi_id';

    protected $fillable = ['nama_instansi'];

    public function users()
    {
        return $this->hasMany(User::class, 'instansi_id', 'instansi_id');
    }

    public function pengaduans()
    {
        return $this->hasMany(Pengaduan::class, 'instansi_id', 'instansi_id');
    }
}
