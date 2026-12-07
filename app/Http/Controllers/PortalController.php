<?php

namespace App\Http\Controllers;

use App\Contracts\ArchiveRepositoryInterface;
use App\Contracts\AspirationRepositoryInterface;
use App\Contracts\MeetingRepositoryInterface;
use App\Contracts\PostRepositoryInterface;
use App\Contracts\RegulationRepositoryInterface;
use App\Contracts\VotingRepositoryInterface;
use App\Http\Controllers\Portal\Traits\HasPortalAuth;
use App\Http\Controllers\Portal\Traits\HasSecretariatPortal;
use App\Http\Controllers\Portal\Traits\HasVotingAndAttendance;
use App\Repositories\Api\ApiMeetingRepository;
use App\Support\SenatDirectory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PortalController extends Controller
{
    use HasPortalAuth;
    use HasSecretariatPortal;
    use HasVotingAndAttendance;

    public function __construct(
        private MeetingRepositoryInterface $meetings,
        private AspirationRepositoryInterface $aspirations,
        private ArchiveRepositoryInterface $archives,
        private RegulationRepositoryInterface $regulations,
        private PostRepositoryInterface $posts,
        private VotingRepositoryInterface $votings,
    ) {}

    /**
     * Ringkasan statistik sidang & rapat senat
     *
     * @return array<string, mixed>
     */
    private function meetingStats(): array
    {
        $meetings = $this->meetings->all();
        $invited = collect($meetings)->sum('total_invited');
        $present = collect($meetings)->sum('present_count');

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
     * 12A — Dashboard Anggota · Ringkasan
     */
    public function dashboard(): View
    {
        $allPosts = $this->posts->all();
        $published = array_values(array_filter($allPosts, fn($p) => ($p['status'] ?? 'Terpublikasi') === 'Terpublikasi'));

        return view('portal.dashboard', [
            'stats' => $this->meetingStats(),
            'meetings' => $this->meetings->all(),
            'aspirations' => $this->aspirations->all(),
            'announcements' => $published,
            'allPosts' => $allPosts,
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
        $excerpt = Str::limit(strip_tags($validated['body']), 180);
        $thumbnail = !empty($validated['thumbnail'])
            ? $validated['thumbnail']
            : 'https://images.unsplash.com/photo-1541339907198-e08756dedf3f?auto=format&fit=crop&w=800&q=80';

        $payload = [
            'title' => $validated['title'],
            'category' => $validated['category'],
            'date' => date('Y-m-d'),
            'status' => $status,
            'excerpt' => $excerpt,
            'body_text' => $validated['body'],
            'body' => explode("\n\n", $validated['body']),
            'thumbnail' => $thumbnail,
            'author' => 'Sekretariat Senat Polines',
        ];

        $this->posts->create($payload);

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
        $userId = (int) (auth()->id() ?: session('auth_user_id', 6));
        $userNama = session('auth_user_name', 'Dr. Sukamto, S.Kom., M.T.');
        $today = now('Asia/Jakarta')->toDateString();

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
                'nip' => '19700001',
            ],
            'stats' => $this->meetingStats(),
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
        return view('portal.minutes', [
            'meetings' => $this->meetings->all(),
            'archives' => $this->archives->all(),
            'idUser' => (int) (auth()->id() ?: session('auth_user_id', (int) env('PORTAL_DEMO_USER_ID', 2))),
        ]);
    }

    /**
     * 12E — Aspirasi & RUU Kampus
     */
    public function aspirations(): View
    {
        return view('portal.aspirations', [
            'aspirations' => $this->aspirations->all(),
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
        return view('portal.profile', [
            'stats' => $this->meetingStats(),
            'leadership' => [
                'chair' => SenatDirectory::chair(),
                'secretary' => SenatDirectory::secretary(),
            ],
            'committees' => SenatDirectory::committees(),
        ]);
    }
}
