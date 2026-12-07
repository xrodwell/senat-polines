<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use App\Repositories\Api\ApiMeetingRepository;
use Tests\TestCase;

class PortalMinutesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Cache statis repository rapat harus kosong agar data rapat pada
        // test ini tidak tertukar dengan test sebelumnya.
        ApiMeetingRepository::clearCache();

        // Mulai dari factory HTTP yang bersih agar stub dari test lain
        // tidak menutupi fake pada test ini.
        Http::swap(new \Illuminate\Http\Client\Factory());
    }

    protected function tearDown(): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory());
        parent::tearDown();
    }

    public function test_minutes_page_renders_clean_layout_with_document_upload_instead_of_personal_notes(): void
    {
        config(['services.backend_api.url' => 'http://example.test/api']);

        Http::fake([
            '*/rapat/5/lampiran' => Http::response([
                [
                    'id_lampiran' => 88,
                    'id_rapat' => 5,
                    'id_user' => 12,
                    'nama' => 'telaah-kurikulum.docx',
                    'ukuran' => 12800,
                    'url' => 'http://example.test/uploads/rapat/5/telaah-kurikulum.docx',
                    'created_at' => '2026-10-08T10:00:00Z',
                ],
                [
                    'id_lampiran' => 89,
                    'id_rapat' => 5,
                    'id_user' => 99,
                    'nama' => 'lampiran-orang-lain.pdf',
                    'ukuran' => 8000,
                    'url' => 'http://example.test/uploads/rapat/5/lampiran-orang-lain.pdf',
                    'created_at' => '2026-10-08T11:00:00Z',
                ],
            ]),
            '*rapat*' => Http::response([
                'data' => [
                    [
                        'id_rapat' => 5,
                        'nama_agenda' => 'Sidang Pleno Pembukaan Prodi Magister',
                        'tanggal' => '2026-10-07',
                        'waktu' => '10:00:00',
                        'tempat' => 'Ruang Sidang Utama',
                        'status' => 'Sedang Berlangsung',
                        'id_jenis_rapat' => 1,
                    ],
                ],
            ]),
            '*notulensi*' => Http::response([
                [
                    'id_notulensi' => 9,
                    'id_rapat' => 5,
                    'id_user' => 12,
                    'isi_notulensi' => 'Sidang menyetujui pembukaan prodi magister terapan.',
                    'status' => 'ditetapkan',
                    'rekomendasi_keputusan' => 'Penetapan',
                    'berkas_pdf_url' => 'http://example.test/api/notulensi/9/pdf',
                ],
            ]),
            '*' => Http::response(['data' => []]),
        ]);

        session([
            'auth_token' => 'test-token-member',
            'auth_token_checked_at' => time(),
            'auth_user' => ['id_user' => 12, 'nama' => 'Anggota Uji', 'role' => 'anggota'],
            'auth_user_id' => 12,
            'auth_user_name' => 'Anggota Uji',
            'auth_user_role' => 'anggota',
        ]);

        $this->get(route('portal.minutes'))
            ->assertOk()
            ->assertSee('Daftar Notulensi &amp; Unggahan Anda', false)
            ->assertSee('Semua Notulensi', false)
            ->assertSee('Unggahan Anda', false)
            ->assertSee('telaah-kurikulum.docx', false)
            ->assertDontSee('lampiran-orang-lain.pdf', false)
            ->assertSee('Unggah Notulensi Pribadi', false)
            ->assertSee('Notulensi Pribadi Anda (Rapat Ini)', false)
            ->assertSee('.doc,.docx,.pdf,.xls,.xlsx,.ppt,.pptx', false)
            ->assertSee('Unduh Risalah PDF', false)
            ->assertSee('bg-senat-primary', false)
            ->assertSee('Sidang Pleno Pembukaan Prodi Magister', false)
            ->assertDontSee('Catatan Pribadi', false)
            ->assertDontSee('Langkah 1 &mdash; Pilih Rapat', false);
    }

    public function test_member_can_upload_word_document_to_meeting_lampiran_proxy(): void
    {
        config(['services.backend_api.url' => 'http://example.test/api']);

        Http::fake([
            '*/rapat/5/lampiran' => Http::response([
                'id_lampiran' => 77,
                'id_rapat' => 5,
                'id_user' => 12,
                'nama' => 'draf-masukan-senat.docx',
                'url' => 'http://example.test/uploads/rapat/5/draf-masukan-senat.docx',
                'ukuran' => 24576,
            ], 201),
        ]);

        session([
            'auth_token' => 'test-token-member',
            'auth_token_checked_at' => time(),
            'auth_user' => ['id_user' => 12, 'nama' => 'Anggota Uji', 'role' => 'anggota'],
            'auth_user_id' => 12,
            'auth_user_name' => 'Anggota Uji',
            'auth_user_role' => 'anggota',
        ]);

        $docx = UploadedFile::fake()->create(
            'draf-masukan-senat.docx',
            24,
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        );

        $this->postJson(route('portal.attendance.lampiran.store', ['rapat' => 5]), [
            'file' => $docx,
        ])
            ->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('lampiran.nama', 'draf-masukan-senat.docx');
    }
}
