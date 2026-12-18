<?php

namespace App\Console\Commands;

use App\Services\PemeliharaanService;
use Illuminate\Console\Command;

class PemeliharaanHarian extends Command
{
    protected $signature = 'pemeliharaan:harian';

    protected $description = 'Memeriksa ambang Admin, akun dorman, dan membuat notifikasi dalam aplikasi';

    public function handle(PemeliharaanService $pemeliharaan): int
    {
        $jumlah = $pemeliharaan->jalankan();
        $this->info('Pemeriksaan harian selesai: '.json_encode($jumlah));

        return self::SUCCESS;
    }
}
