<?php

namespace App\Exceptions;

use RuntimeException;

class DemoReadOnlyException extends RuntimeException
{
    public function __construct(?string $message = null)
    {
        parent::__construct($message ?? 'Mode Demo (Read-Only): Perubahan data tidak diizinkan.');
    }
}
