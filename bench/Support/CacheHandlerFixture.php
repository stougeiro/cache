<?php declare(strict_types=1);

namespace Bench\Support;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use STDW\Cache\Handler\FileCacheHandler;
use STDW\Cache\Handler\SqliteCacheHandler;

final class CacheHandlerFixture
{
    public function __construct(
        public readonly string $dir,
        public readonly FileCacheHandler|SqliteCacheHandler $handler,
    ) { }


    public static function file(?string $dir = null): self
    {
        $dir ??= self::tempDir();

        return new self($dir, new FileCacheHandler($dir));
    }

    public static function sqlite(?string $dir = null): self
    {
        $dir ??= self::tempDir();

        return new self($dir, new SqliteCacheHandler($dir));
    }

    public static function tempDir(): string
    {
        $dir = sys_get_temp_dir() . '/stougeiro_cache_bench_' . uniqid('', true);

        if ( ! is_dir($dir)) {
            mkdir($dir, 0700, true);
        }

        return $dir;
    }

    public static function removeDir(string $dir): void
    {
        if ( ! is_dir($dir)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }

        rmdir($dir);
    }

    public function cleanup(): void
    {
        $this->handler->clear();
        self::removeDir($this->dir);
    }
}
