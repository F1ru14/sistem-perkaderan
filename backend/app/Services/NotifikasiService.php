<?php

namespace App\Services;

use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

class NotifikasiService
{
    public function kirim(
        string $userId,
        string $jenis,
        string $judul,
        string $pesan,
        string $entitasJenis,
        string $entitasId,
        string $kunciDeduplikasi,
    ): void {
        try {
            Notifikasi::firstOrCreate(
                ['user_id' => $userId, 'kunci_deduplikasi' => $kunciDeduplikasi],
                [
                    'jenis' => $jenis,
                    'judul' => mb_substr($judul, 0, 120),
                    'pesan' => mb_substr($pesan, 0, 300),
                    'entitas_jenis' => $entitasJenis,
                    'entitas_id' => $entitasId,
                ],
            );
        } catch (Throwable $e) {
            Log::warning('Gagal membuat notifikasi', ['jenis' => $jenis, 'error' => $e->getMessage()]);
        }
    }

    public function keAdmin(string $jenis, string $judul, string $pesan, string $entitasJenis, string $entitasId, string $kunci): void
    {
        foreach (User::where('role', 'admin')->where('status', 'aktif')->pluck('id') as $adminId) {
            $this->kirim($adminId, $jenis, $judul, $pesan, $entitasJenis, $entitasId, $kunci);
        }
    }
}
