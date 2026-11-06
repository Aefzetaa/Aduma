<?php

namespace App\Enums;

enum UserRole: string
{
    case Mahasiswa = 'mahasiswa';
    case AdminInstansi = 'admin_instansi';
    case AdminPusat = 'admin_pusat';
}
