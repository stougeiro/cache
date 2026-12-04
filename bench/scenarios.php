<?php declare(strict_types=1);

use Bench\Support\CacheHandlerFixture;
use STDW\Bench\Scenario;
use STDW\Cache\Handler\FileCacheHandler;
use STDW\Cache\Handler\SqliteCacheHandler;

$seed = static function (CacheHandlerFixture $fixture): void {
    for ($i = 0; $i < 1000; $i++) {
        $fixture->handler->set("seed_{$i}", "value_{$i}");
    }
};

$cacheScenarios = static function (string $prefix, string $kind) use ($seed): array {
    $fixture = static fn (): CacheHandlerFixture => $kind === 'file'
        ? CacheHandlerFixture::file()
        : CacheHandlerFixture::sqlite();

    $newHandler = static fn (string $dir): FileCacheHandler|SqliteCacheHandler => $kind === 'file'
        ? new FileCacheHandler($dir)
        : new SqliteCacheHandler($dir);

    return [
        "{$prefix}.set" => Scenario::make(
            iterations: 1000,
            setup: $fixture,
            run: static fn (CacheHandlerFixture $fixture, int $i): bool => $fixture->handler->set("bench_{$i}", "value_{$i}"),
            teardown: static function (CacheHandlerFixture $fixture): void { $fixture->cleanup(); },
        ),
        "{$prefix}.get" => Scenario::make(
            iterations: 1000,
            setup: static function () use ($fixture, $seed): CacheHandlerFixture {
                $handler = $fixture();
                $seed($handler);

                return $handler;
            },
            run: static fn (CacheHandlerFixture $fixture, int $i): mixed => $fixture->handler->get("seed_{$i}"),
            teardown: static function (CacheHandlerFixture $fixture): void { $fixture->cleanup(); },
        ),
        "{$prefix}.has" => Scenario::make(
            iterations: 1000,
            setup: static function () use ($fixture, $seed): CacheHandlerFixture {
                $handler = $fixture();
                $seed($handler);

                return $handler;
            },
            run: static fn (CacheHandlerFixture $fixture, int $i): bool => $fixture->handler->has("seed_{$i}"),
            teardown: static function (CacheHandlerFixture $fixture): void { $fixture->cleanup(); },
        ),
        "{$prefix}.delete" => Scenario::make(
            iterations: 1000,
            setup: static function () use ($fixture, $seed): CacheHandlerFixture {
                $handler = $fixture();
                $seed($handler);

                return $handler;
            },
            run: static fn (CacheHandlerFixture $fixture, int $i): bool => $fixture->handler->delete("seed_{$i}"),
            teardown: static function (CacheHandlerFixture $fixture): void { $fixture->cleanup(); },
        ),
        "{$prefix}.clear" => Scenario::make(
            iterations: 1,
            samples: 5,
            warmup: 0,
            setup: static function () use ($fixture, $seed): CacheHandlerFixture {
                $handler = $fixture();
                $seed($handler);

                return $handler;
            },
            run: static fn (CacheHandlerFixture $fixture, int $i): bool => $fixture->handler->clear(),
            teardown: static function (CacheHandlerFixture $fixture): void { $fixture->cleanup(); },
        ),
        "{$prefix}.large_value" => Scenario::make(
            iterations: 10,
            samples: 3,
            warmup: 0,
            setup: $fixture,
            run: static fn (CacheHandlerFixture $fixture, int $i): bool => $fixture->handler->set('large', str_repeat('data_payload_', 80000)),
            teardown: static function (CacheHandlerFixture $fixture): void { $fixture->cleanup(); },
        ),
        "{$prefix}.handler_construct" => Scenario::make(
            iterations: $kind === 'file' ? 1000 : 100,
            samples: 3,
            setup: static fn (): string => CacheHandlerFixture::tempDir(),
            run: static function (string $dir, int $i) use ($newHandler): void {
                $newHandler($dir);
            },
            teardown: static function (string $dir): void { CacheHandlerFixture::removeDir($dir); },
        ),
    ];
};

return [
    ...$cacheScenarios('file', 'file'),
    ...$cacheScenarios('sqlite', 'sqlite'),
];
