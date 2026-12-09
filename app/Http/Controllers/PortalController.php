<?php

namespace App\Http\Controllers;

use App\Contracts\ArchiveRepositoryInterface;
use App\Contracts\AspirationRepositoryInterface;
use App\Contracts\CommitteeRepositoryInterface;
use App\Contracts\MeetingRepositoryInterface;
use App\Contracts\RegulationRepositoryInterface;
use App\Contracts\VotingRepositoryInterface;
use App\Http\Controllers\Portal\Traits\HasPortalAuth;
use App\Http\Controllers\Portal\Traits\HasVotingAndAttendance;
use App\Repositories\Api\ApiMeetingRepository;
use App\Support\PublicNewsApi;
use App\Support\SenatDirectory;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class PortalController extends Controller
{
    use HasPortalAuth;
    use HasVotingAndAttendance;

    public function __construct(
        private MeetingRepositoryInterface $meetings,
        private AspirationRepositoryInterface $aspirations,
        private ArchiveRepositoryInterface $archives,
        private RegulationRepositoryInterface $regulations,
        private VotingRepositoryInterface $votings,
        private CommitteeRepositoryInterface $committees,
    ) {}

    /**
     * Ringkasan statistik sidang & kehadiran pribadi akun yang sedang login.
     *
     * @param  array<int, array<string, mixed>>|null  $attendanceMap
     * @return array<string, mixed>
     */
    private function meetingStats(?array $attendanceMap = null): array
    {
        $meetings = $this->meetings->all();
        $userId = (int) (auth()->id() ?: session('auth_user_id', 0));
        $map = $attendanceMap ?? $this->fetchUserAttendanceMap($userId);
        $invited = count($map);
        $present = collect($map)->where('hadir', true)->count();

        return [
            'total' => count($meetings),
            'active' => $this->meetings->getActiveSession(),
            'upcoming' => $this->meetings->getUpcoming(),
            'invited' => $invited,
            'present' => $present,
            'attendance_rate' => $invited > 0 ? (int) round($present / $invited * 100) : 0,
        ];
    }

    /**
     * Ambil peta kehadiran pribadi pengguna per id_rapat dari Backend API.
     *
     * @return array<int, array{id_rapat: int, status: string, hadir: bool, waktu: ?string}>
     */
    private function fetchUserAttendanceMap(int $userId): array
    {
        $base = PublicNewsApi::backendBaseUrl();
        if ($userId <= 0 || $base === null) {
            return [];
        }

        try {
            $response = Http::acceptJson()->timeout(3)->get($base . '/api/anggota-rapat', ['all' => 'true']);
            if (! $response->successful()) {
                return [];
            }

            $payload = $response->json();
            $rows = is_array($payload['data'] ?? null)
                ? $payload['data']
                : (is_array($payload) ? $payload : []);

            $map = [];
            foreach ($rows as $row) {
                if (! is_array($row) || (int) ($row['id_user'] ?? 0) !== $userId) {
                    continue;
                }
                $idRapat = (int) ($row['id_rapat'] ?? 0);
                if ($idRapat <= 0 || isset($map[$idRapat])) {
                    continue;
                }
                $status = trim((string) ($row['status_kehadiran'] ?? 'Menunggu'));
                $hadir = mb_strtolower($status) === 'hadir' || ! empty($row['waktu_presensi']);
                $map[$idRapat] = [
                    'id_rapat' => $idRapat,
                    'status' => $hadir ? 'Hadir' : ($status !== '' ? $status : 'Menunggu'),
                    'hadir' => $hadir,
                    'waktu' => ! empty($row['waktu_presensi']) ? (string) $row['waktu_presensi'] : null,
                ];
            }

            return $map;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * 12A — Dashboard Anggota · Ringkasan
     */
    public function dashboard(): View
    {
        $newsResult = PublicNewsApi::fetchPage(perPage: 12);
        $published = $newsResult['posts'] ?? [];
        $userId = (int) (auth()->id() ?: session('auth_user_id', 0));
        $attendanceMap = $this->fetchUserAttendanceMap($userId);

        return view('portal.dashboard', [
            'stats' => $this->meetingStats($attendanceMap),
            'myAttendanceMap' => $attendanceMap,
            'activeVoting' => $this->votings->getActive(),
            'meetings' => $this->meetings->all(),
            'aspirations' => $this->aspirations->all(),
            'announcements' => $published,
            'allPosts' => $published,
            'newsAvailable' => $newsResult !== null,
        ]);
    }

    /**
     * Tambah & Publikasikan Berita langsung dari Dashboard
     */
    public function storePost(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|min:3|max:255',
            'category' => 'required|string',
            'body' => 'required|string',
            'thumbnail' => 'nullable|string',
            'status' => 'nullable|string|in:Terpublikasi,Draf',
        ], [
            'title.required' => 'Judul berita wajib diisi.',
            'title.min' => 'Judul berita minimal 3 karakter.',
            'category.required' => 'Kategori berita wajib dipilih.',
            'body.required' => 'Isi berita lengkap wajib diisi.',
        ]);

        $status = $validated['status'] ?? 'Terpublikasi';
        $thumbnail = ! empty($validated['thumbnail']) ? $validated['thumbnail'] : null;

        $result = PublicNewsApi::createNews((string) session('auth_token', ''), [
            'id_user' => (int) (auth()->id() ?: session('auth_user_id', 1)),
            'judul' => $validated['title'],
            'kategori' => $validated['category'],
            'isi' => $validated['body'],
            'gambar' => $thumbnail,
            'galeri' => $thumbnail !== null ? [$thumbnail] : [],
            'lampiran' => [],
            'tanggal_publish' => $status === 'Terpublikasi' ? now()->format('Y-m-d H:i:s') : null,
        ]);

        if (! $result['ok']) {
            return redirect()->route('portal.dashboard')->with('error', $result['message']);
        }

        $msg = $status === 'Terpublikasi'
            ? "Berita \"{$validated['title']}\" sukses dipublikasikan dan langsung tampil di dashboard!"
            : "Draf berita \"{$validated['title']}\" berhasil disimpan.";

        return redirect()->route('portal.dashboard')->with('success', $msg);
    }

    /**
     * 12B — Agenda & Presensi (Daftar Jadwal Hari Ini & Riwayat Rapat Anggota)
     */
    public function agenda(): View
    {
        $userId = (int) (auth()->id() ?: session('auth_user_id', 0));
        $userNama = trim((string) session('auth_user_name', 'Anggota Senat')) ?: 'Anggota Senat';
        $userNip = trim((string) session('auth_user_nip', '-')) ?: '-';
        $today = now('Asia/Jakarta')->toDateString();

        $myAttendanceMap = $this->fetchUserAttendanceMap($userId);
        $invitedMeetings = $this->resolveInvitedMeetings($userId);

        $agendaHariIni = [];
        $riwayatRapat = [];

        foreach ($invitedMeetings as $meeting) {
            $statusLower = strtolower((string) ($meeting['status'] ?? ''));
            $date = (string) ($meeting['date'] ?? '');
            $isOpen = (bool) ($meeting['is_presensi_open'] ?? false);
            $isActiveStatus = in_array($statusLower, ['sedang berlangsung', 'berlangsung', 'aktif', 'open', 'dibuka'], true);
            $isFinished = in_array($statusLower, ['selesai', 'ditutup', 'closed'], true);

            if (!$isFinished && ($date === $today || $isOpen || $isActiveStatus)) {
                $agendaHariIni[] = $meeting;
            } elseif ($isFinished || ($date !== '' && $date < $today && !$isOpen && !$isActiveStatus)) {
                $riwayatRapat[] = $meeting;
            }
        }

        return view('portal.agenda', [
            'activeSession' => $this->meetings->getActiveSession(),
            'currentMember' => [
                'id' => $userId,
                'name' => $userNama,
                'nip' => $userNip,
            ],
            'stats' => $this->meetingStats($myAttendanceMap),
            'myAttendanceMap' => $myAttendanceMap,
            'meetings' => $invitedMeetings,
            'agendaHariIni' => $agendaHariIni,
            'riwayatRapat' => $riwayatRapat,
        ]);
    }

    /**
     * Halaman Scanner Presensi untuk Agenda Rapat Tertentu
     */
    public function agendaPresensi(int $rapat): View|RedirectResponse
    {
        $userId = (int) (auth()->id() ?: session('auth_user_id', 6));
        $userNama = session('auth_user_name', 'Dr. Sukamto, S.Kom., M.T.');

        $invitedMeetings = $this->resolveInvitedMeetings($userId);
        $meeting = null;
        foreach ($invitedMeetings as $item) {
            if ((int) ($item['id'] ?? 0) === $rapat) {
                $meeting = $item;
                break;
            }
        }

        if (!$meeting) {
            return redirect()->route('portal.agenda')
                ->with('error', 'Agenda rapat tidak ditemukan atau Anda tidak terdaftar sebagai peserta undangan.');
        }

        $liveData = $this->meetings instanceof ApiMeetingRepository
            ? $this->meetings->getLiveAttendance($rapat, true)
            : $this->meetings->getLiveAttendance($rapat);

        if ($liveData) {
            $meeting['is_presensi_open'] = (bool) ($liveData['is_presensi_open'] ?? ($meeting['is_presensi_open'] ?? false));
            $meeting['is_kuorum_locked'] = (bool) ($liveData['is_kuorum_locked'] ?? ($meeting['is_kuorum_locked'] ?? false));
            if (!empty($liveData['kode_sesi'])) {
                $meeting['session_code'] = $liveData['kode_sesi'];
            }
            if (!empty($liveData['anggota']) && is_array($liveData['anggota'])) {
                foreach ($liveData['anggota'] as $a) {
                    if ((int) ($a['id_user'] ?? 0) === $userId) {
                        $meeting['my_attendance'] = [
                            'status_kehadiran' => strtolower((string) ($a['status_kehadiran'] ?? 'menunggu')),
                            'waktu_presensi' => $a['waktu_presensi'] ?? null,
                            'metode_presensi' => $a['metode_presensi'] ?? null,
                            'catatan_admin' => $a['catatan_admin'] ?? null,
                        ];
                        break;
                    }
                }
            }
        }

        $tanggalStr = substr((string) ($meeting['date'] ?? now('Asia/Jakarta')->toDateString()), 0, 10);
        $jamMulai = substr((string) ($meeting['time'] ?? '00:00'), 0, 5);
        $jadwalMulai = \Illuminate\Support\Carbon::parse("{$tanggalStr} {$jamMulai}", 'Asia/Jakarta');
        $isLocked = (bool) ($meeting['is_kuorum_locked'] ?? false);
        $isFinished = in_array(strtolower((string) ($meeting['status'] ?? '')), ['selesai', 'ditutup', 'closed'], true);

        $canSubmitIzin = !$isLocked && !$isFinished && now('Asia/Jakarta')->gte($jadwalMulai);
        $izinBlockedReason = null;
        if ($isLocked || $isFinished) {
            $izinBlockedReason = 'Sesi rapat telah ditutup atau dikunci oleh Sekretariat.';
        } elseif (now('Asia/Jakarta')->lt($jadwalMulai)) {
            $izinBlockedReason = 'Izin hanya dapat diisi saat jadwal dimulai (' . $jadwalMulai->format('d/m/Y H:i') . ' WIB).';
        }

        return view('portal.agenda-presensi', [
            'meeting' => $meeting,
            'canSubmitIzin' => $canSubmitIzin,
            'izinBlockedReason' => $izinBlockedReason,
            'myAttendance' => $meeting['my_attendance'] ?? [
                'status_kehadiran' => 'menunggu',
                'waktu_presensi' => null,
                'metode_presensi' => null,
                'catatan_admin' => null,
            ],
            'currentMember' => [
                'id' => $userId,
                'name' => $userNama,
                'nip' => '19700001',
            ],
        ]);
    }

    /**
     * Ambil daftar rapat yang mengundang anggota terkait beserta status kehadirannya.
     */
    private function resolveInvitedMeetings(int $userId): array
    {
        $allMeetings = $this->meetings instanceof ApiMeetingRepository
            ? $this->meetings->all(true)
            : $this->meetings->all();

        $invited = [];
        foreach ($allMeetings as $m) {
            if (array_key_exists('invited_user_ids', $m)) {
                $ids = array_map('intval', (array) $m['invited_user_ids']);
                if (!in_array($userId, $ids, true)) {
                    continue;
                }
            }

            $statuses = $m['anggota_statuses'] ?? [];
            $m['my_attendance'] = $statuses[$userId] ?? ($statuses[(string) $userId] ?? [
                'status_kehadiran' => 'menunggu',
                'waktu_presensi' => null,
                'metode_presensi' => null,
                'catatan_admin' => null,
            ]);

            $invited[] = $m;
        }

        return $invited;
    }

    /**
     * 12C — Notulensi & Risalah
     */
    public function minutes(): View
    {
        $meetings = $this->meetings->all();
        $idUser = (int) (auth()->id() ?: session('auth_user_id'));

        return view('portal.minutes', [
            'meetings' => $meetings,
            'archives' => $this->archives->all(),
            'notulensiByMeeting' => $this->fetchNotulensiMap(),
            'myUploads' => $this->fetchUserUploadsAcrossMeetings($meetings, $idUser),
            'idUser' => $idUser,
        ]);
    }

    /**
     * Ambil seluruh unggahan lampiran milik pengguna aktif lintas semua rapat.
     *
     * @param  array<int, array<string, mixed>>  $meetings
     * @return array<int, array<string, mixed>>
     */
    private function fetchUserUploadsAcrossMeetings(array $meetings, int $userId): array
    {
        $base = PublicNewsApi::backendBaseUrl();
        if ($userId <= 0 || $base === null || empty($meetings)) {
            return [];
        }

        $meetingTitles = collect($meetings)->pluck('title', 'id')->all();
        $token = session('auth_token');

        try {
            $responses = Http::pool(function (Pool $pool) use ($meetings, $base, $token) {
                foreach ($meetings as $meeting) {
                    $idRapat = (int) ($meeting['id'] ?? 0);
                    if ($idRapat <= 0) {
                        continue;
                    }
                    $req = $pool->as((string) $idRapat)->acceptJson()->timeout(3);
                    if ($token) {
                        $req = $req->withToken($token);
                    }
                    $req->get("{$base}/api/rapat/{$idRapat}/lampiran");
                }
            });

            $uploads = [];
            foreach ($responses as $idRapatKey => $res) {
                if (! $res || ! method_exists($res, 'successful') || ! $res->successful()) {
                    continue;
                }
                $rows = $res->json();
                if (! is_array($rows)) {
                    continue;
                }
                $idRapat = (int) $idRapatKey;
                foreach ($rows as $row) {
                    if (! is_array($row) || (int) ($row['id_user'] ?? 0) !== $userId) {
                        continue;
                    }
                    $uploads[] = [
                        'id' => (int) ($row['id_lampiran'] ?? $row['id'] ?? 0),
                        'id_rapat' => $idRapat,
                        'meeting_title' => (string) ($meetingTitles[$idRapat] ?? ('Rapat #' . $idRapat)),
                        'name' => (string) ($row['nama'] ?? 'Dokumen'),
                        'size' => (int) ($row['ukuran'] ?? 0),
                        'url' => (string) ($row['url'] ?? '#'),
                        'created_at' => (string) ($row['created_at'] ?? ''),
                    ];
                }
            }

            usort($uploads, fn (array $a, array $b) => strcmp($b['created_at'], $a['created_at']));

            return $uploads;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Ambil notulensi resmi dari Backend API yang dipetakan berdasarkan id_rapat.
     *
     * @return array<int, array<string, mixed>>
     */
    private function fetchNotulensiMap(): array
    {
        $base = PublicNewsApi::backendBaseUrl();
        if ($base === null) {
            return [];
        }

        try {
            $response = Http::acceptJson()->timeout(3)->get($base . '/api/notulensi', ['all' => 'true']);
            if (! $response->successful()) {
                return [];
            }

            $payload = $response->json();
            $rows = is_array($payload['data'] ?? null)
                ? $payload['data']
                : (is_array($payload) ? $payload : []);

            $map = [];
            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $idRapat = (int) ($row['id_rapat'] ?? 0);
                $idNotulen = (int) ($row['id_notulensi'] ?? 0);
                if ($idRapat <= 0 || isset($map[$idRapat])) {
                    continue;
                }

                $map[$idRapat] = [
                    'id' => $idNotulen,
                    'id_rapat' => $idRapat,
                    'id_user' => (int) ($row['id_user'] ?? 0),
                    'meeting_title' => trim((string) ($row['rapat']['nama_agenda'] ?? '')),
                    'isi' => trim((string) ($row['isi_notulensi'] ?? '')),
                    'status' => trim((string) ($row['status'] ?? '')),
                    'rekomendasi' => trim((string) ($row['rekomendasi_keputusan'] ?? '')),
                    'tanggal' => trim((string) ($row['tanggal_dibuat'] ?? $row['created_at'] ?? '')),
                    'penulis' => trim((string) ($row['user']['nama'] ?? '')),
                    'pdf_url' => ! empty($row['berkas_pdf_url'])
                        ? (string) $row['berkas_pdf_url']
                        : ($idNotulen > 0 ? "{$base}/api/notulensi/{$idNotulen}/pdf" : null),
                ];
            }

            return $map;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * 12E — Aspirasi & RUU Kampus
     */
    public function aspirations(): View
    {
        return view('portal.aspirations', [
            'aspirations' => $this->aspirations->all(),
            'regulations' => $this->regulations->all(),
        ]);
    }

    /**
     * 12F — Dokumen & Arsip
     */
    public function documents(): View
    {
        return view('portal.documents', [
            'archives' => $this->archives->all(),
            'regulations' => $this->regulations->all(),
        ]);
    }

    /**
     * 12G — Profil Anggota
     */
    public function profile(): View
    {
        $leadership = SenatDirectory::fetchLeadership();
        $committees = $this->committees->all();
        $periode = SenatDirectory::activePeriodName();

        return view('portal.profile', [
            'stats' => $this->meetingStats(),
            'leadership' => $leadership,
            'committees' => $committees,
            'periode' => $periode,
            'memberProfile' => $this->resolveMemberProfile($leadership, $committees),
        ]);
    }

    /**
     * Susun identitas jabatan dan komisi/unit pengguna aktif berdasarkan data Backend & fallback direktori.
     *
     * @param  array{chair: array<string, mixed>, secretary: array<string, mixed>}  $leadership
     * @param  array<int, array<string, mixed>>  $committees
     * @return array<string, mixed>
     */
    private function resolveMemberProfile(array $leadership, array $committees): array
    {
        $currentId = (int) (auth()->id() ?: session('auth_user_id', 0));
        $currentName = trim((string) session('auth_user_name', 'Anggota Senat')) ?: 'Anggota Senat';
        $currentNip = trim((string) session('auth_user_nip', '-')) ?: '-';
        $currentEmail = trim((string) session('auth_user_email', '-')) ?: '-';
        $currentRole = trim((string) session('auth_user_role', 'anggota')) ?: 'anggota';

        $matchesIdentity = static function (?int $id, ?string $nip, ?string $name) use ($currentId, $currentName, $currentNip): bool {
            if ($currentId > 0 && $id !== null && $id > 0 && $id === $currentId) {
                return true;
            }
            $cleanNip = trim((string) $nip);
            if ($cleanNip !== '' && $currentNip !== '-' && $cleanNip === $currentNip) {
                return true;
            }
            $cleanName = trim((string) $name);

            return $cleanName !== '' && (
                mb_strtolower($cleanName) === mb_strtolower($currentName)
                || SenatDirectory::slug($cleanName) === SenatDirectory::slug($currentName)
            );
        };

        $positions = [];
        $matchedNip = null;
        $matchedPhoto = null;

        foreach (['chair' => 'Ketua Senat', 'secretary' => 'Sekretaris Senat'] as $key => $defaultRole) {
            $leader = $leadership[$key] ?? [];
            if (! is_array($leader) || empty($leader['name'])) {
                continue;
            }
            if ($matchesIdentity(
                isset($leader['id_user']) ? (int) $leader['id_user'] : null,
                $leader['nip'] ?? null,
                $leader['name']
            )) {
                $positions[] = [
                    'role' => trim((string) ($leader['role'] ?? $defaultRole)) ?: $defaultRole,
                    'unit' => 'Pimpinan Senat',
                    'focus' => $leader['focus'] ?? null,
                ];
                $matchedNip ??= ! empty($leader['nip']) ? (string) $leader['nip'] : null;
                $matchedPhoto ??= ! empty($leader['photo']) ? (string) $leader['photo'] : null;
            }
        }

        $this->appendCommitteePositions($committees, $matchesIdentity, $positions, $matchedNip, $matchedPhoto);

        $uniquePositions = collect($positions)
            ->unique(fn (array $pos) => $pos['role'] . '|' . $pos['unit'])
            ->values();

        $jabatan = $uniquePositions->isNotEmpty()
            ? $uniquePositions->pluck('role')->unique()->implode(' · ')
            : ($currentRole === 'admin' ? 'Administrator Sistem' : 'Anggota Senat');

        $unit = $uniquePositions->isNotEmpty()
            ? $uniquePositions->pluck('unit')->unique()->implode(' · ')
            : ($currentRole === 'admin' ? 'Pengelola Portal Senat' : 'Senat Akademik Polines');

        $focus = $uniquePositions->pluck('focus')->filter()->first()
            ?? ($currentRole === 'admin'
                ? 'Mengelola sistem informasi, hak akses pengguna, agenda persidangan, serta publikasi Portal Senat Akademik Politeknik Negeri Semarang.'
                : 'Menjalankan fungsi pengawasan normatif, penetapan kurikulum, dan pertimbangan akademik Politeknik Negeri Semarang.');

        $lecturerFallback = SenatDirectory::LECTURER_DATA[$currentName] ?? [];
        $effectiveNip = ($currentNip !== '-' && $currentNip !== '')
            ? $currentNip
            : ($matchedNip ?? ($lecturerFallback['nip'] ?? '-'));

        return [
            'name' => $currentName,
            'nip' => $effectiveNip,
            'email' => $currentEmail,
            'role' => $currentRole,
            'jabatan' => $jabatan,
            'unit' => $unit,
            'focus' => $focus,
            'photo' => session('auth_user_foto') ?: $matchedPhoto,
        ];
    }

    /**
     * Kumpulkan keanggotaan komisi/BP yang cocok dengan identitas pengguna aktif.
     *
     * @param  array<int, array<string, mixed>>  $committees
     * @param  callable(?int, ?string, ?string): bool  $matchesIdentity
     * @param  array<int, array{role: string, unit: string, focus: mixed}>  $positions
     */
    private function appendCommitteePositions(
        array $committees,
        callable $matchesIdentity,
        array &$positions,
        ?string &$matchedNip,
        ?string &$matchedPhoto,
    ): void {
        foreach ($committees as $committee) {
            if (! is_array($committee)) {
                continue;
            }
            $code = (string) ($committee['code'] ?? '');
            $shortLabel = SenatDirectory::committeeLabel($code);
            if ($shortLabel === $code && str_starts_with($code, 'KOM-')) {
                $shortLabel = 'Komisi ' . substr($code, 4);
            }
            $unitName = $code === 'BP'
                ? 'BP (Badan Pekerja)'
                : (trim((string) ($committee['name'] ?? '')) ?: $shortLabel);
            $matchedInCommittee = false;

            foreach ($committee['members'] ?? [] as $member) {
                if (is_array($member) && $matchesIdentity(
                    isset($member['id_user']) ? (int) $member['id_user'] : null,
                    $member['nim_nip'] ?? $member['nip'] ?? null,
                    $member['nama'] ?? $member['name'] ?? null
                )) {
                    $rawJab = trim((string) ($member['jabatan'] ?? 'Anggota'));
                    $roleLabel = in_array(mb_strtolower($rawJab), ['ketua', 'sekretaris', 'anggota', ''], true)
                        ? ucfirst(mb_strtolower($rawJab ?: 'anggota')) . ' ' . $shortLabel
                        : $rawJab;

                    $positions[] = [
                        'role' => $roleLabel,
                        'unit' => $unitName,
                        'focus' => $committee['focus'] ?? null,
                    ];
                    $matchedNip ??= ! empty($member['nim_nip']) ? (string) $member['nim_nip'] : null;
                    $matchedPhoto ??= ! empty($member['foto_profil']) ? (string) $member['foto_profil'] : null;
                    $matchedInCommittee = true;
                    break;
                }

                if (is_string($member) && $matchesIdentity(null, null, $member)) {
                    $positions[] = [
                        'role' => 'Anggota ' . $shortLabel,
                        'unit' => $unitName,
                        'focus' => $committee['focus'] ?? null,
                    ];
                    $matchedInCommittee = true;
                    break;
                }
            }

            if ($matchedInCommittee) {
                continue;
            }

            if ($matchesIdentity(null, null, $committee['lead'] ?? null)) {
                $positions[] = ['role' => 'Ketua ' . $shortLabel, 'unit' => $unitName, 'focus' => $committee['focus'] ?? null];
            } elseif ($matchesIdentity(null, null, $committee['secretary'] ?? null)) {
                $positions[] = ['role' => 'Sekretaris ' . $shortLabel, 'unit' => $unitName, 'focus' => $committee['focus'] ?? null];
            }
        }
    }
}
