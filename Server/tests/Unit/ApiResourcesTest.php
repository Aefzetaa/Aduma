<?php

namespace Tests\Unit;

use App\Enums\ComplaintStatus;
use App\Http\Resources\Instansi\InstansiResource;
use App\Http\Resources\Pengaduan\PengaduanResource;
use App\Http\Resources\Users\UserResource;
use App\Models\Instansi;
use App\Models\Pengaduan;
use App\Models\User;
use Illuminate\Http\Request;
use Tests\TestCase;

class ApiResourcesTest extends TestCase
{
    public function test_user_resource_returns_account_fields_and_only_includes_loaded_instansi(): void
    {
        $user = (new User)->forceFill([
            'id_users' => 12,
            'role' => 'admin_instansi',
            'nama_depan' => 'Ayu',
            'nama_belakang' => 'Putri',
            'nim' => '123456',
            'nomor_induk' => 'ADM001',
            'name' => 'Ayu Putri',
            'password' => 'hashed-password',
            'remember_token' => 'secret-token',
        ]);
        $user->setRelation('instansi', (new Instansi)->forceFill([
            'instansi_id' => 4,
            'nama_instansi' => 'Biro Akademik',
        ]));

        $data = (new UserResource($user))->response(Request::create('/'))->getData(true)['data'];

        $this->assertSame([
            'id_users' => 12,
            'role' => 'admin_instansi',
            'nama_depan' => 'Ayu',
            'nama_belakang' => 'Putri',
            'nim' => '123456',
            'nomor_induk' => 'ADM001',
            'name' => 'Ayu Putri',
            'instansi' => [
                'instansi_id' => 4,
                'nama_instansi' => 'Biro Akademik',
            ],
        ], $data);

        $withoutLoadedInstansi = (new UserResource(new User))->resolve(Request::create('/'));

        $this->assertArrayNotHasKey('instansi', $withoutLoadedInstansi);
    }

    public function test_instansi_resource_returns_only_public_instansi_fields(): void
    {
        $instansi = (new Instansi)->forceFill([
            'instansi_id' => 4,
            'nama_instansi' => 'Biro Akademik',
        ]);

        $data = (new InstansiResource($instansi))->resolve(Request::create('/'));

        $this->assertSame([
            'instansi_id' => 4,
            'nama_instansi' => 'Biro Akademik',
        ], $data);
    }

    public function test_pengaduan_resource_does_not_expose_the_reporter_identity(): void
    {
        $pengaduan = (new Pengaduan)->forceFill([
            'id_pengaduan' => 21,
            'id_users' => 12,
            'judul_pengaduan' => 'AC ruang kelas rusak',
            'isi_pengaduan' => 'AC tidak berfungsi.',
            'status_pengaduan' => ComplaintStatus::AwaitingDelivery->value,
            'instansi_id' => 4,
        ]);
        $pengaduan->setRelation('instansi', (new Instansi)->forceFill([
            'instansi_id' => 4,
            'nama_instansi' => 'Biro Akademik',
        ]));

        $data = (new PengaduanResource($pengaduan))->response(Request::create('/'))->getData(true)['data'];

        $this->assertSame([
            'id_pengaduan' => 21,
            'judul_pengaduan' => 'AC ruang kelas rusak',
            'isi_pengaduan' => 'AC tidak berfungsi.',
            'instansi_id' => 4,
            'instansi' => [
                'instansi_id' => 4,
                'nama_instansi' => 'Biro Akademik',
            ],
            'created_at' => null,
            'updated_at' => null,
        ], $data);
        $this->assertArrayNotHasKey('status_pengaduan', $data);
        $this->assertArrayNotHasKey('id_users', $data);
        $this->assertArrayNotHasKey('user', $data);
    }
}
