<?php declare(strict_types=1);

namespace Tests\Support;

use STDW\Cache\CacheConfig;


class TestableCacheConfig extends CacheConfig
{
    public function __construct(
        array $config,
        private readonly bool $failWritable = false,
        private readonly bool $failMkdir = false,
    ) {
        parent::__construct($config);
    }


    protected function doMkdir(string $path, int $mode): bool
    {
        if ($this->failMkdir) {
            return false;
        }

        return parent::doMkdir($path, $mode);
    }

    protected function doIsWritable(string $path): bool
    {
        if ($this->failWritable) {
            return false;
        }

        return parent::doIsWritable($path);
    }

    public function callDoMkdir(string $path, int $mode): bool
    {
        return parent::doMkdir($path, $mode);
    }
}
