<?php

namespace App\Exceptions;

use RuntimeException;

class StateConflictException extends RuntimeException
{
    /** @param array<string, mixed> $meta */
    public function __construct(
        string $message = 'Data sudah berubah. Muat ulang halaman lalu coba lagi.',
        public string $kode = 'STATE_CONFLICT',
        public array $meta = [],
    ) {
        parent::__construct($message);
    }
}
