<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PortalAspirationsTest extends TestCase
{
    protected function tearDown(): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory());
        parent::tearDown();
    }

    public function test_aspirations_page_renders_live_pipeline_counts_scrollable_list_and_active_drafts(): void
    {
        config(['services.backend_api.url' => 'http://example.test/api']);

        Http::fake([
            '*aspirasi*' => Http::response([
                'data' => [
                    [
                        'id_aspirasi' => 10,
                        'isi_aspirasi' => '[Perbaikan WiFi] Koneksi di gedung kuliah lambat.',
                        'status' => 'pending',
                        'anonim' => false,
                        'tanggal_dibuat' => '2026-11-19 10:42:00',
                        'user' => ['nama' => 'Mahasiswa Uji'],
                        'kategori' => ['nama_kategori' => 'Fasilitas'],
                    ],
                    [
                        'id_aspirasi' => 11,
                        'isi_aspirasi' => 'Evaluasi ruang praktikum lab.',
                        'status' => 'diproses',
                        'anonim' => true,
                        'tanggal_dibuat' => '2026-11-20 09:00:00',
                        'kategori' => ['nama_kategori' => 'Akademik'],
                    ],
                ],
            ]),
            '*peraturan*' => Http::response([
                'data' => [
                    [
                        'id_peraturan' => 1,
                        'judul' => 'Pedoman Penyusunan Naskah Akademik',
                        'kategori' => 'SOP Akademik',
                        'nomor_sk' => 'SOP-SA/03/POLINES/2026',
                        'tanggal_terbit' => '2026-03-01',
                        'tahap_pembentukan' => 'Harmonisasi',
                        'file_dokumen' => 'peraturan/sop.pdf',
                    ],
                    [
                        'id_peraturan' => 2,
                        'judul' => 'Peraturan Kode Etik Dosen',
                        'kategori' => 'Peraturan Senat',
                        'nomor_sk' => 'PER-SA/02/POLINES/2026',
                        'tanggal_terbit' => '2026-04-01',
                        'tahap_pembentukan' => 'Disahkan',
                        'file_dokumen' => 'peraturan/kode-etik.pdf',
                    ],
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

        $this->get(route('portal.aspirations'))
            ->assertOk()
            ->assertSee('Alur Legislasi Senat', false)
            ->assertDontSee('Smart legislative pipeline', false)
            ->assertSee('2 produk hukum tercatat', false)
            ->assertSee('1 draf aktif', false)
            ->assertSee('Pedoman Penyusunan Naskah Akademik', false)
            ->assertSee('Perbaikan WiFi', false)
            ->assertSee('xl:items-start', false)
            ->assertSee('lg:overflow-y-auto', false)
            ->assertSee('w-full justify-center', false);
    }
}
