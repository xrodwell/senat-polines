<?php

namespace App\Repositories\Api;

use App\Contracts\PostRepositoryInterface;
use App\Repositories\Mock\JsonPostRepository;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ApiPostRepository implements PostRepositoryInterface
{
    public function __construct(
        private JsonPostRepository $fallback = new JsonPostRepository()
    ) {}

    public function resolveBackendUrl(): string
    {
        $apiUrl = (string) (config('services.backend_api.url')
            ?: env('SENAT_BACKEND_API_URL')
            ?: env('BACKEND_API_URL')
            ?: 'http://127.0.0.1:8001/api');

        $apiUrl = rtrim($apiUrl, '/');

        return str_ends_with($apiUrl, '/api') ? $apiUrl : $apiUrl.'/api';
    }

    private function http(int $timeout = 4): \Illuminate\Http\Client\PendingRequest
    {
        $req = Http::acceptJson()->timeout($timeout);
        if ($token = session('auth_token')) {
            $req = $req->withToken($token);
        }

        return $req;
    }

    private function resolvePublishTimestamp(?string $date): string
    {
        $dateOnly = $date ? substr(trim($date), 0, 10) : date('Y-m-d');
        if ($dateOnly === date('Y-m-d')) {
            return now()->format('Y-m-d H:i:s');
        }

        return $dateOnly . ' ' . now()->format('H:i:s');
    }

    private function formatBackendError(\Illuminate\Http\Client\Response $response, string $action): string
    {
        $status = $response->status();
        if ($status === 401 || $status === 403) {
            return "Sesi login Anda telah berakhir atau tidak memiliki izin Admin untuk {$action} berita (HTTP {$status}). Silakan Logout lalu Login kembali.";
        }

        $msg = $response->json('message');
        return "Gagal {$action} berita di Backend (" . ($msg ?: "HTTP {$status}") . ').';
    }

    public function all(): array
    {
        $apiUrl = $this->resolveBackendUrl();

        try {
            $response = $this->http(3)->get("{$apiUrl}/berita", ['all' => 1]);

            if ($response->successful()) {
                $raw = $response->json();
                $items = isset($raw['data']) && is_array($raw['data'])
                    ? $raw['data']
                    : (is_array($raw) && !isset($raw['current_page']) ? $raw : null);

                if (is_array($items)) {
                    if (empty($items)) {
                        return [];
                    }

                    $backendPosts = array_map(function ($b) {
                        $isPublished = !empty($b['tanggal_publish']);
                        $bodyRaw = (string) ($b['isi'] ?? '');
                        $excerpt = !empty($b['ringkasan'])
                            ? (string) $b['ringkasan']
                            : Str::limit(strip_tags($bodyRaw), 180);

                        return [
                            'id' => $b['id_berita'] ?? 1,
                            'title' => $b['judul'] ?? '',
                            'slug' => Str::slug($b['judul'] ?? 'berita-' . ($b['id_berita'] ?? 1)),
                            'category' => !empty($b['kategori']) ? (string) $b['kategori'] : 'Warta Senat',
                            'date' => $isPublished ? substr((string) $b['tanggal_publish'], 0, 10) : (!empty($b['created_at']) ? substr((string) $b['created_at'], 0, 10) : date('Y-m-d')),
                            'published_at' => $isPublished ? $b['tanggal_publish'] : null,
                            'status' => $isPublished ? 'Terpublikasi' : 'Draf',
                            'excerpt' => $excerpt,
                            'thumbnail' => !empty($b['gambar']) ? $b['gambar'] : 'https://images.unsplash.com/photo-1541339907198-e08756dedf3f?auto=format&fit=crop&w=800&q=80',
                            'images' => array_values(array_unique(array_filter(
                                [$b['gambar'] ?? null, ...(is_array($b['galeri'] ?? null) ? $b['galeri'] : [])],
                                fn ($image) => is_string($image) && $image !== ''
                            ))),
                            'attachments' => is_array($b['lampiran'] ?? null) ? $b['lampiran'] : [],
                            'author' => $b['user']['nama'] ?? 'Sekretariat Senat Polines',
                            'body' => explode("\n\n", $bodyRaw),
                        ];
                    }, $items);

                    // Retain local media for backend records created before gallery fields were added.
                    $fallbackPosts = $this->fallback->all();
                    $fallbackBySlug = [];
                    foreach ($fallbackPosts as $fallbackPost) {
                        $fallbackBySlug[$fallbackPost['slug'] ?? ''] = $fallbackPost;
                    }

                    foreach ($backendPosts as &$backendPost) {
                        $localPost = $fallbackBySlug[$backendPost['slug'] ?? ''] ?? null;
                        if ($localPost) {
                            $backendPost['images'] = array_values(array_unique(array_filter(
                                [
                                    ...(is_array($backendPost['images'] ?? null) ? $backendPost['images'] : []),
                                    ...(is_array($localPost['images'] ?? null) ? $localPost['images'] : []),
                                ],
                                fn ($image) => is_string($image) && $image !== ''
                            )));

                            $backendAttachments = is_array($backendPost['attachments'] ?? null)
                                ? $backendPost['attachments']
                                : [];
                            $localAttachments = is_array($localPost['attachments'] ?? null)
                                ? $localPost['attachments']
                                : [];
                            $backendAttachmentUrls = array_column($backendAttachments, 'url');
                            $backendPost['attachments'] = [
                                ...$backendAttachments,
                                ...array_values(array_filter(
                                    $localAttachments,
                                    fn ($attachment) => is_array($attachment)
                                        && ! in_array($attachment['url'] ?? null, $backendAttachmentUrls, true)
                                )),
                            ];
                        }
                    }
                    unset($backendPost);

                    // Urutkan berita: tanggal terbaru di posisi paling atas
                    usort($backendPosts, function ($a, $b) {
                        $cmp = strcmp(
                            $b['published_at'] ?? $b['date'] ?? '',
                            $a['published_at'] ?? $a['date'] ?? ''
                        );
                        if ($cmp !== 0) {
                            return $cmp;
                        }
                        return ((int)($b['id'] ?? 0)) <=> ((int)($a['id'] ?? 0));
                    });

                    return $backendPosts;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Interoperabilitas API Berita fallback ke local cache: ' . $e->getMessage());
        }

        return $this->fallback->all();
    }

    public function findBySlug(string $slug): ?array
    {
        foreach ($this->all() as $post) {
            if (($post['slug'] ?? '') === $slug) {
                return $post;
            }
        }

        return $this->fallback->findBySlug($slug);
    }

    public function create(array $data): array
    {
        $apiUrl = $this->resolveBackendUrl();
        $bodyText = $data['body_text'] ?? (is_array($data['body'] ?? null) ? implode("\n\n", $data['body']) : ($data['body'] ?? ''));
        $isPublished = ($data['status'] ?? 'Terpublikasi') === 'Terpublikasi';

        try {
            $response = $this->http(5)->post("{$apiUrl}/berita", [
                'id_user' => (int) ($data['id_user'] ?? (auth()->id() ?: session('auth_user_id', 1))),
                'judul' => $data['title'] ?? 'Warta Senat',
                'kategori' => $data['category'] ?? 'Warta Senat',
                'ringkasan' => !empty($data['excerpt']) ? $data['excerpt'] : null,
                'isi' => $bodyText,
                'gambar' => $data['thumbnail'] ?? null,
                'galeri' => $data['images'] ?? [],
                'lampiran' => $data['attachments'] ?? [],
                'tanggal_publish' => $isPublished ? $this->resolvePublishTimestamp($data['date'] ?? null) : null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Gagal sinkronisasi create berita ke API backend: ' . $e->getMessage());
            throw new \RuntimeException('Gagal menghubungi Backend API saat menyimpan berita: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            Log::warning('Backend menolak create berita.', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new \RuntimeException($this->formatBackendError($response, 'menyimpan'));
        }

        $created = $response->json();
        $createdId = $created['id_berita'] ?? ($created['data']['id_berita'] ?? null);
        if ($createdId !== null) {
            $data['id'] = (int) $createdId;
        }

        return $this->fallback->create($data);
    }

    public function update(int|string $id, array $data): bool
    {
        $apiUrl = $this->resolveBackendUrl();
        $payload = [];

        if (isset($data['title'])) {
            $payload['judul'] = $data['title'];
        }
        if (isset($data['category'])) {
            $payload['kategori'] = $data['category'];
        }
        if (array_key_exists('excerpt', $data)) {
            $payload['ringkasan'] = !empty($data['excerpt']) ? $data['excerpt'] : null;
        }
        if (isset($data['body']) || isset($data['body_text'])) {
            $payload['isi'] = $data['body_text'] ?? (is_array($data['body']) ? implode("\n\n", $data['body']) : $data['body']);
        }
        if (isset($data['thumbnail'])) {
            $payload['gambar'] = $data['thumbnail'];
        }
        if (isset($data['images'])) {
            $payload['galeri'] = $data['images'];
        }
        if (isset($data['attachments'])) {
            $payload['lampiran'] = $data['attachments'];
        }
        if (isset($data['status'])) {
            $payload['tanggal_publish'] = $data['status'] === 'Terpublikasi'
                ? $this->resolvePublishTimestamp($data['date'] ?? null)
                : null;
        }

        if (!empty($payload)) {
            try {
                $response = $this->http(5)->put("{$apiUrl}/berita/{$id}", $payload);
            } catch (\Throwable $e) {
                Log::warning('Gagal sinkronisasi update berita ke API backend: ' . $e->getMessage());
                throw new \RuntimeException('Gagal menghubungi Backend API saat memperbarui berita: ' . $e->getMessage(), 0, $e);
            }

            if ($response->status() === 404) {
                return false;
            }

            if (! $response->successful()) {
                Log::warning('Backend menolak update berita.', [
                    'post_id' => $id,
                    'status' => $response->status(),
                ]);
                throw new \RuntimeException($this->formatBackendError($response, 'memperbarui'));
            }
        }

        $this->fallback->update($id, $data);

        return true;
    }

    public function delete(int|string $id): bool
    {
        $apiUrl = $this->resolveBackendUrl();

        try {
            $response = $this->http(5)->delete("{$apiUrl}/berita/{$id}");
        } catch (\Throwable $e) {
            Log::warning('Gagal sinkronisasi delete berita ke API backend: ' . $e->getMessage());
            throw new \RuntimeException('Gagal menghubungi Backend API saat menghapus berita: ' . $e->getMessage(), 0, $e);
        }

        if ($response->status() === 404) {
            return false;
        }

        if (! $response->successful()) {
            throw new \RuntimeException($this->formatBackendError($response, 'menghapus'));
        }

        $this->fallback->delete($id);

        return true;
    }

    public function publish(int|string $id): bool
    {
        $apiUrl = $this->resolveBackendUrl();

        try {
            $response = $this->http(5)->put("{$apiUrl}/berita/{$id}", [
                'tanggal_publish' => now()->format('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Gagal sinkronisasi publish berita ke API backend: ' . $e->getMessage());
            throw new \RuntimeException('Gagal menghubungi Backend API saat mempublikasikan berita: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            throw new \RuntimeException($this->formatBackendError($response, 'mempublikasikan'));
        }

        $this->fallback->publish($id);

        return true;
    }
}
