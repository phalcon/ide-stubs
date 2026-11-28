<?php

/* This file is part of the Phalcon Framework.
 *
 * (c) Phalcon Team <team@phalcon.io>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace Phalcon\Db\Adapter\Pdo;

use Phalcon\Contracts\Db\DbTypes;
use Phalcon\Db\Adapter\AbstractAdapter;
use Phalcon\Db\Column;
use Phalcon\Db\Exception;
use Phalcon\Db\Exceptions\CannotPrepareStatement;
use Phalcon\Db\Exceptions\InvalidBindParameter;
use Phalcon\Db\Exceptions\MatchedParameterNotFound;
use Phalcon\Db\Exceptions\NoActiveTransaction;
use Phalcon\Db\Reference;
use Phalcon\Db\ReferenceInterface;
use Phalcon\Db\Result\PdoResult;
use Phalcon\Db\ResultInterface;
use Phalcon\Events\ManagerInterface;
use Phalcon\Support\Settings;

/**
 * Phalcon\Db\Adapter\Pdo is the Phalcon\Db that internally uses PDO to connect
 * to a database
 *
 * ```php
 * use Phalcon\Db\Adapter\Pdo\Mysql;
 *
 * $config = [
 *     "host"     => "localhost",
 *     "dbname"   => "blog",
 *     "port"     => 3306,
 *     "username" => "sigma",
 *     "password" => "secret",
 * ];
 *
 * $connection = new Mysql($config);
 * ```
 *
 * @phpstan-import-type db_bind_params from DbTypes
 * @phpstan-import-type db_bind_types from DbTypes
 * @phpstan-import-type db_descriptor from DbTypes
 * @phpstan-import-type db_dsn_defaults from DbTypes
 * @phpstan-import-type db_error_info from DbTypes
 * @phpstan-import-type db_pdo_options from DbTypes
 */
abstract class AbstractPdo extends AbstractAdapter
{
    /**
     * @var string
     */
    const string BIND_PATTERN = '/\\?([0-9]+)|:([a-zA-Z0-9_]+):/';

    /**
     * Last affected rows
     */
    protected int $affectedRows = 0;

    /**
     * Whether to transparently reconnect and retry once when a query fails
     * because the connection was lost. Opt-in; off by default.
     */
    protected bool $autoReconnect = false;

    /**
     * PDO Handler
     *
     * @var \PDO
     */
    protected $pdo;

    /**
     * Constructor for Phalcon\Db\Adapter\Pdo
     *
     * @param array $descriptor = [
     *     'host' => 'localhost',
     *     'port' => '3306',
     *     'dbname' => 'blog',
     *     'username' => 'sigma'
     *     'password' => 'secret'
     *     'dialectClass' => null,
     *     'options' => [],
     *     'dsn' => null,
     *     'charset' => 'utf8mb4'
     * ]
     *
     * @phpstan-param db_descriptor $descriptor
     */
    public function __construct(array $descriptor)
    {
    }

    /**
     * Returns the number of affected rows by the latest INSERT/UPDATE/DELETE
     * executed in the database system
     *
     * ```php
     * $connection->execute(
     *     "DELETE FROM co_invoices"
     * );
     *
     * echo $connection->affectedRows(), " were deleted";
     * ```
     *
     * @return int
     */
    public function affectedRows(): int
    {
    }

    /**
     * Starts a transaction in the connection
     *
     * @param bool $nesting
     * @return bool
     */
    public function begin(bool $nesting = true): bool
    {
    }

    /**
     * Closes the active connection returning success. Phalcon automatically
     * closes and destroys active connections when the request ends
     *
     * @return void
     */
    public function close(): void
    {
    }

    /**
     * Commits the active transaction in the connection
     *
     * @param bool $nesting
     * @return bool
     */
    public function commit(bool $nesting = true): bool
    {
    }

    /**
     * This method is automatically called in \Phalcon\Db\Adapter\Pdo
     * constructor.
     *
     * Call it when you need to restore a database connection.
     *
     * ```php
     * use Phalcon\Db\Adapter\Pdo\Mysql;
     *
     * // Make a connection
     * $connection = new Mysql(
     *     [
     *         "host"     => "localhost",
     *         "username" => "sigma",
     *         "password" => "secret",
     *         "dbname"   => "blog",
     *         "port"     => 3306,
     *     ]
     * );
     *
     * // Reconnect
     * $connection->connect();
     * ```
     *
     * @phpstan-param db_descriptor $descriptor
     * @param array $descriptor
     * @return void
     */
    public function connect(array $descriptor = []): void
    {
    }

