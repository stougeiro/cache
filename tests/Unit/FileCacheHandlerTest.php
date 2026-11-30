<?php declare(strict_types=1);

use STDW\Cache\Handler\FileCacheHandler;
use Tests\Support\TestableFileCacheHandler;

beforeEach(function () {
    $this->handler = new FileCacheHandler($this->testStorage);
});

test('set creates sharded subdirectory', function () {
    $this->handler->set('key', 'value');

    $hash = md5('key');
    $shard = substr($hash, 0, 2);
    $expectedDir = $this->testStorage . DIRECTORY_SEPARATOR . $shard;

    expect(is_dir($expectedDir))->toBeTrue()
        ->and(is_file($expectedDir . DIRECTORY_SEPARATOR . $hash . '.cache'))->toBeTrue();
});

test('file format has TTL on first line', function () {
    $this->handler->set('key', 'value', 300);

    $hash = md5('key');
    $path = $this->testStorage . DIRECTORY_SEPARATOR . substr($hash, 0, 2)
        . DIRECTORY_SEPARATOR . $hash . '.cache';

    $handle = fopen($path, 'r');
    $firstLine = fgets($handle);
    fclose($handle);

    $ttlTimestamp = (int) trim($firstLine);

    expect($ttlTimestamp)->toBeGreaterThan(time() + 290)
        ->and($ttlTimestamp)->toBeLessThanOrEqual(time() + 300);
});

test('has deletes expired file physically', function () {
    $this->handler->set('key', 'value', -1);

    $hash = md5('key');
    $path = $this->testStorage . DIRECTORY_SEPARATOR . substr($hash, 0, 2)
        . DIRECTORY_SEPARATOR . $hash . '.cache';

    expect(is_file($path))->toBeTrue();

    $this->handler->has('key');

    expect(is_file($path))->toBeFalse();
});

test('clear removes empty subdirectories', function () {
    $this->handler->set('key1', 'value1');
    $this->handler->set('key2', 'value2');

    $dirsBefore = glob($this->testStorage . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR);

    expect(count($dirsBefore))->toBeGreaterThan(0);

    $this->handler->clear();

    $dirsAfter = glob($this->testStorage . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR);

    expect($dirsAfter)->toBeEmpty();
});

test('delete returns false for nonexistent key', function () {
    expect($this->handler->delete('nonexistent'))->toBeFalse();
});

test('delete returns true for an existing key', function () {
    $this->handler->set('key', 'value');

    expect($this->handler->delete('key'))->toBeTrue();
});

test('clear keeps non-cache files and directories', function () {
    $this->handler->set('key', 'value');

    $keepFile = $this->testStorage . DIRECTORY_SEPARATOR . 'keep.txt';
    $keepDir = $this->testStorage . DIRECTORY_SEPARATOR . 'custom';

    file_put_contents($keepFile, 'keep');
    mkdir($keepDir, 0755, true);
    file_put_contents($keepDir . DIRECTORY_SEPARATOR . 'keep.txt', 'keep');

    expect($this->handler->clear())->toBeTrue()
        ->and(is_file($keepFile))->toBeTrue()
        ->and(is_file($keepDir . DIRECTORY_SEPARATOR . 'keep.txt'))->toBeTrue();
});

test('has and get return fallbacks when the file cannot be opened', function () {
    $handler = new TestableFileCacheHandler($this->testStorage);
    $handler->set('key', 'value');
    $handler->failFopen = true;

    expect($handler->has('key'))->toBeFalse()
        ->and($handler->get('key', 'fallback'))->toBe('fallback');
});

test('set returns false when the write fails', function () {
    $handler = new TestableFileCacheHandler($this->testStorage);
    $handler->failWrite = true;

    expect($handler->set('key', 'value'))->toBeFalse();
});

test('set returns false when the rename fails', function () {
    $handler = new TestableFileCacheHandler($this->testStorage);
    $handler->failRename = true;

    expect($handler->set('key', 'value'))->toBeFalse();
});

test('clear returns false when the storage is missing', function () {
    $handler = new FileCacheHandler($this->testStorage . DIRECTORY_SEPARATOR . 'missing');

    expect($handler->clear())->toBeFalse();
});

test('clear returns false when the iterator fails', function () {
    $handler = new TestableFileCacheHandler($this->testStorage);
    $handler->failIterator = true;

    expect($handler->clear())->toBeFalse();
});

test('native helpers return false when the operation fails', function () {
    $handler = new TestableFileCacheHandler($this->testStorage);
    $missing = $this->testStorage . DIRECTORY_SEPARATOR . 'missing-' . uniqid('', true);

    expect($handler->callDoRename($missing, $missing . '-to'))->toBeFalse()
        ->and($handler->callDoUnlink($missing))->toBeFalse()
        ->and($handler->callDoRmdir($missing))->toBeFalse()
        ->and($handler->callIsEmptyDirectory($missing))->toBeFalse();
});
