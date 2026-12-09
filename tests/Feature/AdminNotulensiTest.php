<?php

namespace Tests\Feature;

use App\Livewire\AdminPreview;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminNotulensiTest extends TestCase
{
    public function test_risalah_notulensi_tab_renders_properly(): void
    {
        Livewire::withQueryParams(['tab' => 'Risalah & Notulensi Sidang'])
            ->test(AdminPreview::class)
            ->assertSet('active', 'Risalah & Notulensi Sidang')
            ->assertSee('Risalah &amp; Notulensi Sidang Senat Akademik', false)
            ->assertSee('API Backend Aktif')
            ->assertSee('+ Catat Notulensi Baru');
    }

    public function test_can_open_and_close_notulensi_form(): void
    {
        Livewire::withQueryParams(['tab' => 'Risalah & Notulensi Sidang'])
            ->test(AdminPreview::class)
            ->assertSet('isFormOpen', false)
            ->call('openNotulensiForm')
            ->assertSet('isFormOpen', true)
            ->assertSee('Pencatatan Notulensi Sidang Baru')
            ->call('closeNotulensiForm')
            ->assertSet('isFormOpen', false);
    }

    public function test_can_save_notulensi_via_livewire(): void
    {
        Http::fake([
            '*/notulensi' => Http::response([
                'id_notulensi' => 99,
                'id_rapat' => 1,
                'id_user' => 1,
                'isi_notulensi' => 'Testing catatan pembahasan sidang',
                'file_risalah' => 'test-file.pdf',
                'status' => 'dipertimbangkan',
            ], 201),
            '*/notulensi?all=1' => Http::response([
                [
                    'id_notulensi' => 99,
                    'id_rapat' => 1,
                    'id_user' => 1,
                    'isi_notulensi' => 'Testing catatan pembahasan sidang',
                    'file_risalah' => 'test-file.pdf',
                    'status' => 'dipertimbangkan',
                    'rapat' => ['nama_agenda' => 'Sidang Pleno Uji Coba', 'tempat' => 'Ruang 101'],
                    'user' => ['nama' => 'Tester User'],
                ],
            ], 200),
            '*' => Http::response([], 200),
        ]);

        Livewire::withQueryParams(['tab' => 'Risalah & Notulensi Sidang'])
            ->test(AdminPreview::class)
            ->call('openNotulensiForm')
            ->set('notulensiRapatId', 1)
            ->set('notulensiUserId', 1)
            ->set('notulensiIsi', 'Testing catatan pembahasan sidang')
            ->set('notulensiFile', 'test-file.pdf')
            ->set('notulensiStatus', 'dipertimbangkan')
            ->call('saveNotulensi')
            ->assertSet('isFormOpen', false)
            ->assertSee('Berhasil! Notulensi &amp; Risalah sidang baru sukses disimpan', false);
    }

    public function test_kartu_notulensi_menyediakan_tautan_pdf(): void
    {
        Livewire::withQueryParams(['tab' => 'Risalah & Notulensi Sidang'])
            ->test(AdminPreview::class)
            ->set('notulensiList', [
                [
                    'id_notulensi' => 7,
                    'status' => 'ditetapkan',
                    'isi_notulensi' => 'Hasil sidang pleno',
                    'rapat' => ['nama_agenda' => 'Sidang Pleno', 'tempat' => 'Ruang A'],
                    'user' => ['nama' => 'Budi'],
                ],
            ])
            ->assertSee('http://127.0.0.1:8001/api/notulensi/7/pdf')
            ->call('viewNotulensi', 7)
            ->assertSee('Unduh PDF Notulen');
    }

    public function test_filtering_and_searching_notulensi(): void
    {
        Livewire::withQueryParams(['tab' => 'Risalah & Notulensi Sidang'])
            ->test(AdminPreview::class)
            ->set('notulensiList', [
                [
                    'id_notulensi' => 1,
                    'status' => 'ditetapkan',
                    'isi_notulensi' => 'Catatan sidang anggaran disahkan',
                    'rapat' => ['nama_agenda' => 'Sidang Anggaran 2026', 'tempat' => 'Ruang A'],
                    'user' => ['nama' => 'Budi'],
                ],
                [
                    'id_notulensi' => 2,
                    'status' => 'dipertimbangkan',
                    'isi_notulensi' => 'Catatan sidang kurikulum dalam telaah',
                    'rapat' => ['nama_agenda' => 'Sidang Kurikulum MBKM', 'tempat' => 'Ruang B'],
                    'user' => ['nama' => 'Siti'],
                ],
            ])
            ->set('notulensiFilterStatus', 'ditetapkan')
            ->assertSee('Sidang Anggaran 2026')
            ->assertDontSee('Sidang Kurikulum MBKM')
            ->set('notulensiFilterStatus', 'all')
            ->set('notulensiSearch', 'Kurikulum')
            ->assertSee('Sidang Kurikulum MBKM')
            ->assertDontSee('Sidang Anggaran 2026');
    }

    public function test_kartu_notulensi_memakai_istilah_status_senat(): void
    {
        Livewire::withQueryParams(['tab' => 'Risalah & Notulensi Sidang'])
            ->test(AdminPreview::class)
            ->set('notulensiList', [
                [
                    'id_notulensi' => 11,
                    'status' => 'ditetapkan',
                    'isi_notulensi' => 'Risalah pleno yang sudah ditetapkan',
                    'rapat' => ['nama_agenda' => 'Sidang Penetapan', 'tempat' => 'Ruang A'],
                    'user' => ['nama' => 'Budi'],
                ],
                [
                    'id_notulensi' => 12,
                    'status' => 'dipertimbangkan',
                    'isi_notulensi' => 'Risalah pleno yang masih dipertimbangkan',
                    'rapat' => ['nama_agenda' => 'Sidang Pertimbangan', 'tempat' => 'Ruang B'],
                    'user' => ['nama' => 'Siti'],
                ],
                [
                    'id_notulensi' => 13,
                    'status' => 'dikembalikan',
                    'isi_notulensi' => 'Risalah pleno yang dikembalikan untuk perbaikan',
                    'rapat' => ['nama_agenda' => 'Sidang Perbaikan', 'tempat' => 'Ruang C'],
                    'user' => ['nama' => 'Rina'],
                ],
            ])
            ->assertSee('Risalah Ditetapkan')
            ->assertSee('Dipertimbangkan')
            ->assertSee('Dikembalikan')
            ->assertDontSee('Risalah Disahkan');
    }

    public function test_notulensi_form_shows_file_upload_without_manual_textarea(): void
    {
        Livewire::withQueryParams(['tab' => 'Risalah & Notulensi Sidang'])
            ->test(AdminPreview::class)
            ->call('openNotulensiForm')
            ->assertSet('isFormOpen', true)
            ->assertSee('Berkas Dokumen Notulensi')
            ->assertSee('Klik untuk memilih berkas notulensi dari File Manager')
            ->assertDontSee('Hasil Transkripsi Otomatis');
    }

    public function test_can_save_notulensi_with_uploaded_file_without_manual_typing(): void
    {
        Storage::fake('public');

        $capturedPayload = null;
        Http::fake(function ($request) use (&$capturedPayload) {
            if ($request->method() === 'POST' && str_ends_with($request->url(), '/notulensi')) {
                $capturedPayload = $request->data();

                return Http::response([
                    'id_notulensi' => 101,
                    'id_rapat' => 1,
                    'id_user' => 1,
                    'isi_notulensi' => $capturedPayload['isi_notulensi'] ?? '',
                    'file_risalah' => $capturedPayload['file_risalah'] ?? '',
                    'status' => 'dipertimbangkan',
                ], 201);
            }

            if (str_contains($request->url(), '/notulensi?all=1')) {
                return Http::response([
                    [
                        'id_notulensi' => 101,
                        'id_rapat' => 1,
                        'id_user' => 1,
                        'isi_notulensi' => $capturedPayload['isi_notulensi'] ?? '',
                        'file_risalah' => $capturedPayload['file_risalah'] ?? '',
                        'status' => 'dipertimbangkan',
                        'rapat' => ['nama_agenda' => 'Sidang Pleno Upload', 'tempat' => 'Ruang Senat'],
                        'user' => ['nama' => 'Administrator Senat'],
                    ],
                ], 200);
            }

            return Http::response([], 200);
        });

        $file = UploadedFile::fake()->create('risalah-sidang-desember.pdf', 128, 'application/pdf');

        Livewire::withQueryParams(['tab' => 'Risalah & Notulensi Sidang'])
            ->test(AdminPreview::class)
            ->call('openNotulensiForm')
            ->set('notulensiRapatId', 1)
            ->set('notulensiUserId', 1)
            ->set('notulensiUpload', $file)
            ->assertSet('notulensiUploadName', 'risalah-sidang-desember.pdf')
            ->call('saveNotulensi')
            ->assertSet('isFormOpen', false)
            ->assertSee('Berhasil! Notulensi &amp; Risalah sidang baru sukses disimpan', false);

        $this->assertNotNull($capturedPayload);
        $this->assertStringStartsWith('/notulensi-files/notulensi-', $capturedPayload['file_risalah']);
        $this->assertStringEndsWith('.pdf', $capturedPayload['file_risalah']);
        $this->assertSame('Dokumen risalah sidang terlampir: risalah-sidang-desember.pdf.', $capturedPayload['isi_notulensi']);

        $storedRelativePath = 'notulensi/' . basename($capturedPayload['file_risalah']);
        Storage::disk('public')->assertExists($storedRelativePath);

        $this->get($capturedPayload['file_risalah'])->assertOk();
    }
}