    /**
     * Converts bound parameters such as :name: or ?1 into PDO bind params ?
     *
     * ```php
     * print_r(
     *     $connection->convertBoundParams(
     *         "SELECT FROM co_invoices WHERE inv_title = :inv_title:",
     *         [
     *             "Test Invoice",
     *         ]
     *     )
     * );
     * ```
     *
     * @phpstan-param db_bind_params $params
     *
     * @phpstan-return array{sql: string, params: list<mixed>}
     * @param string $sql
     * @param array $params
     * @return array
     */
    public function convertBoundParams(string $sql, array $params = []): array
    {
    }

    /**
     * Ensures the connection is alive, reconnecting in place if it is not.
     *
     * @return void
     */
    public function ensureConnection(): void
    {
    }

    /**
     * Escapes a value to avoid SQL injections according to the active charset
     * in the connection
     *
     * ```php
     * $escapedStr = $connection->escapeString("some dangerous value");
     * ```
     *
     * @param string $str
     * @return string
     */
    public function escapeString(string $str): string
    {
    }

    /**
     * Sends SQL statements to the database server returning the success state.
     * Use this method only when the SQL statement sent to the server does not
     * return any rows
     *
     * ```php
     * // Inserting data
     * $success = $connection->execute(
     *     "INSERT INTO co_invoices VALUES (1, 'Test Invoice')"
     * );
     *
     * $success = $connection->execute(
     *     "INSERT INTO co_invoices VALUES (?, ?)",
     *     [
     *         1,
     *         "Test Invoice",
     *     ]
     * );
     * ```
     *
     * @phpstan-param db_bind_params $bindParams
     * @phpstan-param db_bind_types  $bindTypes
     * @param string $sqlStatement
     * @param array $bindParams
     * @param array $bindTypes
     * @return bool
     */
    public function execute(string $sqlStatement, array $bindParams = [], array $bindTypes = []): bool
    {
    }

    /**
     * Executes a prepared statement binding. This function uses integer indexes
     * starting from zero
     *
     * ```php
     * use Phalcon\Db\Column;
     *
     * $statement = $db->prepare(
     *     "SELECT FROM co_invoices WHERE inv_title = :inv_title"
     * );
     *
     * $result = $connection->executePrepared(
     *     $statement,
     *     [
     *         "inv_title" => "Test Invoice",
     *     ],
     *     [
     *         "inv_title" => Column::BIND_PARAM_STR,
     *     ]
     * );
     * ```
     *
     * @phpstan-param db_bind_params $placeholders
     * @phpstan-param db_bind_types  $dataTypes
     * @param \PDOStatement $statement
     * @param array $placeholders
     * @param array $dataTypes
     * @return \PDOStatement
     */
    public function executePrepared(\PDOStatement $statement, array $placeholders, array $dataTypes = []): \PDOStatement
    {
    }

    /**
     * Returns whether transparent auto-reconnect is enabled.
     *
     * @return bool
     */
    public function getAutoReconnect(): bool
    {
    }

    /**
     * Return the error info, if any
     *
     * @phpstan-return db_error_info
     * @return array
     */
    public function getErrorInfo(): array
    {
    }

    /**
     * Return internal PDO handler
     *
     * @return mixed
     */
    public function getInternalHandler(): mixed
    {
    }

    /**
     * Returns the current transaction nesting level
     *
     * @return int
     */
    public function getTransactionLevel(): int
    {
    }

    /**
     * Checks whether the connection is under a transaction
     *
     * ```php
     * $connection->begin();
     *
     * // true
     * var_dump(
     *     $connection->isUnderTransaction()
     * );
     * ```
     *
     * @return bool
     */
    public function isUnderTransaction(): bool
    {
    }

    /**
     * Returns the insert id for the auto_increment/serial column inserted in
     * the latest executed SQL statement
     *
     * ```php
     * // Inserting a new invoice
     * $success = $connection->insert(
     *     "co_invoices",
     *     [
     *         "Test Invoice",
     *         100,
     *     ],
     *     [
     *         "inv_title",
     *         "inv_total",
     *     ]
     * );
     *
     * // Getting the generated id
     * $id = $connection->lastInsertId();
     * ```
     *
     * @param string|null $name
     * @return string|bool
     */
    public function lastInsertId(?string $name = null): bool|string
    {
    }

    /**
     * Checks whether the underlying connection is still alive by issuing a
     * trivial query. Returns false if there is no handle or the probe fails.
     *
     * @return bool
     */
    public function ping(): bool
    {
    }

