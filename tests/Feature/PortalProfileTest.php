<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PortalProfileTest extends TestCase
{
    protected function tearDown(): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory());
        parent::tearDown();
    }

    public function test_admin_profile_shows_jabatan_and_unit_without_confusing_organ_label(): void
    {
        config(['services.backend_api.url' => 'http://example.test/api']);

        Http::fake([
            '*periode-senat*' => Http::response([
                'status' => 'success',
                'data' => [
                    ['id_periode_senat' => 1, 'nama_periode' => '2026–2030', 'is_active' => true],
                ],
            ]),
            '*committees*' => Http::response(['data' => []]),
            '*struktur-organisasi*' => Http::response(['data' => []]),
            '*' => Http::response(['data' => []]),
        ]);

        session([
            'auth_token' => 'test-token-admin',
            'auth_token_checked_at' => time(),
            'auth_user' => ['id_user' => 1, 'nama' => 'Administrator Senat', 'role' => 'admin', 'nim_nip' => 'admin', 'email' => 'admin@senat.test'],
            'auth_user_id' => 1,
            'auth_user_name' => 'Administrator Senat',
            'auth_user_nip' => 'admin',
            'auth_user_email' => 'admin@senat.test',
            'auth_user_role' => 'admin',
        ]);

        $this->get(route('portal.profile'))
            ->assertOk()
            ->assertSee('Jabatan', false)
            ->assertSee('Komisi / Unit', false)
            ->assertSee('Administrator Sistem', false)
            ->assertSee('Pengelola Portal Senat', false)
            ->assertSee('Tingkat Kehadiran Anda', false)
            ->assertSee('Belum ada riwayat presensi', false)
            ->assertSee('Agenda mendatang', false)
            ->assertSee('Lihat Rekap Kehadiran', false)
            ->assertDontSee('Keanggotaan Komisi', false)
            ->assertDontSee('Halaman ini menyiapkan area', false)
            ->assertDontSee('>Organ<', false)
            ->assertDontSee('Sekretariat Senat', false);
    }

    public function test_member_profile_uses_database_committees_leadership_and_active_period(): void
    {
        config(['services.backend_api.url' => 'http://example.test/api']);

        Http::fake([
            '*periode-senat*' => Http::response([
                'status' => 'success',
                'data' => [
                    ['id_periode_senat' => 2, 'nama_periode' => '2027–2031', 'is_active' => true],
                ],
            ]),
            '*struktur-organisasi*' => Http::response([
                'data' => [
                    [
                        'jabatan' => 'Ketua Senat',
                        'enrollment' => [
                            'user' => [
                                'id_user' => 10,
                                'nama' => 'Dr. Sukamto, S.Kom., M.T.',
                                'nim_nip' => '197101172003121001',
                                'email' => 'sukamto@polines.ac.id',
                            ],
                            'komisi' => [
                                'deskripsi' => 'Memimpin persidangan pleno Senat Polines.',
                            ],
                        ],
                    ],
                ],
            ]),
            '*committees*' => Http::response([
                'data' => [
                    [
                        'id' => 1,
                        'code' => 'KOM-I',
                        'name' => 'Komisi Pendidikan dan Pengajaran',
                        'lead' => 'Tri Yudantoro, S.Kom., M.Kom.',
                        'secretary' => 'Iwan Budiyono, S.E., M.Si., Ak.',
                        'focus' => 'Kebijakan dan norma akademik Polines.',
                        'members_count' => 1,
                        'members' => [
                            [
                                'id_user' => 12,
                                'nama' => 'Tri Yudantoro, S.Kom., M.Kom.',
                                'nim_nip' => '196810252000121001',
                                'email' => 'tri.yudantoro@polines.ac.id',
                                'jabatan' => 'Ketua',
                            ],
                        ],
                    ],
                ],
            ]),
            '*anggota-rapat*' => Http::response([
                ['id_undangan' => 1, 'id_rapat' => 1, 'id_user' => 12, 'status_kehadiran' => 'Hadir', 'waktu_presensi' => '2026-10-01 09:05:00'],
                ['id_undangan' => 2, 'id_rapat' => 2, 'id_user' => 12, 'status_kehadiran' => 'Hadir', 'waktu_presensi' => null],
                ['id_undangan' => 3, 'id_rapat' => 3, 'id_user' => 12, 'status_kehadiran' => 'Tidak Hadir', 'waktu_presensi' => null],
                // Undangan milik user lain tidak boleh ikut terhitung
                ['id_undangan' => 4, 'id_rapat' => 1, 'id_user' => 10, 'status_kehadiran' => 'Hadir', 'waktu_presensi' => '2026-10-01 09:01:00'],
            ]),
            '*' => Http::response(['data' => []]),
        ]);

        session([
            'auth_token' => 'test-token-member',
            'auth_token_checked_at' => time(),
            'auth_user' => ['id_user' => 12, 'nama' => 'Tri Yudantoro, S.Kom., M.Kom.', 'role' => 'anggota', 'nim_nip' => '196810252000121001', 'email' => 'tri.yudantoro@polines.ac.id'],
            'auth_user_id' => 12,
            'auth_user_name' => 'Tri Yudantoro, S.Kom., M.Kom.',
            'auth_user_nip' => '196810252000121001',
            'auth_user_email' => 'tri.yudantoro@polines.ac.id',
            'auth_user_role' => 'anggota',
        ]);

        $this->get(route('portal.profile'))
            ->assertOk()
            ->assertSee('Ketua Komisi I', false)
            ->assertSee('Komisi Pendidikan dan Pengajaran', false)
            ->assertSee('2027–2031', false)
            ->assertSee('67%', false)
            ->assertSee('2/3', false)
            ->assertDontSee('Pimpinan Senat', false)
            ->assertDontSee('>Organ<', false);

        session([
            'auth_user' => ['id_user' => 10, 'nama' => 'Dr. Sukamto, S.Kom., M.T.', 'role' => 'anggota', 'nim_nip' => '197101172003121001', 'email' => 'sukamto@polines.ac.id'],
            'auth_user_id' => 10,
            'auth_user_name' => 'Dr. Sukamto, S.Kom., M.T.',
            'auth_user_nip' => '197101172003121001',
            'auth_user_email' => 'sukamto@polines.ac.id',
        ]);

        $this->get(route('portal.profile'))
            ->assertOk()
            ->assertSee('Ketua Senat', false)
            ->assertSee('Pimpinan Senat', false)
            ->assertSee('100%', false)
            ->assertSee('1/1', false)
            ->assertDontSee('Sekretaris Senat', false);
    }

    public function test_profile_falls_back_gracefully_when_backend_is_unavailable(): void
    {
        config(['services.backend_api.url' => 'http://example.test/api']);
        Http::fake(['*' => Http::response([], 503)]);

        session([
            'auth_token' => 'test-token-member',
            'auth_token_checked_at' => time(),
            'auth_user' => ['id_user' => 99, 'nama' => 'Dosen Uji', 'role' => 'anggota', 'nim_nip' => '19990001', 'email' => 'dosen@polines.ac.id'],
            'auth_user_id' => 99,
            'auth_user_name' => 'Dosen Uji',
            'auth_user_nip' => '19990001',
            'auth_user_email' => 'dosen@polines.ac.id',
            'auth_user_role' => 'anggota',
        ]);

        $this->get(route('portal.profile'))
            ->assertOk()
            ->assertSee('Anggota Senat', false)
            ->assertSee('Senat Akademik Polines', false);
    }
}
