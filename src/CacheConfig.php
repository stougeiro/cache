<?php declare(strict_types=1);

namespace STDW\Cache;

use STDW\Cache\Exception\CacheException;
use STDW\Cache\Spec\CacheConfigInterface;


class CacheConfig implements CacheConfigInterface
{
    /**
     * @var string
     */
    protected string $handler;

    /**
     * @var string
     */
    protected string $storage;

    /**
     * @var bool
     */
    protected bool $associative;


    /**
     * @param array{
     *    handler?: string,
     *    storage?: string,
     *    associative?: bool,
     * } $config
     */
    public function __construct(array $config)
    {
        $defaults = [
            'handler' => 'file',
            'storage' => '',
            'associative' => false,
        ];

        $config = array_replace($defaults, $config);

        $this->handler = $this->validateHandler($config['handler']);
        $this->storage = $this->validateStorage($config['storage']);
        $this->associative = (bool) $config['associative'];
    }


    /**
     * @return string
     */
    public function handler(): string
    {
        return $this->handler;
    }

    /**
     * @return string
     */
    public function storage(): string
    {
        return $this->storage;
    }

    /**
     * @return bool
     */
    public function associative(): bool
    {
        return $this->associative;
    }


    /**
     * @param string $handler
     * @return string
     */
    protected function validateHandler(string $handler): string
    {
        return match ($handler) {
            'file', 'sqlite' => $handler,

            default => throw new CacheException("Unknown cache handler: {$handler}"),
        };
    }

    /**
     * @param string $path
     * @return string
     */
    protected function validateStorage(string $path): string
    {
        if ($path === '') {
            return $this->getDefaultSavePath();
        }

        if ( ! is_dir($path)) {
            $parent = dirname($path);

            if ( ! is_dir($parent) || ! is_writable($parent)) {
                throw new CacheException("Could not create the cache storage directory: {$path}");
            }

            if ( ! @mkdir($path, 0755, true) && ! is_dir($path)) {
                throw new CacheException("Could not create the cache storage directory: {$path}");
            }
        }

        if ( ! is_writable($path)) {
            throw new CacheException("The cache storage directory is not writable: {$path}");
        }

        return $path;
    }

    /**
     * @return string
     */
    protected function getDefaultSavePath(): string
    {
        return sys_get_temp_dir();
    }
}
