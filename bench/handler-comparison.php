<?php declare(strict_types=1);

use STDW\Cache\Handler\FileCacheHandler;
use STDW\Cache\Handler\SqliteCacheHandler;

require __DIR__ . '/../vendor/autoload.php';

/**
 * @param callable(int): void $operation
 * @return float Milliseconds.
 */
function benchmark(callable $operation, int $iterations = 1000): float
{
    $start = microtime(true);

    for ($i = 0; $i < $iterations; $i++) {
        $operation($i);
    }

    return (microtime(true) - $start) * 1000;
}

/**
 * @return string
 */
function makeTemporaryDirectory(string $prefix): string
{
    $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $prefix . bin2hex(random_bytes(6));

    if ( ! mkdir($path, 0755, true) && ! is_dir($path)) {
        fwrite(STDERR, "Could not create temporary directory: {$path}\n");
        exit(1);
    }

    return $path;
}

/**
 * @param string $directory
 * @return void
 */
function removeDirectory(string $directory): void
{
    $entries = glob($directory . DIRECTORY_SEPARATOR . '*');

    foreach ($entries === false ? [] : $entries as $entry) {
        is_dir($entry) ? removeDirectory($entry) : unlink($entry);
    }

    rmdir($directory);
}

$fileDirectory = makeTemporaryDirectory('cache_bench_file_');
$sqliteDirectory = makeTemporaryDirectory('cache_bench_sqlite_');

$file = new FileCacheHandler($fileDirectory);
$sqlite = new SqliteCacheHandler($sqliteDirectory);

$fileSet = benchmark(static fn (int $i) => $file->set("bench_{$i}", "value_{$i}"));
$sqliteSet = benchmark(static fn (int $i) => $sqlite->set("bench_{$i}", "value_{$i}"));
$fileGet = benchmark(static fn (int $i) => $file->get("bench_{$i}"));
$sqliteGet = benchmark(static fn (int $i) => $sqlite->get("bench_{$i}"));

printf("%-6s %14s %14s %10s\n", 'op', 'file (ms)', 'sqlite (ms)', 'ratio');
printf("%-6s %14.2f %14.2f %9.1fx\n", 'set', $fileSet, $sqliteSet, $fileSet / max($sqliteSet, 0.01));
printf("%-6s %14.2f %14.2f %9.1fx\n", 'get', $fileGet, $sqliteGet, $fileGet / max($sqliteGet, 0.01));

$file->clear();
$sqlite->clear();

removeDirectory($fileDirectory);
removeDirectory($sqliteDirectory);
