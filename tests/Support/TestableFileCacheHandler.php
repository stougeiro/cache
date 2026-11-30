<?php declare(strict_types=1);

namespace Tests\Support;

use RecursiveIteratorIterator;
use RuntimeException;
use STDW\Cache\Handler\FileCacheHandler;


class TestableFileCacheHandler extends FileCacheHandler
{
    public bool $failFopen = false;

    public bool $failWrite = false;

    public bool $failRename = false;

    public bool $failIterator = false;


    /**
     * @return resource|false
     */
    protected function doFopen(string $path, string $mode)
    {
        if ($this->failFopen) {
            return false;
        }

        return parent::doFopen($path, $mode);
    }

    protected function doFilePutContents(string $path, string $contents, int $flags = 0): int|false
    {
        if ($this->failWrite) {
            return false;
        }

        return parent::doFilePutContents($path, $contents, $flags);
    }

    protected function doRename(string $from, string $to): bool
    {
        if ($this->failRename) {
            return false;
        }

        return parent::doRename($from, $to);
    }

    protected function createIterator(): RecursiveIteratorIterator
    {
        if ($this->failIterator) {
            throw new RuntimeException('iterator failure');
        }

        return parent::createIterator();
    }

    public function callDoRename(string $from, string $to): bool
    {
        return parent::doRename($from, $to);
    }

    public function callDoUnlink(string $path): bool
    {
        return parent::doUnlink($path);
    }

    public function callDoRmdir(string $path): bool
    {
        return parent::doRmdir($path);
    }

    public function callIsEmptyDirectory(string $path): bool
    {
        return parent::isEmptyDirectory($path);
    }
}
