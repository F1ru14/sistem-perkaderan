<?php

namespace App\Exceptions;

use RuntimeException;

class ApiException extends RuntimeException
{
    /** @param array<string, array<int, string>> $errors */
    public function __construct(
        public int $status,
        public string $kode,
        string $message,
        public array $errors = [],
        public array $meta = [],
    ) {
        parent::__construct($message);
    }
}
