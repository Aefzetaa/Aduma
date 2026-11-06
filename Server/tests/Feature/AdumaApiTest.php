<?php

namespace Tests\Feature;

use App\Enums\ComplaintStatus;
use App\Enums\UserRole;
use App\Models\Instansi;
use App\Models\Pengaduan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class AdumaApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_issues_a_token_and_registration_is_not_available(): void
    {
        $this->freezeTime();
        $mahasiswa = $this->createUser(UserRole::Mahasiswa->value, [
            'nim' => 'NIM-001',
            'password' => Hash::make('password-123'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'role' => UserRole::Mahasiswa->value,
            'identifier' => $mahasiswa->nim,
            'password' => 'password-123',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.id_users', $mahasiswa->id_users)
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonMissingPath('user.password');
        $this->assertNotEmpty($response->json('token'));
        $tokenId = (int) explode('|', $response->json('token'), 2)[0];
        $token = PersonalAccessToken::query()->findOrFail($tokenId);
        $this->assertSame(now()->addHours(12)->toDateTimeString(), $token->expires_at->toDateTimeString());

        $this->postJson('/api/v1/auth/register', [])->assertNotFound();
    }

    public function test_login_rejects_credentials_for_a_different_role(): void
    {
        $mahasiswa = $this->createUser(UserRole::Mahasiswa->value, [
            'nim' => 'NIM-002',
            'password' => Hash::make('password-123'),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'role' => UserRole::AdminPusat->value,
            'identifier' => $mahasiswa->nim,
            'password' => 'password-123',
        ])->assertUnauthorized();
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $admin = $this->createUser(UserRole::AdminPusat->value, [
            'nomor_induk' => 'ADM-001',
            'password' => Hash::make('password-123'),
        ]);

        $login = $this->postJson('/api/v1/auth/login', [
            'role' => UserRole::AdminPusat->value,
            'identifier' => $admin->nomor_induk,
            'password' => 'password-123',
        ])->assertOk();
        $token = $login->json('token');

        $this->withToken($token)->deleteJson('/api/v1/auth/logout')->assertNoContent();

        $this->assertDatabaseMissing('personal_access_tokens', [
            'token' => hash('sha256', $token),
        ]);
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_only_admin_pusat_can_create_student_accounts_and_client_cannot_choose_role(): void
    {
        $admin = $this->createUser(UserRole::AdminPusat->value);
        $this->actingAs($admin, 'sanctum');

        $response = $this->postJson('/api/v1/admin/mahasiswa', [
            'nama_depan' => 'Nadia',
            'nama_belakang' => 'Putri',
            'nim' => 'NIM-003',
            'password' => 'password-123',
            'role' => UserRole::AdminPusat->value,
        ]);
        $mahasiswaId = $response->json('data.id_users');

        $response->assertCreated()
            ->assertJsonPath('data.role', UserRole::Mahasiswa->value)
            ->assertJsonMissingPath('data.password');
        $this->assertDatabaseHas('users', [
            'nim' => 'NIM-003',
            'role' => UserRole::Mahasiswa->value,
        ]);

        $this->getJson("/api/v1/admin/mahasiswa/{$mahasiswaId}")
            ->assertOk()
            ->assertJsonPath('data.id_users', $mahasiswaId);
        $this->patchJson("/api/v1/admin/mahasiswa/{$mahasiswaId}", [
            'nama_depan' => 'Nadia Updated',
        ])->assertOk()
            ->assertJsonPath('data.nama_depan', 'Nadia Updated');
        $this->deleteJson("/api/v1/admin/mahasiswa/{$mahasiswaId}")->assertNoContent();

        $this->assertDatabaseMissing('users', ['id_users' => $mahasiswaId]);
    }

    public function test_non_admin_cannot_manage_user_accounts(): void
    {
        $this->getJson('/api/v1/admin/mahasiswa')->assertUnauthorized();

        $mahasiswa = $this->createUser(UserRole::Mahasiswa->value);
        $this->actingAs($mahasiswa, 'sanctum');

        $this->getJson('/api/v1/admin/mahasiswa')->assertForbidden();
    }

    public function test_student_can_create_only_three_complaints_per_month_for_an_instansi(): void
    {
        $mahasiswa = $this->createUser(UserRole::Mahasiswa->value);
        $instansi = Instansi::query()->create(['nama_instansi' => 'Biro Akademik']);
        $this->actingAs($mahasiswa, 'sanctum');

        foreach (range(1, 3) as $number) {
            $this->postJson('/api/v1/pengaduan', [
                'instansi_id' => $instansi->instansi_id,
                'judul_pengaduan' => "Pengaduan {$number}",
                'isi_pengaduan' => 'Fasilitas perlu diperbaiki.',
            ])->assertCreated()
                ->assertJsonMissingPath('data.id_users')
                ->assertJsonMissingPath('data.user');
        }

        $this->postJson('/api/v1/pengaduan', [
            'instansi_id' => $instansi->instansi_id,
            'judul_pengaduan' => 'Pengaduan keempat',
            'isi_pengaduan' => 'Fasilitas perlu diperbaiki.',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('instansi_id');

        $this->assertDatabaseCount('pengaduans', 3);
    }

    public function test_complaint_is_not_shown_as_pending_and_is_sent_after_five_minutes(): void
    {
        $this->freezeTime();
        $mahasiswa = $this->createUser(UserRole::Mahasiswa->value);
        $instansi = Instansi::query()->create(['nama_instansi' => 'Biro Akademik']);
        $adminInstansi = $this->createUser(UserRole::AdminInstansi->value, [
            'instansi_id' => $instansi->instansi_id,
        ]);
        $this->actingAs($mahasiswa, 'sanctum');

        $created = $this->postJson('/api/v1/pengaduan', [
            'instansi_id' => $instansi->instansi_id,
            'judul_pengaduan' => 'Lampu ruang kelas mati',
            'isi_pengaduan' => 'Mohon diperiksa.',
        ])->assertCreated()
            ->assertJsonMissingPath('data.status_pengaduan');
        $complaintId = $created->json('data.id_pengaduan');

        $this->assertDatabaseHas('pengaduans', [
            'id_pengaduan' => $complaintId,
            'status_pengaduan' => ComplaintStatus::AwaitingDelivery->value,
        ]);

        $this->travel(4)->minutes();
        $this->getJson('/api/v1/pengaduan/'.$complaintId)
            ->assertOk()
            ->assertJsonMissingPath('data.status_pengaduan');
        $this->actingAs($adminInstansi, 'sanctum');
        $this->getJson('/api/v1/instansi/pengaduan')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->travel(2)->minutes();
        $this->actingAs($mahasiswa, 'sanctum');
        $this->getJson('/api/v1/pengaduan/'.$complaintId)
            ->assertOk()
            ->assertJsonPath('data.status_pengaduan', ComplaintStatus::Sent->value);

        $this->assertDatabaseHas('pengaduans', [
            'id_pengaduan' => $complaintId,
            'status_pengaduan' => ComplaintStatus::Sent->value,
        ]);

        $this->actingAs($adminInstansi, 'sanctum');
        $this->getJson('/api/v1/instansi/pengaduan')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status_pengaduan', ComplaintStatus::Sent->value);
    }

    public function test_cancelled_complaints_do_not_use_the_monthly_limit_or_reach_admins(): void
    {
        $this->freezeTime();
        $mahasiswa = $this->createUser(UserRole::Mahasiswa->value);
        $instansi = Instansi::query()->create(['nama_instansi' => 'Biro Akademik']);
        $adminInstansi = $this->createUser(UserRole::AdminInstansi->value, [
            'instansi_id' => $instansi->instansi_id,
        ]);
        $this->actingAs($mahasiswa, 'sanctum');

        $created = $this->postJson('/api/v1/pengaduan', [
            'instansi_id' => $instansi->instansi_id,
            'judul_pengaduan' => 'Aduan dibatalkan',
            'isi_pengaduan' => 'Isi aduan.',
        ])->assertCreated();
        $complaintId = $created->json('data.id_pengaduan');

        $this->deleteJson('/api/v1/pengaduan/'.$complaintId)->assertNoContent();

        $this->postJson('/api/v1/pengaduan', [
            'instansi_id' => $instansi->instansi_id,
            'judul_pengaduan' => 'Aduan pengganti',
            'isi_pengaduan' => 'Isi aduan.',
        ])->assertCreated();

        $this->travel(6)->minutes();
        $this->actingAs($adminInstansi, 'sanctum');
        $this->getJson('/api/v1/instansi/pengaduan')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.judul_pengaduan', 'Aduan pengganti');
    }

    public function test_monthly_limits_are_separate_for_each_instansi(): void
    {
        $mahasiswa = $this->createUser(UserRole::Mahasiswa->value);
        $instansiA = Instansi::query()->create(['nama_instansi' => 'Biro Akademik']);
        $instansiB = Instansi::query()->create(['nama_instansi' => 'Sarana Prasarana']);
        $this->actingAs($mahasiswa, 'sanctum');

        foreach (range(1, 3) as $number) {
            $this->postJson('/api/v1/pengaduan', [
                'instansi_id' => $instansiA->instansi_id,
                'judul_pengaduan' => "Aduan A {$number}",
                'isi_pengaduan' => 'Isi aduan.',
            ])->assertCreated();
        }

        $this->postJson('/api/v1/pengaduan', [
            'instansi_id' => $instansiB->instansi_id,
            'judul_pengaduan' => 'Aduan B',
            'isi_pengaduan' => 'Isi aduan.',
        ])->assertCreated();
    }

    public function test_student_can_only_view_their_own_complaints(): void
    {
        $mahasiswa = $this->createUser(UserRole::Mahasiswa->value);
        $mahasiswaLain = $this->createUser(UserRole::Mahasiswa->value);
        $instansi = Instansi::query()->create(['nama_instansi' => 'Biro Akademik']);
        $pengaduanLain = $this->createComplaint($mahasiswaLain, $instansi);
        $this->actingAs($mahasiswa, 'sanctum');

        $this->getJson("/api/v1/pengaduan/{$pengaduanLain->id_pengaduan}")->assertNotFound();
    }

    public function test_student_can_edit_and_cancel_a_complaint_within_five_minutes(): void
    {
        $mahasiswa = $this->createUser(UserRole::Mahasiswa->value);
        $instansi = Instansi::query()->create(['nama_instansi' => 'Biro Akademik']);
        $pengaduan = $this->createComplaint($mahasiswa, $instansi);
        $this->actingAs($mahasiswa, 'sanctum');

        $this->patchJson("/api/v1/pengaduan/{$pengaduan->id_pengaduan}", [
            'judul_pengaduan' => 'Judul diperbarui',
        ])->assertOk()
            ->assertJsonPath('data.judul_pengaduan', 'Judul diperbarui');

        $this->deleteJson("/api/v1/pengaduan/{$pengaduan->id_pengaduan}")->assertNoContent();

        $this->assertDatabaseHas('pengaduans', [
            'id_pengaduan' => $pengaduan->id_pengaduan,
            'status_pengaduan' => 'dibatalkan',
        ]);
    }

    public function test_student_cannot_edit_or_cancel_a_complaint_after_five_minutes(): void
    {
        $mahasiswa = $this->createUser(UserRole::Mahasiswa->value);
        $instansi = Instansi::query()->create(['nama_instansi' => 'Biro Akademik']);
        $pengaduan = $this->createComplaint($mahasiswa, $instansi);
        $this->actingAs($mahasiswa, 'sanctum');
        $this->travel(6)->minutes();

        $this->patchJson("/api/v1/pengaduan/{$pengaduan->id_pengaduan}", [
            'judul_pengaduan' => 'Terlambat',
        ])->assertForbidden();
        $this->deleteJson("/api/v1/pengaduan/{$pengaduan->id_pengaduan}")->assertForbidden();

        $this->assertDatabaseHas('pengaduans', [
            'id_pengaduan' => $pengaduan->id_pengaduan,
            'status_pengaduan' => ComplaintStatus::Sent->value,
        ]);
    }

    public function test_admin_instansi_only_sees_matured_complaints_for_their_own_instansi_without_reporter_identity(): void
    {
        $instansi = Instansi::query()->create(['nama_instansi' => 'Biro Akademik']);
        $instansiLain = Instansi::query()->create(['nama_instansi' => 'Sarana Prasarana']);
        $admin = $this->createUser(UserRole::AdminInstansi->value, [
            'instansi_id' => $instansi->instansi_id,
        ]);
        $mahasiswa = $this->createUser(UserRole::Mahasiswa->value);
        $visible = $this->createComplaint($mahasiswa, $instansi, [
            'created_at' => now()->subMinutes(6),
        ]);
        $this->createComplaint($mahasiswa, $instansi, [
            'judul_pengaduan' => 'Masih dalam masa koreksi',
            'created_at' => now()->subMinutes(2),
        ]);
        $this->createComplaint($mahasiswa, $instansiLain, [
            'judul_pengaduan' => 'Milik instansi lain',
            'created_at' => now()->subMinutes(6),
        ]);
        $cancelled = $this->createComplaint($mahasiswa, $instansi, [
            'judul_pengaduan' => 'Aduan dibatalkan',
            'created_at' => now()->subMinutes(6),
            'status_pengaduan' => ComplaintStatus::Cancelled->value,
        ]);
        $this->actingAs($admin, 'sanctum');

        $this->getJson('/api/v1/instansi/pengaduan')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_pengaduan', $visible->id_pengaduan)
            ->assertJsonMissingPath('data.0.id_users')
            ->assertJsonMissingPath('data.0.user')
            ->assertJsonMissing(['id_pengaduan' => $cancelled->id_pengaduan]);
    }

    public function test_admin_pusat_can_filter_anonymous_complaint_monitoring_by_instansi(): void
    {
        $instansi = Instansi::query()->create(['nama_instansi' => 'Biro Akademik']);
        $instansiLain = Instansi::query()->create(['nama_instansi' => 'Sarana Prasarana']);
        $mahasiswa = $this->createUser(UserRole::Mahasiswa->value);
        $visible = $this->createComplaint($mahasiswa, $instansi, [
            'status_pengaduan' => ComplaintStatus::Sent->value,
        ]);
        $this->createComplaint($mahasiswa, $instansiLain, [
            'status_pengaduan' => ComplaintStatus::Sent->value,
        ]);
        $admin = $this->createUser(UserRole::AdminPusat->value);
        $this->actingAs($admin, 'sanctum');

        $this->getJson('/api/v1/admin/pengaduan?instansi_id='.$instansi->instansi_id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_pengaduan', $visible->id_pengaduan)
            ->assertJsonMissingPath('data.0.id_users')
            ->assertJsonMissingPath('data.0.user');
    }

    public function test_admin_pusat_can_create_admin_instansi_accounts_but_other_roles_cannot(): void
    {
        $instansi = Instansi::query()->create(['nama_instansi' => 'Biro Akademik']);
        $mahasiswa = $this->createUser(UserRole::Mahasiswa->value);
        $this->actingAs($mahasiswa, 'sanctum');

        $this->postJson('/api/v1/admin/admin-instansi', [])->assertForbidden();

        $adminPusat = $this->createUser(UserRole::AdminPusat->value);
        $this->actingAs($adminPusat, 'sanctum');

        $this->postJson('/api/v1/admin/admin-instansi', [
            'nama_depan' => 'Admin',
            'nomor_induk' => 'ADM-INST-001',
            'instansi_id' => $instansi->instansi_id,
            'password' => 'password-123',
            'role' => UserRole::AdminPusat->value,
        ])->assertCreated()
            ->assertJsonPath('data.role', UserRole::AdminInstansi->value)
            ->assertJsonMissingPath('data.password');

        $this->postJson('/api/v1/admin/admin-pusat', [
            'nama_depan' => 'Admin Pusat Baru',
            'nomor_induk' => 'ADM-PUSAT-002',
            'password' => 'password-123',
        ])->assertCreated()
            ->assertJsonPath('data.role', UserRole::AdminPusat->value)
            ->assertJsonMissingPath('data.password');
    }

    public function test_admin_pusat_can_manage_instansi(): void
    {
        $admin = $this->createUser(UserRole::AdminPusat->value);
        $this->actingAs($admin, 'sanctum');

        $created = $this->postJson('/api/v1/admin/instansi', [
            'nama_instansi' => 'Biro Akademik',
        ])->assertCreated()
            ->assertJsonPath('data.nama_instansi', 'Biro Akademik');
        $instansiId = $created->json('data.instansi_id');

        $this->getJson('/api/v1/instansi')->assertOk()->assertJsonCount(1, 'data');
        $this->patchJson("/api/v1/admin/instansi/{$instansiId}", [
            'nama_instansi' => 'Biro Akademik dan Kemahasiswaan',
        ])->assertOk()
            ->assertJsonPath('data.nama_instansi', 'Biro Akademik dan Kemahasiswaan');
        $this->getJson("/api/v1/instansi/{$instansiId}")
            ->assertOk()
            ->assertJsonPath('data.instansi_id', $instansiId);
        $this->deleteJson("/api/v1/admin/instansi/{$instansiId}")->assertNoContent();

        $this->assertDatabaseMissing('instansis', ['instansi_id' => $instansiId]);
    }

    public function test_instansi_cannot_be_deleted_while_complaints_reference_it(): void
    {
        $admin = $this->createUser(UserRole::AdminPusat->value);
        $instansi = Instansi::query()->create(['nama_instansi' => 'Biro Akademik']);
        $mahasiswa = $this->createUser(UserRole::Mahasiswa->value);
        $this->createComplaint($mahasiswa, $instansi);
        $this->actingAs($admin, 'sanctum');

        $this->deleteJson("/api/v1/admin/instansi/{$instansi->instansi_id}")
            ->assertConflict();

        $this->assertModelExists($instansi);
    }

    public function test_instansi_cannot_be_deleted_while_an_admin_is_assigned_to_it(): void
    {
        $adminPusat = $this->createUser(UserRole::AdminPusat->value);
        $instansi = Instansi::query()->create(['nama_instansi' => 'Biro Akademik']);
        $this->createUser(UserRole::AdminInstansi->value, [
            'instansi_id' => $instansi->instansi_id,
        ]);
        $this->actingAs($adminPusat, 'sanctum');

        $this->deleteJson('/api/v1/admin/instansi/'.$instansi->instansi_id)->assertConflict();

        $this->assertModelExists($instansi);
    }

    public function test_admin_cannot_delete_a_student_with_complaint_history(): void
    {
        $admin = $this->createUser(UserRole::AdminPusat->value);
        $mahasiswa = $this->createUser(UserRole::Mahasiswa->value);
        $instansi = Instansi::query()->create(['nama_instansi' => 'Biro Akademik']);
        $this->createComplaint($mahasiswa, $instansi);
        $this->actingAs($admin, 'sanctum');

        $this->deleteJson('/api/v1/admin/mahasiswa/'.$mahasiswa->id_users)->assertConflict();

        $this->assertModelExists($mahasiswa);
    }

    public function test_admin_cannot_delete_themselves_or_the_last_central_admin(): void
    {
        $admin = $this->createUser(UserRole::AdminPusat->value);
        $this->actingAs($admin, 'sanctum');

        $this->deleteJson('/api/v1/admin/admin-pusat/'.$admin->id_users)->assertConflict();

        $this->assertModelExists($admin);
    }

    public function test_first_central_admin_can_be_created_interactively_without_email_or_default_credentials(): void
    {
        $this->artisan('aduma:create-admin-pusat')
            ->expectsQuestion('Nama depan Admin Pusat', 'Ayu')
            ->expectsQuestion('Nama belakang Admin Pusat', 'Putri')
            ->expectsQuestion('Nomor induk Admin Pusat', 'ADM-BOOTSTRAP-001')
            ->expectsQuestion('Password (minimal 8 karakter)', 'StrongPass-2026')
            ->expectsQuestion('Ulangi password', 'StrongPass-2026')
            ->expectsOutputToContain('Akun Admin Pusat berhasil dibuat.')
            ->assertExitCode(0);

        $admin = User::query()->where('nomor_induk', 'ADM-BOOTSTRAP-001')->firstOrFail();

        $this->assertSame(UserRole::AdminPusat->value, $admin->role);
        $this->assertTrue(Hash::check('StrongPass-2026', $admin->password));
    }

    private function createUser(string $role, array $attributes = []): User
    {
        $identifier = fake()->unique()->numerify('########');

        return User::query()->create(array_merge([
            'role' => $role,
            'nama_depan' => 'Test',
            'nama_belakang' => 'User',
            'nim' => $role === UserRole::Mahasiswa->value ? $identifier : null,
            'nomor_induk' => $role === UserRole::Mahasiswa->value ? null : $identifier,
            'password' => Hash::make('password-123'),
        ], $attributes));
    }

    private function createComplaint(User $mahasiswa, Instansi $instansi, array $attributes = []): Pengaduan
    {
        $createdAt = $attributes['created_at'] ?? null;
        unset($attributes['created_at']);

        $pengaduan = Pengaduan::query()->create(array_merge([
            'id_users' => $mahasiswa->id_users,
            'instansi_id' => $instansi->instansi_id,
            'judul_pengaduan' => 'AC rusak',
            'isi_pengaduan' => 'AC ruang kelas tidak berfungsi.',
            'status_pengaduan' => ComplaintStatus::AwaitingDelivery->value,
        ], $attributes));

        if ($createdAt !== null) {
            $pengaduan->forceFill(['created_at' => $createdAt])->save();
        }

        return $pengaduan;
    }
}
