<?php

namespace App\Services;

use App\Mail\MeetingInvitationMail;
use App\Support\SenatDirectory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class MeetingBroadcastService
{
    /**
     * Tentukan ketua dan jabatan penandatangan berdasarkan penyelenggara sidang.
     *
     * @return array{title: string, name: string}
     */
    public function resolveLeaderForOrganizer(string $organizer): array
    {
        $organizerLower = strtolower(trim($organizer));

        if (preg_match('/\b(?:badan\s+pekerja|bp)\b/i', $organizerLower) === 1) {
            return [
                'title' => 'Ketua Badan Pekerja',
                'name' => 'ANDI SETIAWAN , S.E., M.M.',
            ];
        }

        if (preg_match('/\bkomisi\s*(?:v|5)\b/i', $organizerLower) === 1) {
            return [
                'title' => 'Ketua Komisi V',
                'name' => 'Drs. AHMAD MUSTOFA , M.Ag.',
            ];
        }

        if (preg_match('/\bkomisi\s*(?:iv|4)\b/i', $organizerLower) === 1) {
            return [
                'title' => 'Ketua Komisi IV',
                'name' => 'Dr. AMIN SUHARJONO , S.T., M.T.',
            ];
        }

        if (preg_match('/\bkomisi\s*(?:iii|3)\b/i', $organizerLower) === 1) {
            return [
                'title' => 'Ketua Komisi III',
                'name' => 'Ir. RILES MELVY WATTIMENA , M.T., IPP.',
            ];
        }

        if (preg_match('/\bkomisi\s*(?:ii|2)\b/i', $organizerLower) === 1) {
            return [
                'title' => 'Ketua Komisi II',
                'name' => 'Dr. JUMI , S.Kom., M.Kom.',
            ];
        }

        if (preg_match('/\bkomisi\s*(?:i|1)\b/i', $organizerLower) === 1) {
            return [
                'title' => 'Ketua Komisi I',
                'name' => 'TRI YUDANTORO , S.Kom., M.Kom.',
            ];
        }

        return [
            'title' => 'Ketua Senat',
            'name' => 'Dr. Sukamto, S.Kom., M.T.',
        ];
    }

    /**
     * Format tanggal rapat dalam bahasa Indonesia (contoh: Rabu, 11 November 2026).
     */
    public function formatIndonesianDate(?string $dateStr): string
    {
        try {
            if (empty($dateStr)) {
                return Carbon::now()->locale('id')->isoFormat('dddd, D MMMM YYYY');
            }
            return Carbon::parse($dateStr)->locale('id')->isoFormat('dddd, D MMMM YYYY');
        } catch (\Throwable) {
            return $dateStr ?? '-';
        }
    }

    /**
     * Format waktu sidang sesuai format broadcast (contoh: 19.30 WIB s.d selesai atau 09:00 - 12:00 WIB).
     */
    public function formatBroadcastTime(string $timeStr): string
    {
        $timeStr = trim($timeStr);
        if (str_contains(strtolower($timeStr), 'selesai')) {
            // Misal: "19:00 WIB - Selesai" -> "19.00 WIB s.d selesai"
            $parts = explode(' ', $timeStr);
            $jam = str_replace(':', '.', $parts[0] ?? '19.00');
            return "{$jam} WIB s.d selesai";
        }

        return str_replace(':', '.', $timeStr);
    }

    /**
     * Cari alamat email resmi anggota/dosen.
     */
    public function resolveEmail(array|string $recipient): string
    {
        if (is_string($recipient)) {
            $name = trim($recipient);
            $nip = '';
        } else {
            $explicitEmail = strtolower(trim((string) ($recipient['email'] ?? '')));
            if ($explicitEmail !== '' && filter_var($explicitEmail, FILTER_VALIDATE_EMAIL) !== false) {
                return $explicitEmail;
            }
            $name = trim((string) ($recipient['nama'] ?? ($recipient['name'] ?? '')));
            $nip = trim((string) ($recipient['nim_nip'] ?? ($recipient['nip'] ?? '')));
        }

        $nameLower = strtolower($name);
        foreach (SenatDirectory::LECTURER_DATA as $lecturerName => $data) {
            if ($nip !== '' && $nip !== '-' && ($data['nip'] ?? '') === $nip) {
                return $data['email'];
            }
            if ($nameLower !== '' && strtolower($lecturerName) === $nameLower) {
                return $data['email'];
            }
        }

        if (strlen($nameLower) >= 3) {
            foreach (SenatDirectory::LECTURER_DATA as $lecturerName => $data) {
                $lecturerLower = strtolower($lecturerName);
                if (Str::contains($lecturerLower, $nameLower) || Str::contains($nameLower, $lecturerLower)) {
                    return $data['email'];
                }
            }
        }

        $clean = preg_replace('/[^a-zA-Z0-9]/', '', $nameLower);
        return ($clean ?: 'anggota.senat') . '@polines.ac.id';
    }

    /**
     * Susun teks broadcast email personal sesuai format yang diminta.
     */
    public function generateMessageText(array $meeting, array|string $recipient, bool $isUpdate = false): string
    {
        $recipientName = is_array($recipient) ? ($recipient['nama'] ?? ($recipient['name'] ?? 'Bapak/Ibu Anggota Senat')) : $recipient;
        $organizer = $meeting['organizer'] ?? 'Senat';
        $leader = $this->resolveLeaderForOrganizer($organizer);

        $tanggalStr = $this->formatIndonesianDate($meeting['date'] ?? null);
        $waktuStr = $this->formatBroadcastTime($meeting['time'] ?? '09:00 WIB s.d selesai');
        $tempatStr = $meeting['room'] ?? 'Ruang Senat Akademik';
        $agendaStr = $meeting['title'] ?? 'Rapat Senat Akademik';

        $updatePrefix = $isUpdate ? "[PEMBERITAHUAN PERUBAHAN JADWAL SIDANG]\n\n" : "";

        return "{$updatePrefix}POLINES: Yth. *{$recipientName}*\n"
            . "Politeknik Negeri Semarang\n\n"
            . "Mengharap kehadiran Bapak/Ibu/Saudara pada :\n\n"
            . "Hari, Tanggal : {$tanggalStr}\n"
            . "Pukul : {$waktuStr}\n"
            . "Tempat : {$tempatStr}\n"
            . "Agenda : {$agendaStr}\n\n"
            . "Atas perhatian dan kehadirannya, kami sampaikan terima kasih.\n\n"
            . "{$leader['title']},\n"
            . "*{$leader['name']}*";
    }

    /**
     * Kirim broadcast email ke seluruh daftar anggota yang diundang.
     *
     * @param array $meeting Data rapat (title, organizer, date, time, room)
     * @param array $recipients Daftar anggota ([['nama' => '...', 'nim_nip' => '...'], ...])
     * @param bool $isUpdate True jika berupa pembaruan/perubahan jadwal
     * @return array{total: int, sent: int, sample_message: string, logs: array}
     */
    public function broadcast(array $meeting, array $recipients, bool $isUpdate = false): array
    {
        $total = count($recipients);
        $sent = 0;
        $logs = [];
        $sampleMessage = '';

        $subjectPrefix = $isUpdate ? '[PEMBARUAN JADWAL] ' : '[UNDANGAN SIDANG SENAT] ';
        $subject = $subjectPrefix . ($meeting['title'] ?? 'Agenda Sidang Senat Polines');

        $enrichedMeeting = array_merge($meeting, [
            'date_formatted' => $this->formatIndonesianDate($meeting['date'] ?? null),
            'leader' => $this->resolveLeaderForOrganizer($meeting['organizer'] ?? 'Senat'),
        ]);

        foreach ($recipients as $idx => $r) {
            $name = is_array($r) ? ($r['nama'] ?? ($r['name'] ?? 'Anggota Senat')) : $r;
            $email = $this->resolveEmail($r);
            $body = $this->generateMessageText($meeting, $r, $isUpdate);

            if ($idx === 0) {
                $sampleMessage = $body;
            }

            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                Log::warning("Alamat email broadcast sidang tidak valid: {$email}");
                $logs[] = [
                    'nama'   => $name,
                    'email'  => $email,
                    'status' => 'Gagal: Alamat email tidak valid',
                ];
                continue;
            }

            try {
                Mail::to($email, $name)->send(new MeetingInvitationMail(
                    bodyContent: $body,
                    meetingSubject: $subject,
                    meeting: $enrichedMeeting,
                    recipient: is_array($r) ? $r : ['nama' => $r],
                    isUpdate: $isUpdate,
                ));
                $sent++;
                $logs[] = [
                    'nama'   => $name,
                    'email'  => $email,
                    'status' => 'Terkirim',
                ];
            } catch (\Throwable $e) {
                Log::warning("Gagal mengirim broadcast email sidang ke {$email}: " . $e->getMessage());
                $logs[] = [
                    'nama'   => $name,
                    'email'  => $email,
                    'status' => 'Gagal: ' . $e->getMessage(),
                ];
                // ⚠️ JANGAN increment $sent — email benar-benar tidak terkirim
            }
        }

        $failed = max(0, $total - $sent);

        Log::info('Ringkasan broadcast email sidang', [
            'subject' => $subject,
            'total' => $total,
            'sent' => $sent,
            'failed' => $failed,
            'recipients' => array_map(fn ($l) => ($l['email'] ?? '-') . ' (' . ($l['status'] ?? '-') . ')', $logs),
        ]);

        return [
            'total' => $total,
            'sent' => $sent,
            'failed' => $failed,
            'sample_message' => $sampleMessage,
            'logs' => $logs,
        ];
    }
}
