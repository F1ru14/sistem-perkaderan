<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class BeritaController extends Controller
{
    private const SUMBER = 'https://www.immuinsasby.com/';

    private const FEED = 'https://www.immuinsasby.com/feeds/posts/default';

    public function index(Request $request)
    {
        $data = $request->validate([
            'limit' => ['nullable', 'integer', 'min:1', 'max:6'],
        ], [
            'limit.integer' => 'Filter tidak valid.',
            'limit.min' => 'Filter tidak valid.',
            'limit.max' => 'Filter tidak valid.',
        ]);
        $limit = (int) ($data['limit'] ?? 3);
        $cacheKey = 'berita_publik_immuinsasby:'.$limit;
        $tersimpan = Cache::get($cacheKey);
        if (is_array($tersimpan)) {
            return response()->json($tersimpan);
        }

        try {
            $respons = $this->klien()->get(self::FEED, [
                'alt' => 'json',
                'max-results' => $limit,
            ]);
            if (! $respons->successful()) {
                throw new \RuntimeException('Feed berita mengembalikan status '.$respons->status());
            }
            $payload = [
                'data' => $this->petakan($respons->json('feed.entry') ?? [], $limit),
                'meta' => [
                    'sumber' => self::SUMBER,
                    'tersedia' => true,
                ],
            ];
            Cache::put($cacheKey, $payload, now()->addMinutes(15));

            return response()->json($payload);
        } catch (Throwable $e) {
            Log::warning('Gagal mengambil berita publik IMM Uinsa Surabaya', ['error' => $e->getMessage()]);

            return response()->json([
                'data' => [],
                'meta' => [
                    'sumber' => self::SUMBER,
                    'tersedia' => false,
                ],
            ]);
        }
    }

    private function klien(): PendingRequest
    {
        return Http::acceptJson()
            ->timeout(5)
            ->connectTimeout(3)
            ->withUserAgent('SistemPerkaderanIMMUinsa/1.0');
    }

    /** @return array<int, array<string, string>> */
    private function petakan(array $entri, int $limit): array
    {
        $hasil = [];
        foreach (array_slice($entri, 0, $limit) as $item) {
            $judul = trim((string) data_get($item, 'title.$t', ''));
            $tautan = collect($item['link'] ?? [])->firstWhere('rel', 'alternate')['href'] ?? null;
            if ($judul === '' || ! $tautan) {
                continue;
            }
            $konten = (string) (data_get($item, 'summary.$t') ?? data_get($item, 'content.$t') ?? '');
            $teks = html_entity_decode(strip_tags(preg_replace('/<[^>]+>/', ' ', $konten) ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $ringkasan = Str::limit(trim(preg_replace('/\s+/u', ' ', $teks) ?? ''), 180, '');
            $gambar = data_get($item, 'media$thumbnail.url');
            if (is_string($gambar) && $gambar !== '') {
                $gambar = preg_replace('#/s72-c/#', '/w640-h360-c/', $gambar) ?? $gambar;
                if (str_starts_with($gambar, 'http://')) {
                    $gambar = 'https://'.substr($gambar, 7);
                }
            } else {
                $gambar = null;
            }

            $hasil[] = [
                'judul' => $judul,
                'tautan' => $tautan,
                'tanggal_publikasi' => (string) data_get($item, 'published.$t', ''),
                'ringkasan' => $ringkasan,
                'gambar' => $gambar,
            ];
        }

        return $hasil;
    }
}
