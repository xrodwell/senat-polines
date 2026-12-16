<?php

namespace Tests\Feature;

use App\Repositories\Api\ApiMeetingRepository;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PortalAgendaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        ApiMeetingRepository::clearCache();
    }
    protected function tearDown(): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory());
        parent::tearDown();
    }

    public function test_agenda_page_requires_selecting_meeting_before_showing_camera_and_uses_personal_attendance(): void
    {
        config(['services.backend_api.url' => 'http://example.test/api']);

        Http::fake([
            '*anggota-rapat*' => Http::response([
                ['id_undangan' => 1, 'id_rapat' => 5, 'id_user' => 12, 'status_kehadiran' => 'Menunggu', 'waktu_presensi' => null],
                ['id_undangan' => 2, 'id_rapat' => 4, 'id_user' => 12, 'status_kehadiran' => 'Hadir', 'waktu_presensi' => '2026-10-10 09:00:00'],
            ]),
            '*rapat/active*' => Http::response([
                'success' => true,
                'data' => [
                    'id_rapat' => 5,
                    'nama_agenda' => 'Sidang Pleno Kurikulum 2026',
                    'jenis_rapat' => 'Rapat Pleno',
                    'tanggal' => '2026-11-11',
                    'waktu' => '09:00:00',
                    'tempat' => 'Ruang Sidang Utama',
                    'status' => 'Sedang Berlangsung',
                    'kuorum' => ['total_invited' => 30, 'present_count' => 25],
                ],
            ]),
            '*rapat*' => Http::response([
                'data' => [
                    [
                        'id_rapat' => 5,
                        'nama_agenda' => 'Sidang Pleno Kurikulum 2026',
                        'tanggal' => '2026-11-11',
                        'waktu' => '09:00:00',
                        'tempat' => 'Ruang Sidang Utama',
                        'status' => 'Sedang Berlangsung',
                        'id_jenis_rapat' => 1,
                        'organizer' => 'Senat',
                        'anggota_rapats_count' => 30,
                        'hadir_count' => 25,
                    ],
                ],
            ]),
            '*' => Http::response(['data' => []]),
        ]);

        session([
            'auth_token' => 'test-token-member',
            'auth_token_checked_at' => time(),
            'auth_user' => ['id_user' => 12, 'nama' => 'Tri Yudantoro', 'nim_nip' => '196810252000121001', 'role' => 'anggota'],
            'auth_user_id' => 12,
            'auth_user_name' => 'Tri Yudantoro',
            'auth_user_nip' => '196810252000121001',
            'auth_user_role' => 'anggota',
        ]);

        $this->get(route('portal.agenda'))
            ->assertOk()
            ->assertSee('Hari Ini', false)
            ->assertSee('Riwayat Rapat', false)
            ->assertSee('Sidang Pleno Kurikulum 2026', false)
            ->assertSee('Belum ada riwayat rapat yang mengundang Anda.', false)
            ->assertSee(route('portal.agenda.presensi', ['rapat' => 5]), false)
            ->assertDontSee('19700001', false);

        $this->get(route('portal.agenda.presensi', ['rapat' => 5]))
            ->assertOk()
            ->assertSee('Sidang Pleno Kurikulum 2026', false)
            ->assertSee('Ajukan Izin', false)
            ->assertSee('Buka Kamera Live', false);
    }

    public function test_agenda_hari_ini_tab_shows_meeting_only_when_scheduled_today(): void
    {
        config(['services.backend_api.url' => 'http://example.test/api']);
        $today = now()->toDateString();

        Http::fake([
            '*anggota-rapat*' => Http::response([]),
            '*rapat/active*' => Http::response(['data' => null], 404),
            '*rapat*' => Http::response([
                'data' => [
                    [
                        'id_rapat' => 9,
                        'nama_agenda' => 'Sidang Pleno Khusus Hari Ini',
                        'tanggal' => $today,
                        'waktu' => '10:00:00',
                        'tempat' => 'Ruang Senat',
                        'status' => 'Sedang Berlangsung',
                        'id_jenis_rapat' => 1,
                    ],
                ],
            ]),
            '*' => Http::response(['data' => []]),
        ]);

        session([
            'auth_token' => 'test-token-member',
            'auth_token_checked_at' => time(),
            'auth_user' => ['id_user' => 12, 'nama' => 'Tri Yudantoro', 'nim_nip' => '196810252000121001', 'role' => 'anggota'],
            'auth_user_id' => 12,
            'auth_user_name' => 'Tri Yudantoro',
            'auth_user_nip' => '196810252000121001',
            'auth_user_role' => 'anggota',
        ]);

        $this->get(route('portal.agenda'))
            ->assertOk()
            ->assertSee('Sidang Pleno Khusus Hari Ini', false)
            ->assertDontSee('Tidak ada jadwal rapat hari ini yang mengundang Anda.', false);
    }
}
