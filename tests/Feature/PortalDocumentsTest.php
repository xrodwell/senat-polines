<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PortalDocumentsTest extends TestCase
{
    protected function tearDown(): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory());
        parent::tearDown();
    }

    public function test_documents_page_renders_scrollable_document_container(): void
    {
        config(['services.backend_api.url' => 'http://example.test/api']);

        Http::fake([
            '*peraturan*' => Http::response([
                'data' => [
                    [
                        'id_peraturan' => 1,
                        'judul' => 'Peraturan Senat Uji',
                        'kategori' => 'Peraturan Senat',
                        'nomor_sk' => 'PER-SA/01/2026',
                        'tanggal_terbit' => '2026-05-01',
                        'tahap_pembentukan' => 'Disahkan',
                        'file_dokumen' => 'peraturan/uji.pdf',
                    ],
                    [
                        'id_peraturan' => 2,
                        'judul' => 'Draf Peraturan Tanpa Berkas',
                        'kategori' => 'Peraturan Senat',
                        'nomor_sk' => 'PER-SA/02/2026',
                        'tanggal_terbit' => '2026-06-01',
                        'tahap_pembentukan' => 'Harmonisasi',
                        'file_dokumen' => '',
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

        $this->get(route('portal.documents'))
            ->assertOk()
            ->assertSee('Dokumen Terbaru', false)
            ->assertSee('overflow-x-auto', false)
            ->assertSee('whitespace-nowrap rounded-full', false)
            ->assertSee('lg:overflow-y-auto', false)
            ->assertSee('lg:overscroll-contain', false)
            ->assertSee('Unduh PDF', false)
            ->assertSee('Belum tersedia', false)
            ->assertSee('bg-senat-primary text-white', false)
            ->assertDontSee('>Buka<', false);
    }
}
