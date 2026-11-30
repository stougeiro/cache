<?php declare(strict_types=1);

namespace STDW\Cache\Handler;

use STDW\Cache\Spec\CacheHandlerInterface;
use STDW\Cache\Support\Guard;

use ErrorException;
use RecursiveIteratorIterator;
use RecursiveDirectoryIterator;
use FilesystemIterator;
use SplFileInfo;
use Throwable;
use UnexpectedValueException;


class FileCacheHandler implements CacheHandlerInterface
{
    public function __construct(
        protected string $storage,
        protected bool $associative = false)
    { }


    /**
     * @param string $key
     * @return bool
     */
    public function has(string $key): bool
    {
        $path = $this->getPath($key);

        if ( ! is_file($path)) {
            return false;
        }

        $handle = static::doFopen($path, 'r');

        if ($handle === false) {
            return false;
        }

        $line = fgets($handle);
        fclose($handle);

        if ($line === false || ((int) $line) < time()) {
            $this->doUnlink($path);

            return false;
        }

        return true;
    }

    /**
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $path = $this->getPath($key);

        if ( ! is_file($path)) {
            return $default;
        }

        $handle = static::doFopen($path, 'r');

        if ($handle === false) {
            return $default;
        }

        $line = fgets($handle);

        if ($line === false || ((int) $line) < time()) {
            fclose($handle);
            $this->doUnlink($path);

            return $default;
        }

        $data = stream_get_contents($handle);
        fclose($handle);

        $data = json_decode($data, $this->associative);

        if ($data === null && json_last_error() !== JSON_ERROR_NONE) {
            $this->doUnlink($path);

            return $default;
        }

        return $data;
    }

    /**
     * @param string $key
     * @param mixed $value
     * @param int $ttl
     * @return bool
     */
    public function set(string $key, mixed $value, int $ttl = 300): bool
    {
        $encoded = json_encode($value);

        if ($encoded === false) {
            return false;
        }

        $path = $this->setPath($key);
        $temporary = $path .'.'. bin2hex(random_bytes(6)) .'.tmp';
        $content = (time() + $ttl) ."\n". $encoded;

        if (static::doFilePutContents($temporary, $content, LOCK_EX) === false) {
            return false;
        }

        if ( ! static::doRename($temporary, $path)) {
            $this->doUnlink($temporary);

            return false;
        }

        return true;
    }

    /**
     * @param string $key
     * @return bool
     */
    public function delete(string $key): bool
    {
        $path = $this->getPath($key);

        if ( ! is_file($path)) {
            return false;
        }

        return $this->doUnlink($path);
    }

    /**
     * @return bool
     */
    public function clear(): bool
    {
        if ( ! is_dir($this->storage)) {
            return false;
        }

        try {
            $iterator = $this->createIterator();

            $success = true;

            /**
             * @var SplFileInfo $file
             */
            foreach ($iterator as $file) {
                if ($file->isFile() && $file->getExtension() === 'cache') {
                    $success = $this->doUnlink($file->getPathname()) && $success;
                    continue;
                }

                if ($file->isDir() && $this->isEmptyDirectory($file->getPathname())) {
                    $this->doRmdir($file->getPathname());
                }
            }

            return $success;
        } catch (Throwable) {
            return false;
        }
    }


    /**
     * @return resource|false
     */
    protected function doFopen(string $path, string $mode)
    {
        return fopen($path, $mode);
    }


    protected function doFilePutContents(string $path, string $contents, int $flags = 0): int|false
    {
        return file_put_contents($path, $contents, $flags);
    }


    protected function doRename(string $from, string $to): bool
    {
        try {
            return (bool) Guard::run(static fn (): bool => rename($from, $to));
        } catch (ErrorException) {
            return false;
        }
    }

    protected function doUnlink(string $path): bool
    {
        try {
            return (bool) Guard::run(static fn (): bool => unlink($path));
        } catch (ErrorException) {
            return false;
        }
    }

    protected function doRmdir(string $path): bool
    {
        try {
            return (bool) Guard::run(static fn (): bool => rmdir($path));
        } catch (ErrorException) {
            return false;
        }
    }


    /**
     * @return RecursiveIteratorIterator<RecursiveDirectoryIterator>
     */
    protected function createIterator(): RecursiveIteratorIterator
    {
        return new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->storage, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
    }


    /**
     * @param string $path
     * @return bool
     */
    protected function isEmptyDirectory(string $path): bool
    {
        try {
            $iterator = new FilesystemIterator($path, FilesystemIterator::SKIP_DOTS);

            return ! $iterator->valid();
        } catch (UnexpectedValueException) {
            return false;
        }
    }


    /**
     * @param string $key
     * @return string
     */
    protected function getPath(string $key): string
    {
        $hash = md5($key);
        $dir = $this->storage . DIRECTORY_SEPARATOR . substr($hash, 0, 2) . DIRECTORY_SEPARATOR;

        return $dir . $hash.'.cache';
    }

    /**
     * @param string $key
     * @return string
     */
    protected function setPath(string $key): string
    {
        $path = $this->getPath($key);
        $dir = dirname($path);

        if ( ! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $path;
    }
}
