<?php declare(strict_types=1);

use STDW\Cache\CacheConfig;
use STDW\Cache\Exception\CacheException;
use Tests\Support\TestableCacheConfig;

test('default handler is file', function () {
    $config = new CacheConfig([]);

    expect($config->handler())->toBe('file');
});

test('default storage is sys temp dir', function () {
    $config = new CacheConfig([]);

    expect($config->storage())->toBe(sys_get_temp_dir());
});

test('invalid handler throws', function () {
    expect(fn () => new CacheConfig(['handler' => 'redis']))
        ->toThrow(CacheException::class);
});

test('handler sqlite is accepted', function () {
    $config = new CacheConfig(['handler' => 'sqlite']);

    expect($config->handler())->toBe('sqlite');
});

test('handler file is accepted', function () {
    $config = new CacheConfig(['handler' => 'file']);

    expect($config->handler())->toBe('file');
});

test('valid storage path is kept', function () {
    $config = new CacheConfig(['storage' => $this->testStorage]);

    expect($config->storage())->toBe($this->testStorage);
});

test('invalid storage throws', function () {
    expect(fn () => new CacheConfig(['storage' => '/dev/null/cache']))
        ->toThrow(CacheException::class);
});

test('storage path that is an existing file throws', function () {
    $path = sys_get_temp_dir() . '/cache_config_file_' . uniqid('', true);
    file_put_contents($path, 'not a directory');

    try {
        expect(fn () => new CacheConfig(['storage' => $path]))
            ->toThrow(CacheException::class);
    } finally {
        unlink($path);
    }
});

test('non-writable storage throws', function () {
    expect(fn () => new TestableCacheConfig(['storage' => $this->testStorage], failWritable: true))
        ->toThrow(CacheException::class);
});

test('storage creation failure throws', function () {
    $path = $this->testStorage . DIRECTORY_SEPARATOR . 'newdir';

    expect(fn () => new TestableCacheConfig(['storage' => $path], failMkdir: true))
        ->toThrow(CacheException::class);
});

test('mkdir helper returns false when creation fails', function () {
    $config = new TestableCacheConfig([]);

    expect($config->callDoMkdir('/dev/null/cache-' . uniqid('', true), 0755))->toBeFalse();
});

test('missing storage directory is created', function () {
    $path = sys_get_temp_dir() . '/cache_config_' . uniqid('', true);
    $config = new CacheConfig(['storage' => $path]);

    expect($config->storage())->toBe($path)
        ->and(is_dir($path))->toBeTrue();

    rmdir($path);
});

test('default associative is false', function () {
    $config = new CacheConfig([]);

    expect($config->associative())->toBeFalse();
});

test('associative can be set to true', function () {
    $config = new CacheConfig(['associative' => true]);

    expect($config->associative())->toBeTrue();
});

test('associative can be set to false explicitly', function () {
    $config = new CacheConfig(['associative' => false]);

    expect($config->associative())->toBeFalse();
});
