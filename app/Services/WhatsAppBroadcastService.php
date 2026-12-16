<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppBroadcastService
{
    public function __construct(
        protected MeetingBroadcastService $meetingBroadcastService
    ) {
    }

    /**
     * Cek apakah token dan endpoint WhatsApp Gateway sudah diisi.
     */
    public function isConfigured(): bool
    {
        return trim((string) config('services.whatsapp.token', '')) !== ''
            && trim((string) config('services.whatsapp.endpoint', '')) !== '';
    }

    /**
     * Cek apakah broadcast WA otomatis aktif saat sidang dibuat/diperbarui.
     */
    public function isAutoBroadcastEnabled(): bool
    {
        return (bool) config('services.whatsapp.enabled', false) && $this->isConfigured();
    }

    /**
     * Normalisasi nomor HP/WA anggota ke format internasional (default 628xxx).
     */
    public function resolvePhone(array|string $recipient): ?string
    {
        if (is_string($recipient)) {
            $raw = $recipient;
        } else {
            $raw = (string) (
                $recipient['no_wa']
                ?? $recipient['whatsapp']
                ?? $recipient['no_hp']
                ?? $recipient['phone']
                ?? $recipient['telepon']
                ?? ''
            );
        }

        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if ($digits === '' || strlen($digits) < 9) {
            return null;
        }

        $countryCode = preg_replace('/\D+/', '', (string) config('services.whatsapp.country_code', '62')) ?: '62';

        if (str_starts_with($digits, '0')) {
            return $countryCode . substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return $countryCode . $digits;
        }

        return $digits;
    }

    /**
     * Kirim satu pesan WhatsApp melalui REST API Gateway.
     *
     * @return array{ok: bool, status: string}
     */
    public function sendSingle(string $phone, string $message): array
    {
        if (! $this->isConfigured()) {
            return [
                'ok' => false,
                'status' => 'API WhatsApp belum dikonfigurasi (WHATSAPP_API_TOKEN kosong)',
            ];
        }

        $endpoint = (string) config('services.whatsapp.endpoint');
        $token = (string) config('services.whatsapp.token');
        $countryCode = (string) config('services.whatsapp.country_code', '62');
        $timeout = max(3, (int) config('services.whatsapp.timeout', 15));

        try {
            $response = Http::timeout($timeout)
                ->withHeaders([
                    'Authorization' => $token,
                ])
                ->asForm()
                ->post($endpoint, [
                    'target' => $phone,
                    'message' => $message,
                    'countryCode' => $countryCode,
                ]);

            if (! $response->successful()) {
                return [
                    'ok' => false,
                    'status' => 'HTTP ' . $response->status(),
                ];
            }

            $json = $response->json();
            if (is_array($json) && array_key_exists('status', $json) && $json['status'] === false) {
                return [
                    'ok' => false,
                    'status' => (string) ($json['reason'] ?? $json['message'] ?? 'Ditolak oleh gateway'),
                ];
            }

            return [
                'ok' => true,
                'status' => 'Terkirim',
            ];
        } catch (\Throwable $e) {
            Log::warning("Gagal mengirim broadcast WhatsApp ke {$phone}: " . $e->getMessage());

            return [
                'ok' => false,
                'status' => $e->getMessage(),
            ];
        }
    }

    /**
     * Kirim broadcast undangan sidang via WhatsApp ke seluruh daftar penerima.
     *
     * @return array{
     *     configured: bool,
     *     total: int,
     *     sent: int,
     *     skipped: int,
     *     failed: int,
     *     sample_message: string,
     *     logs: array<int, array{nama: string, phone: ?string, status: string}>
     * }
     */
    public function broadcast(array $meeting, array $recipients, bool $isUpdate = false): array
    {
        $total = count($recipients);
        $sampleMessage = $total > 0
            ? $this->meetingBroadcastService->generateMessageText($meeting, $recipients[0], $isUpdate)
            : $this->meetingBroadcastService->generateMessageText($meeting, 'Bapak/Ibu Anggota Senat', $isUpdate);

        if (! $this->isConfigured()) {
            return [
                'configured' => false,
                'total' => $total,
                'sent' => 0,
                'skipped' => $total,
                'failed' => 0,
                'sample_message' => $sampleMessage,
                'logs' => [],
            ];
        }

        $sent = 0;
        $skipped = 0;
        $failed = 0;
        $logs = [];

        foreach ($recipients as $recipient) {
            $name = is_array($recipient)
                ? (string) ($recipient['nama'] ?? ($recipient['name'] ?? 'Anggota Senat'))
                : $recipient;
            $phone = $this->resolvePhone($recipient);

            if ($phone === null) {
                $skipped++;
                $logs[] = [
                    'nama' => $name,
                    'phone' => null,
                    'status' => 'Dilewati: Nomor WA tidak tersedia',
                ];
                continue;
            }

            $message = $this->meetingBroadcastService->generateMessageText($meeting, $recipient, $isUpdate);
            $result = $this->sendSingle($phone, $message);

            if ($result['ok']) {
                $sent++;
            } else {
                $failed++;
            }

            $logs[] = [
                'nama' => $name,
                'phone' => $phone,
                'status' => $result['status'],
            ];
        }

        Log::info('Ringkasan broadcast WhatsApp sidang', [
            'title' => $meeting['title'] ?? 'Agenda Sidang',
            'total' => $total,
            'sent' => $sent,
            'skipped' => $skipped,
            'failed' => $failed,
        ]);

        return [
            'configured' => true,
            'total' => $total,
            'sent' => $sent,
            'skipped' => $skipped,
            'failed' => $failed,
            'sample_message' => $sampleMessage,
            'logs' => $logs,
        ];
    }
}
