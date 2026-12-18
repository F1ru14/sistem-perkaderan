<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BeritaPublikTest extends TestCase
{
    public function test_berita_publik_dapat_diakses_tanpa_login_dan_memetakan_feed(): void
    {
        Cache::flush();
        Http::fake([
            'www.immuinsasby.com/*' => Http::response($this->feed(), 200),
        ]);

        $res = $this->getJson('/api/berita?limit=3');

        $res->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.judul', 'Berita Pertama IMM')
            ->assertJsonPath('data.0.tautan', 'https://www.immuinsasby.com/2026/12/berita-pertama.html')
            ->assertJsonPath('data.0.gambar', 'https://blogger.googleusercontent.com/img/contoh/w640-h360-c/gambar.jpg')
            ->assertJsonPath('meta.sumber', 'https://www.immuinsasby.com/')
            ->assertJsonPath('meta.tersedia', true);
        $this->assertStringNotContainsString('<p>', $res->json('data.0.ringkasan'));
        $this->assertStringContainsString('Ringkasan berita pertama yang diambil dari situs IMM.', $res->json('data.0.ringkasan'));
        $this->assertStringEndsNotWith('...', $res->json('data.0.ringkasan'));
        Http::assertSent(fn ($request) => str_contains($request->url(), '/feeds/posts/default') && $request['max-results'] === 3);
    }

    public function test_berita_memakai_cache_dan_fallback_saat_sumber_gagal(): void
    {
        Cache::forget('berita_publik_immuinsasby:3');
        Http::fake([
            'www.immuinsasby.com/*' => Http::sequence()
                ->push($this->feed(), 200)
                ->push('gagal', 500),
        ]);
        $this->getJson('/api/berita')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson('/api/berita')->assertOk()->assertJsonCount(3, 'data');

        Cache::forget('berita_publik_immuinsasby:3');
        $this->getJson('/api/berita')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.tersedia', false);
    }

    public function test_limit_berita_divalidasi(): void
    {
        $this->getJson('/api/berita?limit=99')
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_FAILED');
    }

    private function feed(): array
    {
        return [
            'feed' => [
                'entry' => [
                    [
                        'title' => ['$t' => 'Berita Pertama IMM'],
                        'link' => [['rel' => 'alternate', 'href' => 'https://www.immuinsasby.com/2026/12/berita-pertama.html']],
                        'published' => ['$t' => '2026-12-06T20:55:07.551+07:00'],
                        'summary' => ['$t' => '<p>Ringkasan <strong>berita</strong> pertama yang diambil dari situs IMM.</p><p>'.str_repeat('Isi tambahan berita. ', 20).'</p>'],
                        'media$thumbnail' => ['url' => 'https://blogger.googleusercontent.com/img/contoh/s72-c/gambar.jpg'],
                    ],
                    [
                        'title' => ['$t' => 'Berita Kedua IMM'],
                        'link' => [['rel' => 'alternate', 'href' => 'https://www.immuinsasby.com/2026/11/berita-kedua.html']],
                        'published' => ['$t' => '2026-11-21T20:49:26.019+07:00'],
                        'content' => ['$t' => '<p>Isi berita kedua.</p>'],
                    ],
                    [
                        'title' => ['$t' => 'Berita Ketiga IMM'],
                        'link' => [['rel' => 'alternate', 'href' => 'https://www.immuinsasby.com/2026/11/berita-ketiga.html']],
                        'published' => ['$t' => '2026-11-14T21:41:52.545+07:00'],
                        'content' => ['$t' => '<p>Isi berita ketiga.</p>'],
                    ],
                ],
            ],
        ];
    }
}
