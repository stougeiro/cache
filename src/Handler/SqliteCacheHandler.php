<?php declare(strict_types=1);

namespace STDW\Cache\Handler;

use STDW\Cache\Exception\CacheException;
use STDW\Cache\Spec\CacheHandlerInterface;

use PDO;
use PDOException;
use PDOStatement;


class SqliteCacheHandler implements CacheHandlerInterface
{
    /**
     * @var PDO
     */
    protected PDO $pdo;

    /**
     * @var array{
     *   has: PDOStatement,
     *   get: PDOStatement,
     *   set: PDOStatement,
     *   delete: PDOStatement,
     *   clear: PDOStatement
     * }
     */
    protected array $statement;


    public function __construct(
        protected string $storage,
        protected bool $associative = false)
    {
        $database = rtrim($storage, '/\\') . DIRECTORY_SEPARATOR . 'cache.sqlite';

        try {
            $this->pdo = $this->createPdo('sqlite:'. $database);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $exception) {
            throw new CacheException("Could not open the SQLite cache database: {$database}", 0, $exception);
        }

        try {
            $this->configure();
            $this->createTable();
            $this->prepareStatements();
        } catch (PDOException $exception) {
            throw new CacheException("Could not initialize the SQLite cache database: {$database}", 0, $exception);
        }
    }


    /**
     * @param string $key
     * @return bool
     */
    public function has(string $key): bool
    {
        try {
            $this->statement['has']->execute([$key]);
        } catch (PDOException) {
            return false;
        }

        $expiresAt = $this->statement['has']->fetchColumn();

        if ($expiresAt === false) {
            return false;
        }

        if ((int) $expiresAt < time()) {
            $this->delete($key);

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
        try {
            $this->statement['get']->execute([$key]);
        } catch (PDOException) {
            return $default;
        }

        $row = $this->statement['get']->fetch(PDO::FETCH_ASSOC);

        if ( ! is_array($row)) {
            return $default;
        }

        /**
         * @var array{value: string, expires_at: string} $row
         */

        if ((int) $row['expires_at'] < time()) {
            $this->delete($key);

            return $default;
        }

        $data = json_decode($row['value'], $this->associative);

        if ($data === null && json_last_error() !== JSON_ERROR_NONE) {
            $this->delete($key);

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

        try {
            return $this->statement['set']->execute([
                $key, $encoded, time() + $ttl,
            ]);
        } catch (PDOException) {
            return false;
        }
    }

    /**
     * @param string $key
     * @return bool
     */
    public function delete(string $key): bool
    {
        try {
            $this->statement['delete']->execute([$key]);
        } catch (PDOException) {
            return false;
        }

        return $this->statement['delete']->rowCount() > 0;
    }

    /**
     * @return bool
     */
    public function clear(): bool
    {
        try {
            return $this->statement['clear']->execute();
        } catch (PDOException) {
            return false;
        }
    }


    /**
     * @return void
     */
    protected function configure(): void
    {
        $this->pdo->exec('PRAGMA journal_mode = WAL');
        $this->pdo->exec('PRAGMA synchronous = OFF');
        $this->pdo->exec('PRAGMA busy_timeout = 5000');
        $this->pdo->exec('PRAGMA cache_size = -2000');
        $this->pdo->exec('PRAGMA temp_store = MEMORY');
        $this->pdo->exec('PRAGMA mmap_size = 268435456');
        $this->pdo->exec('PRAGMA journal_size_limit = 67108864');
    }


    /**
     * @return void
     */
    protected function createTable(): void
    {
        $this->pdo->exec('
            CREATE TABLE IF NOT EXISTS cache (
                key TEXT PRIMARY KEY,
                value BLOB NOT NULL,
                expires_at INTEGER NOT NULL
            )
        ');

        $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_expires ON cache(expires_at)');
    }


    /**
     * @return void
     */
    protected function prepareStatements(): void
    {
        $this->statement = [
            'has' => $this->prepare('SELECT expires_at FROM cache WHERE key = :key'),
            'get' => $this->prepare('SELECT value, expires_at FROM cache WHERE key = :key'),
            'set' => $this->prepare('INSERT OR REPLACE INTO cache (key, value, expires_at) VALUES (:key, :value, :expires_at)'),
            'delete' => $this->prepare('DELETE FROM cache WHERE key = :key'),
            'clear' => $this->prepare('DELETE FROM cache'),
        ];
    }

    /**
     * @param string $sql
     * @return PDOStatement
     */
    protected function prepare(string $sql): PDOStatement
    {
        $statement = $this->doPrepare($sql);

        if ($statement === false) {
            throw new CacheException("Could not prepare the SQLite cache statement: {$sql}");
        }

        return $statement;
    }

    protected function createPdo(string $dsn): PDO
    {
        return new PDO($dsn);
    }

    protected function doPrepare(string $sql): PDOStatement|false
    {
        return $this->pdo->prepare($sql);
    }
}
