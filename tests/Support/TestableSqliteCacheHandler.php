<?php declare(strict_types=1);

namespace Tests\Support;

use PDO;
use PDOException;
use PDOStatement;
use STDW\Cache\Handler\SqliteCacheHandler;


class TestableSqliteCacheHandler extends SqliteCacheHandler
{
    public function __construct(
        string $storage,
        bool $associative = false,
        private readonly bool $failCreatePdo = false,
        private readonly bool $failConfigure = false,
        private readonly bool $failPrepare = false,
    ) {
        parent::__construct($storage, $associative);
    }


    protected function createPdo(string $dsn): PDO
    {
        if ($this->failCreatePdo) {
            throw new PDOException('pdo open failure');
        }

        return parent::createPdo($dsn);
    }

    protected function configure(): void
    {
        if ($this->failConfigure) {
            throw new PDOException('configure failure');
        }

        parent::configure();
    }

    protected function doPrepare(string $sql): PDOStatement|false
    {
        if ($this->failPrepare) {
            return false;
        }

        return parent::doPrepare($sql);
    }
}