    /**
     * Returns a PDO prepared statement to be executed with 'executePrepared'
     *
     * ```php
     * use Phalcon\Db\Column;
     *
     * $statement = $db->prepare(
     *     "SELECT FROM co_invoices WHERE inv_title = :inv_title"
     * );
     *
     * $result = $connection->executePrepared(
     *     $statement,
     *     [
     *         "inv_title" => "Test Invoice",
     *     ],
     *     [
     *         "inv_title" => Column::BIND_PARAM_INT,
     *     ]
     * );
     * ```
     *
     * @param string $sqlStatement
     * @return \PDOStatement
     */
    public function prepare(string $sqlStatement): \PDOStatement
    {
    }

    /**
     * Sends SQL statements to the database server returning the success state.
     * Use this method only when the SQL statement sent to the server is
     * returning rows
     *
     * ```php
     * // Querying data
     * $resultset = $connection->query(
     *     "SELECT FROM co_invoices WHERE inv_status_flag = 1"
     * );
     *
     * $resultset = $connection->query(
     *     "SELECT FROM co_invoices WHERE inv_status_flag = ?",
     *     [
     *         1,
     *     ]
     * );
     * ```
     *
     * @param string $sqlStatement
     * @param array $bindParams
     * @param array $bindTypes
     * @return bool|ResultInterface
     */
    public function query(string $sqlStatement, array $bindParams = [], array $bindTypes = []): ResultInterface|bool
    {
    }

    /**
     * Rollbacks the active transaction in the connection
     *
     * @param bool $nesting
     * @return bool
     */
    public function rollback(bool $nesting = true): bool
    {
    }

    /**
     * Enables or disables transparent auto-reconnect on a lost connection.
     *
     * @param bool $autoReconnect
     * @return static
     */
    public function setAutoReconnect(bool $autoReconnect): static
    {
    }

    /**
     * Builds the Phalcon\Db\Reference objects from the rows of the
     * describeReferences() SQL statement (MySQL and PostgreSQL)
     *
     * @param array<array-key, mixed> $records
     *
     * @return array<array-key, ReferenceInterface>
     */
    protected function buildReferences(array $records): array
    {
    }

    /**
     * Returns PDO adapter DSN defaults as a key-value map.
     *
     * @phpstan-return db_dsn_defaults
     * @return array
     */
    abstract protected function getDsnDefaults(): array;

    /**
     * Recognizes whether an exception represents a lost ("gone away")
     * connection. The base adapter cannot know driver specifics, so it
     * returns false; concrete adapters override this.
     *
     * @param \Throwable $exception
     * @return bool
     */
    protected function isConnectionError(\Throwable $exception): bool
    {
    }

    /**
     * Constructs the SQL statement (with parameters)
     *
     * @see https://stackoverflow.com/a/8403150
     *
     * @phpstan-param db_bind_params $parameters
     * @param string $statement
     * @param array $parameters
     * @return void
     */
    protected function prepareRealSql(string $statement, array $parameters): void
    {
    }

    /**
     * Whether a failed query may be transparently retried after reconnecting.
     * Only when auto-reconnect is on, we are not in a transaction, and the
     * failure is a recognized connection loss.
     *
     * @param \Throwable $exception
     * @return bool
     */
    private function canReconnect(\Throwable $exception): bool
    {
    }

    /**
     * Runs the actual write against PDO and returns the affected-rows count
     * (or the raw exec() return for unprepared statements).
     *
     * @phpstan-param db_bind_params $bindParams
     * @phpstan-param db_bind_types  $bindTypes
     * @param string $sqlStatement
     * @param array $bindParams
     * @param array $bindTypes
     * @return mixed
     */
    private function executeStatement(string $sqlStatement, array $bindParams, array $bindTypes): mixed
    {
    }

    /**
     * Notifies listeners that the connection was lost and re-establishes it.
     *
     * @return void
     */
    private function handleConnectionLost(): void
    {
    }

    /**
     * Prepares and executes a read statement, returning the live PDOStatement.
     *
     * @phpstan-param db_bind_params $params
     * @phpstan-param db_bind_types  $types
     *
     * @throws CannotPrepareStatement
     * @param string $sqlStatement
     * @param array $params
     * @param array $types
     * @return \PDOStatement
     */
    private function queryStatement(string $sqlStatement, array $params, array $types): \PDOStatement
    {
    }

    /**
     * Resets the transaction nesting level when the connection has no active
     * transaction. This occurs after an implicit commit, a reconnect or when
     * the transaction ends outside of the adapter.
     *
     * @return void
     */
    private function resetStaleTransactionLevel(): void
    {
    }
}
