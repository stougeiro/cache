<?php declare(strict_types=1);

use STDW\Cache\Support\Guard;

test('guard returns the operation result', function () {
    expect(Guard::run(static fn (): string => 'ok'))->toBe('ok');
});

test('guard converts warnings into ErrorException', function () {
    expect(fn () => Guard::run(static fn () => mkdir('/dev/null/guard-' . uniqid('', true))))
        ->toThrow(ErrorException::class);
});
