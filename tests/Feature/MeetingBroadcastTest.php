<?php

namespace Tests\Feature;

use App\Livewire\AdminPreview;
use App\Services\MeetingBroadcastService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class MeetingBroadcastTest extends TestCase
{
    public function test_broadcast_service_generates_exact_format(): void
    {
        $service = app(MeetingBroadcastService::class);

        $meeting = [
            'title' => 'Rapat Badan Pekerja',
            'organizer' => 'Badan Pekerja',
            'date' => '2026-11-11',
            'time' => '19.30 WIB s.d selesai',
            'room' => 'Ruang Senat Akademik',
        ];

        $recipient = [
            'nama' => 'Dr. SUKAMTO , S.Kom., M.T.',
            'nim_nip' => '197101172003121001',
        ];

        $text = $service->generateMessageText($meeting, $recipient, false);

        $this->assertStringContainsString('POLINES: Yth. *Dr. SUKAMTO , S.Kom., M.T.*', $text);
        $this->assertStringContainsString('Politeknik Negeri Semarang', $text);
        $this->assertStringContainsString('Mengharap kehadiran Bapak/Ibu/Saudara pada :', $text);
        $this->assertStringContainsString('Hari, Tanggal : Rabu, 11 November 2026', $text);
        $this->assertStringContainsString('Pukul : 19.30 WIB s.d selesai', $text);
        $this->assertStringContainsString('Tempat : Ruang Senat Akademik', $text);
        $this->assertStringContainsString('Agenda : Rapat Badan Pekerja', $text);
        $this->assertStringContainsString('Atas perhatian dan kehadirannya, kami sampaikan terima kasih.', $text);
        $this->assertStringContainsString('Ketua Badan Pekerja,', $text);
        $this->assertStringContainsString('*ANDI SETIAWAN , S.E., M.M.*', $text);
    }

    public function test_creating_meeting_sends_broadcast_email(): void
    {
        Mail::fake();
        Http::fake([
            '*/rapat' => Http::response(['data' => ['id_rapat' => 88]], 201),
            '*/rapat/*' => Http::response(['data' => ['id_rapat' => 88]], 200),
            '*' => Http::response([], 200),
        ]);

        $component = Livewire::test(AdminPreview::class)
            ->call('select', 'Jadwal & Agenda Sidang')
            ->set('newMeetingTitle', 'Sidang Penetapan Visi Misi')
            ->set('newMeetingOrganizer', 'Badan Pekerja')
            ->set('newMeetingType', 'Panitia kerja, badan pekerja')
            ->set('newMeetingDate', '2026-11-20')
            ->set('newMeetingStartTime', '09:00')
            ->set('newMeetingEndTime', '12:00')
            ->set('newMeetingUntilFinished', false)
            ->call('createNewMeeting');

        $this->assertStringContainsString('broadcast email undangan telah dikirim', $component->get('flashMessage'));

        Mail::assertSentCount(count($component->get('selectedLecturerIds')));
    }

    public function test_preview_and_manual_broadcast_email(): void
    {
        Mail::fake();
        Http::fake([
            '*' => Http::response([], 200),
        ]);

        $component = Livewire::test(AdminPreview::class)
            ->call('select', 'Jadwal & Agenda Sidang');

        $meetings = $component->get('availableMeetings');
        $this->assertNotEmpty($meetings);
        $targetId = $meetings[0]['id'] ?? 1;

        $component->call('previewBroadcast', $targetId)
            ->assertSet('broadcastModalMeetingId', (int) $targetId)
            ->assertSee('Pratinjau Broadcast Email Undangan')
            ->assertSee('POLINES: Yth.')
            ->call('sendBroadcastEmail', $targetId)
            ->assertSet('broadcastModalMeetingId', null);

        $this->assertStringContainsString('berhasil dikirim', $component->get('flashMessage'));
    }

    public function test_resolve_leader_handles_roman_numerals_accurately(): void
    {
        $service = app(MeetingBroadcastService::class);

        $this->assertSame('Ketua Komisi I', $service->resolveLeaderForOrganizer('Komisi I')['title']);
        $this->assertSame('Ketua Komisi II', $service->resolveLeaderForOrganizer('Komisi II')['title']);
        $this->assertSame('Ketua Komisi III', $service->resolveLeaderForOrganizer('Komisi III')['title']);
        $this->assertSame('Ketua Komisi IV', $service->resolveLeaderForOrganizer('Komisi IV')['title']);
        $this->assertSame('Ketua Komisi V', $service->resolveLeaderForOrganizer('Komisi V')['title']);
        $this->assertSame('Ketua Senat', $service->resolveLeaderForOrganizer('Senat')['title']);
    }

    public function test_creating_meeting_uses_lecturer_email_from_backend_api(): void
    {
        Mail::fake();
        Http::fake([
            '*/user*' => Http::response([
                [
                    'id_user' => 99,
                    'nama' => 'Dosen Baru Senat',
                    'nim_nip' => '199001012020011001',
                    'email' => 'custom.dosen@polines.ac.id',
                    'role' => 'anggota',
                    'komisi' => 'Komisi I',
                ],
            ], 200),
            '*/rapat' => Http::response(['data' => ['id_rapat' => 89]], 201),
            '*/rapat/*' => Http::response(['data' => ['id_rapat' => 89]], 200),
            '*' => Http::response([], 200),
        ]);

        Livewire::test(AdminPreview::class)
            ->call('select', 'Jadwal & Agenda Sidang')
            ->set('newMeetingTitle', 'Sidang Komisi I')
            ->set('newMeetingRoom', 'Ruang Sidang 1')
            ->set('selectedLecturerIds', [99])
            ->call('createNewMeeting');

        Mail::assertSent(\App\Mail\MeetingInvitationMail::class, function ($mail) {
            return $mail->hasTo('custom.dosen@polines.ac.id');
        });
    }

    public function test_meeting_invitation_mail_escapes_html_characters(): void
    {
        $mailable = new \App\Mail\MeetingInvitationMail(
            bodyContent: 'Plain body',
            meetingSubject: '[UNDANGAN] Sidang <script>alert(1)</script>',
            meeting: [
                'title' => 'Rapat & Evaluasi <b>Kurikulum</b>',
                'organizer' => 'Komisi 1',
                'type' => 'Komisi',
                'date_formatted' => 'Rabu, 11 November 2026',
                'time' => '09:00 - 12:00 WIB',
                'room' => 'Ruang A & B',
            ],
            recipient: ['nama' => 'Dr. <Test>'],
            isUpdate: false,
        );

        $rendered = $mailable->render();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $rendered);
        $this->assertStringNotContainsString('<b>Kurikulum</b>', $rendered);
        $this->assertStringContainsString('Rapat &amp; Evaluasi &lt;b&gt;Kurikulum&lt;/b&gt;', $rendered);
    }

    public function test_save_meeting_sends_auth_token_and_broadcasts(): void
    {
        Mail::fake();
        Http::fake([
            '*/rapat/*' => Http::response(['data' => ['id_rapat' => 10]], 200),
            '*/rapat' => Http::response(['data' => ['id_rapat' => 10]], 201),
            '*' => Http::response([], 200),
        ]);

        session(['auth_token' => 'test-secret-token']);

        Livewire::test(AdminPreview::class)
            ->call('select', 'Jadwal & Agenda Sidang')
            ->set('editingMeetingId', 10)
            ->set('meetingTitle', 'Sidang Update Token')
            ->set('meetingRoom', 'Ruang Senat')
            ->call('saveMeeting', 'Terjadwal');

        Http::assertSent(function ($request) {
            return $request->method() === 'PUT'
                && str_contains($request->url(), '/rapat/10')
                && $request->hasHeader('Authorization', 'Bearer test-secret-token');
        });

        Mail::assertSent(\App\Mail\MeetingInvitationMail::class);
    }
}
