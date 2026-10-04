<?php declare(strict_types=1);

    namespace STDW\Cache;

    use STDW\Cache\Spec\CacheConfigInterface;


    class CacheConfig implements CacheConfigInterface
    {
        /** @var string
         */
        protected string $handler;

        /** @var string
         */
        protected string $storage;

        /** @var bool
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


        /** @return string
         */
        public function handler(): string
        {
            return $this->handler;
        }

        /** @return string
         */
        public function storage(): string
        {
            return $this->storage;
        }

        /** @return bool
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

                default => 'file',
            };
        }

        /**
         * @param string $path
         * @return string
         */
        protected function validateStorage(string $path): string
        {
            if (is_dir($path) && is_writable($path)) {
                return $path;
            }

            return $this->getDefaultSavePath();
        }

        /** @return string
         */
        protected function getDefaultSavePath(): string
        {
            return sys_get_temp_dir();
        }
    }
