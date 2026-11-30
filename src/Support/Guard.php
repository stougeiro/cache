<?php declare(strict_types=1);

namespace STDW\Cache\Support;

use ErrorException;


final class Guard
{
    public static function run(callable $operation): mixed
    {
        set_error_handler(static function (
            int $severity,
            string $message,
            string $file,
            int $line,
        ): bool {
            throw new ErrorException($message, 0, $severity, $file, $line);
        });

        try {
            return $operation();
        } finally {
            restore_error_handler();
        }
    }
}
