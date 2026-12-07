<?php

namespace App\Repositories\Api;

use App\Contracts\MeetingRepositoryInterface;
use App\Repositories\Mock\JsonMeetingRepository;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ApiMeetingRepository implements MeetingRepositoryInterface
{
    private static ?array $cachedAll = null;
    private static int $cachedAllTime = 0;
    private static ?array $cachedActive = null;
    private static int $cachedActiveTime = 0;
    private static array $cachedLive = [];
    private static array $cachedLiveTime = [];

    public function __construct(
        private JsonMeetingRepository $fallback = new JsonMeetingRepository()
    ) {}

    public static function clearCache(): void
    {
        self::$cachedAll = null;
        self::$cachedAllTime = 0;
        self::$cachedActive = null;
        self::$cachedActiveTime = 0;
        self::$cachedLive = [];
        self::$cachedLiveTime = [];
    }

    private function http()
    {
        $token = session('auth_token');
        $client = Http::acceptJson();
        return $token ? $client->withToken($token) : $client;
    }

    private function getBaseUrl(): string
    {
        // config(), bukan env(): env() tidak tersedia saat config di-cache.
        $base = rtrim((string) config('services.backend_api.url', 'http://127.0.0.1:8001'), '/');
        if (!str_ends_with($base, '/api')) {
            $base .= '/api';
        }
        return $base;
    }

    public function all(bool $forceRefresh = false): array
    {
        if (!$forceRefresh && self::$cachedAll !== null && (time() - self::$cachedAllTime) < 10) {
            return self::$cachedAll;
        }

        $apiUrl = $this->getBaseUrl();

        try {
            $response = Http::timeout(3)->get("{$apiUrl}/rapat", ['per_page' => 100]);

            if ($response->successful()) {
                $items = $response->json('data', []);
                if (!empty($items)) {
                    $result = array_map(function ($r) {
                        $id = $r['id_rapat'] ?? 1;
                        $rawJenis = $r['jenis_rapat']['nama_jenis'] ?? null;
                        if ($rawJenis) {
                            $jenis = match ($rawJenis) {
                                'Rapat Pleno' => 'Pleno',
                                'Rapat Komisi' => 'Komisi',
                                'Rapat Pimpinan' => 'Pimpinan',
                                'Rapat BP (Badan Pekerja)' => 'Panitia kerja, badan pekerja',
                                'Rapat Koordinasi' => 'Rapat atau sidang lain yang ditetapkan Senat sesuai kebutuhan',
                                default => $rawJenis,
                            };
                        } else {
                            $jenis = match ((int) ($r['id_jenis_rapat'] ?? 1)) {
                                1 => 'Pleno',
                                2 => 'Komisi',
                                3 => 'Rapat atau sidang lain yang ditetapkan Senat sesuai kebutuhan',
                                4 => 'Pimpinan',
                                5 => 'Panitia kerja, badan pekerja',
                                default => 'Pleno',
                            };
                        }

                        $organizer = $r['organizer'] ?? ($r['penyelenggara'] ?? null);
                        if (!$organizer) {
                            $title = $r['nama_agenda'] ?? '';
                            if (str_contains($title, 'Komisi 1') || str_contains($title, 'Komisi I')) {
                                $organizer = 'Komisi 1 (Komisi Pendidikan dan Pengajaran)';
                            } elseif (str_contains($title, 'Komisi 2') || str_contains($title, 'Komisi II')) {
                                $organizer = 'Komisi 2 (Komisi Penelitian dan Pengabdian kepada Masyarakat)';
                            } elseif (str_contains($title, 'Komisi 3') || str_contains($title, 'Komisi III')) {
                                $organizer = 'Komisi 3 (Komisi Kelembagaan dan Sumber Daya Manusia)';
                            } elseif (str_contains($title, 'Komisi 4') || str_contains($title, 'Komisi IV')) {
                                $organizer = 'Komisi 4 (Komisi Pengembangan dan Kerja Sama)';
                            } elseif (str_contains($title, 'Komisi 5') || str_contains($title, 'Komisi V')) {
                                $organizer = 'Komisi 5 (Komisi Etik)';
                            } elseif (str_contains($title, 'Badan Pekerja') || str_contains($title, 'BP')) {
                                $organizer = 'Badan Pekerja';
                            } else {
                                $organizer = 'Senat';
                            }
                        }

                        $waktuRaw = $r['waktu'] ?? '09:00:00';
                        $waktuFmt = substr($waktuRaw, 0, 5) . ' WIB';

                        $hasInviteList = array_key_exists('anggota_rapats', $r) || array_key_exists('anggotaRapats', $r);
                        $anggotaList = is_array($r['anggota_rapats'] ?? $r['anggotaRapats'] ?? null)
                            ? ($r['anggota_rapats'] ?? $r['anggotaRapats'])
                            : [];
                        $invitedUserIds = $hasInviteList
                            ? array_values(array_filter(array_map(fn ($a) => (int) ($a['id_user'] ?? 0), $anggotaList)))
                            : null;
                        $anggotaStatuses = [];
                        foreach ($anggotaList as $a) {
                            $uid = (int) ($a['id_user'] ?? 0);
                            if ($uid > 0) {
                                $anggotaStatuses[$uid] = [
                                    'status_kehadiran' => strtolower((string) ($a['status_kehadiran'] ?? 'menunggu')),
                                    'waktu_presensi' => $a['waktu_presensi'] ?? null,
                                    'metode_presensi' => $a['metode_presensi'] ?? null,
                                    'catatan_admin' => $a['catatan_admin'] ?? null,
                                ];
                            }
                        }

                        $totalInvited = isset($r['anggota_rapats_count'])
                            ? (int) $r['anggota_rapats_count']
                            : (isset($r['kuorum']['total_invited']) ? (int) $r['kuorum']['total_invited'] : (count($anggotaList) ?: 34));
                        $presentCount = isset($r['hadir_count'])
                            ? (int) $r['hadir_count']
                            : (isset($r['kuorum']['present_count'])
                                ? (int) $r['kuorum']['present_count']
                                : collect($anggotaList)->filter(fn ($a) => strtolower((string) ($a['status_kehadiran'] ?? '')) === 'hadir' || !empty($a['waktu_presensi']))->count());

                        $mapped = [
                            'id' => $id,
                            'title' => $r['nama_agenda'] ?? 'Agenda Sidang Senat',
                            'organizer' => $organizer,
                            'type' => $jenis,
                            'date' => isset($r['tanggal']) ? substr($r['tanggal'], 0, 10) : date('Y-m-d'),
                            'time' => $waktuFmt,
                            'room' => $r['tempat'] ?? 'Ruang Sidang Senat Polines',
                            'status' => $r['status'] ?? 'Terjadwal',
                            'session_code' => $r['kode_sesi'] ?? ('PLN-' . str_pad((string) $id, 3, '0', STR_PAD_LEFT)),
                            'qr_token' => $r['token_qr'] ?? ('token-polines-session-' . $id),
                            'total_invited' => $totalInvited,
                            'present_count' => $presentCount,
                            'is_presensi_open' => (bool) ($r['is_presensi_open'] ?? false),
                            'is_kuorum_locked' => (bool) ($r['is_kuorum_locked'] ?? false),
                            'id_jenis_rapat' => (int) ($r['id_jenis_rapat'] ?? 1),
                            'id_user' => (int) ($r['id_user'] ?? 1),
                            'anggota_statuses' => $anggotaStatuses,
                        ];

                        if ($invitedUserIds !== null) {
                            $mapped['invited_user_ids'] = $invitedUserIds;
                        }

                        return $mapped;
                    }, $items);

                    self::$cachedAll = $result;
                    self::$cachedAllTime = time();
                    return $result;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Interoperabilitas API Rapat fallback ke local mock: ' . $e->getMessage());
        }

        return $this->fallback->all();
    }

    public function getActiveSession(bool $forceRefresh = false): ?array
    {
        if (!$forceRefresh && self::$cachedActive !== null && (time() - self::$cachedActiveTime) < 5) {
            return self::$cachedActive;
        }

        $apiUrl = $this->getBaseUrl();

        try {
            $response = Http::timeout(3)->get("{$apiUrl}/rapat/active");

            if ($response->successful()) {
                $r = $response->json('data');
                if ($r) {
                    $result = [
                        'id' => $r['id_rapat'],
                        'title' => $r['nama_agenda'],
                        'type' => $r['jenis_rapat'] ?? 'Sidang Pleno',
                        'date' => $r['tanggal'] ?? date('Y-m-d'),
                        'time' => $r['waktu'] ? substr($r['waktu'], 0, 5) . ' WIB' : '09:00 WIB',
                        'room' => $r['tempat'] ?? 'Ruang Sidang Senat',
                        'status' => $r['status'] ?? 'Sedang Berlangsung',
                        'session_code' => $r['kode_sesi'] ?? 'PLN-892',
                        'qr_token' => $r['token_qr'] ?? 'token-polines-pln-892-live',
                        'total_invited' => $r['kuorum']['total_invited'] ?? 34,
                        'present_count' => $r['kuorum']['present_count'] ?? 0,
                        'is_presensi_open' => (bool) ($r['is_presensi_open'] ?? false),
                        'is_kuorum_locked' => (bool) ($r['is_kuorum_locked'] ?? false),
                        'qr_expires_at' => $r['qr_expires_at'] ?? null,
                        'kuorum' => $r['kuorum'] ?? null,
                    ];

                    self::$cachedActive = $result;
                    self::$cachedActiveTime = time();
                    return $result;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Interoperabilitas API Active Rapat fallback ke local mock: ' . $e->getMessage());
        }

        return $this->fallback->getActiveSession();
    }

    public function getUpcoming(): array
    {
        return array_values(array_filter(
            $this->all(),
            fn (array $meeting): bool => in_array($meeting['status'] ?? '', ['Terjadwal', 'dijadwalkan'], true)
        ));
    }

    /**
     * Generate QR Presensi & Kode Sesi di Backend
     */
    public function generateQr(int $id): ?array
    {
        self::clearCache();
        $apiUrl = $this->getBaseUrl();
        try {
            $response = $this->http()->timeout(5)->post("{$apiUrl}/rapat/{$id}/generate-qr");
            if ($response->successful()) {
                return $response->json('data');
            }
        } catch (\Throwable $e) {
            Log::warning("Gagal generate QR API rapat {$id}: " . $e->getMessage());
        }
        return null;
    }

    /**
     * Bekukan sesi presensi dan kunci status kuorum
     */
    public function freezePresensi(int $id): ?array
    {
        self::clearCache();
        $apiUrl = $this->getBaseUrl();
        try {
            $response = $this->http()->timeout(5)->post("{$apiUrl}/rapat/{$id}/freeze-presensi");
            if ($response->successful()) {
                return $response->json('data');
            }
        } catch (\Throwable $e) {
            Log::warning("Gagal freeze presensi API rapat {$id}: " . $e->getMessage());
        }
        return null;
    }

    /**
     * Submit Presensi Anggota (QR Scan atau Kode Sesi)
     */
    public function submitPresensi(int $userId, ?string $tokenQr = null, ?string $sessionCode = null, ?int $meetingId = null): array
    {
        self::clearCache();
        $apiUrl = $this->getBaseUrl();
        try {
            $response = $this->http()->timeout(5)->post("{$apiUrl}/rapat/presensi", [
                'id_user' => $userId,
                'token_qr' => $tokenQr,
                'kode_sesi' => $sessionCode,
                'id_rapat' => $meetingId,
            ]);

            return $response->json() ?: [
                'success' => false,
                'message' => 'Gagal memproses respon dari Backend API.',
            ];
        } catch (\Throwable $e) {
            Log::warning('Gagal submit presensi ke Backend: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Koneksi ke Backend API gagal: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Submit Pengajuan Izin Anggota pada Rapat
     */
    public function submitIzin(int $meetingId, int $userId, string $alasan): array
    {
        self::clearCache();
        $apiUrl = $this->getBaseUrl();
        try {
            $response = $this->http()->timeout(5)->post("{$apiUrl}/rapat/{$meetingId}/izin", [
                'id_user' => $userId,
                'alasan' => $alasan,
            ]);

            return $response->json() ?: [
                'success' => false,
                'message' => 'Gagal memproses respon pengajuan izin dari Backend API.',
            ];
        } catch (\Throwable $e) {
            Log::warning("Gagal submit izin rapat {$meetingId}: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Koneksi ke Backend API gagal: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Dapatkan daftar live attendance dan kalkulasi kuorum
     */
    public function getLiveAttendance(int $id, bool $forceRefresh = false): ?array
    {
        if (!$forceRefresh && isset(self::$cachedLive[$id]) && (time() - (self::$cachedLiveTime[$id] ?? 0)) < 4) {
            return self::$cachedLive[$id];
        }

        $apiUrl = $this->getBaseUrl();
        try {
            $response = Http::timeout(3)->get("{$apiUrl}/rapat/{$id}/live-attendance");
            if ($response->successful()) {
                $data = $response->json('data');
                if ($data) {
                    self::$cachedLive[$id] = $data;
                    self::$cachedLiveTime[$id] = time();
                    return $data;
                }
            }
        } catch (\Throwable $e) {
            Log::warning("Gagal ambil live attendance API rapat {$id}: " . $e->getMessage());
        }
        return null;
    }

    /**
     * Validasi manual kehadiran anggota oleh admin dengan cap admin
     */
    public function validateMemberAttendance(int $id, int $userId, string $status, ?string $notes = null): ?array
    {
        if (isset(self::$cachedLive[$id])) {
            unset(self::$cachedLive[$id], self::$cachedLiveTime[$id]);
        }
        $apiUrl = $this->getBaseUrl();
        try {
            $response = Http::timeout(5)->put("{$apiUrl}/rapat/{$id}/anggota/{$userId}/validasi", [
                'status_kehadiran' => $status,
                'catatan' => $notes,
            ]);
            if ($response->successful()) {
                return $response->json('data');
            }
        } catch (\Throwable $e) {
            Log::warning("Gagal validasi manual kehadiran rapat {$id} user {$userId}: " . $e->getMessage());
        }
        return null;
    }
}
