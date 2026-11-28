<?php

/* This file is part of the Phalcon Framework.
 *
 * (c) Phalcon Team <team@phalcon.io>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace Phalcon\Db\Adapter;

use Phalcon\Contracts\Db\DbTypes;
use Phalcon\Db\CheckInterface;
use Phalcon\Db\ColumnInterface;
use Phalcon\Db\DialectInterface;
use Phalcon\Db\Enum;
use Phalcon\Db\Exception;
use Phalcon\Db\Exceptions\CannotInsertWithoutData;
use Phalcon\Db\Exceptions\IncompleteBindTypes;
use Phalcon\Db\Exceptions\InvalidDialectClass;
use Phalcon\Db\Exceptions\InvalidWhereConditions;
use Phalcon\Db\Exceptions\NestedTransactionChangeBlocked;
use Phalcon\Db\Exceptions\SavepointsNotSupported;
use Phalcon\Db\Exceptions\TableMustHaveColumn;
use Phalcon\Db\Exceptions\UpdateFieldCountMismatch;
use Phalcon\Db\Index;
use Phalcon\Db\IndexInterface;
use Phalcon\Db\RawValue;
use Phalcon\Db\Reference;
use Phalcon\Db\ReferenceInterface;
use Phalcon\Events\EventsAwareInterface;
use Phalcon\Events\ManagerInterface;
use Phalcon\Support\Settings;

/**
 * Base class for Phalcon\Db\Adapter adapters.
 *
 * This class and its related classes provide a simple SQL database interface
 * for Phalcon Framework. The Phalcon\Db is the basic class you use to connect
 * your PHP application to an RDBMS. There is a different adapter class for each
 * brand of RDBMS.
 *
 * This component is intended to lower level database operations. If you want to
 * interact with databases using higher level of abstraction use
 * Phalcon\Mvc\Model.
 *
 * Phalcon\Db\AbstractDb is an abstract class. You only can use it with a
 * database adapter like Phalcon\Db\Adapter\Pdo
 *
 * ```php
 * use Phalcon\Db;
 * use Phalcon\Db\Exception;
 * use Phalcon\Db\Adapter\Pdo\Mysql as MysqlConnection;
 *
 * try {
 *     $connection = new MysqlConnection(
 *         [
 *             "host"     => "192.168.0.11",
 *             "username" => "sigma",
 *             "password" => "secret",
 *             "dbname"   => "blog",
 *             "port"     => "3306",
 *         ]
 *     );
 *
 *     $result = $connection->query(
 *         "SELECT FROM co_invoices LIMIT 5"
 *     );
 *
 *     $result->setFetchMode(Enum::FETCH_NUM);
 *
 *     while ($invoice = $result->fetch()) {
 *         print_r($invoice);
 *     }
 * } catch (Exception $e) {
 *     echo $e->getMessage(), PHP_EOL;
 * }
 * ```
 *
 * @phpstan-import-type db_bind_params from DbTypes
 * @phpstan-import-type db_bind_types from DbTypes
 * @phpstan-import-type db_column_names from DbTypes
 * @phpstan-import-type db_descriptor from DbTypes
 * @phpstan-import-type db_identifier from DbTypes
 * @phpstan-import-type db_indexes from DbTypes
 * @phpstan-import-type db_limit_number from DbTypes
 * @phpstan-import-type db_references from DbTypes
 * @phpstan-import-type db_row from DbTypes
 * @phpstan-import-type db_rows from DbTypes
 * @phpstan-import-type db_setup_options from DbTypes
 * @phpstan-import-type db_table_definition from DbTypes
 * @phpstan-import-type db_table_names from DbTypes
 * @phpstan-import-type db_table_options from DbTypes
 * @phpstan-import-type db_value_placeholder from DbTypes
 * @phpstan-import-type db_view_definition from DbTypes
 */
abstract class AbstractAdapter implements \Phalcon\Db\Adapter\AdapterInterface, \Phalcon\Events\EventsAwareInterface
{
    /**
     * Connection ID
     *
     * @var int
     */
    protected static $connectionConsecutive = 0;

    /**
     * Active connection ID
     */
    protected int $connectionId;

    /**
     * Descriptor used to connect to a database
     *
     * @phpstan-var db_descriptor
     */
    protected array $descriptor = [];

    /**
     * Dialect instance
     */
    protected \Phalcon\Db\DialectInterface $dialect;

    /**
     * Name of the dialect used
     */
    protected string $dialectType;

    /**
     * Event Manager
     */
    protected ?\Phalcon\Events\ManagerInterface $eventsManager = null;

    /**
     * The real SQL statement - what was executed
     */
    protected string $realSqlStatement;

    /**
     * Active SQL Bind Types
     *
     * @phpstan-var db_bind_types
     */
    protected array $sqlBindTypes = [];

    /**
     * Active SQL Statement
     */
    protected string $sqlStatement;

    /**
     * Active SQL bound parameter variables
     *
     * @phpstan-var db_bind_params
     */
    protected array $sqlVariables = [];

    /**
     * Current transaction level
     */
    protected int $transactionLevel = 0;

    /**
     * Whether the database supports transactions with save points
     */
    protected bool $transactionsWithSavepoints = false;

    /**
     * Type of database system the adapter is used for
     */
    protected string $type;

    /**
     * Phalcon\Db\Adapter constructor
     *
     * @param array $descriptor = [
     *     'host' => 'localhost',
     *     'port' => '3306',
     *     'dbname' => 'blog',
     *     'username' => 'sigma'
     *     'password' => 'secret',
     *     'dialectClass' => null,
     *     'options' => [],
     *     'dsn' => null,
     *     'charset' => 'utf8mb4'
     * ]
     *
     * Note: the `options` key is forwarded to the static `setup()` method,
     * which writes process-global settings affecting every connection in the
     * process. See `setup()`.
     *
     * @phpstan-param db_descriptor $descriptor
     */
    public function __construct(array $descriptor)
    {
    }

    /**
     * Enables/disables options in the Database component.
     *
     * The flags are stored as process-global `Phalcon\Support\Settings`
     * (`db.escape_identifiers`, `db.force_casting`) and therefore affect every
     * connection in the process at once, last-writer-wins. Call this once at
     * bootstrap; it is not per-connection configuration. Because the
     * constructor calls `setup()` whenever a descriptor carries an `options`
     * key, constructing one adapter with `options` can change the SQL another,
     * already-configured connection generates.
     *
     * @phpstan-param db_setup_options $options
     * @param array $options
     * @return void
     */
    public static function setup(array $options): void
    {
    }

    /**
     * Adds a CHECK constraint to a table. MySQL 8.0.16+ and PostgreSQL
     * issue `ALTER TABLE ... ADD CONSTRAINT ... CHECK (...)`; SQLite throws.
     *
     * @param string $tableName
     * @param string $schemaName
     * @param \Phalcon\Db\CheckInterface $check
     * @return bool
     */
    public function addCheck(string $tableName, string $schemaName, \Phalcon\Db\CheckInterface $check): bool
    {
    }

    /**
     * Adds a column to a table
     *
     * @param string $tableName
     * @param string $schemaName
     * @param \Phalcon\Db\ColumnInterface $column
     * @return bool
     */
    public function addColumn(string $tableName, string $schemaName, \Phalcon\Db\ColumnInterface $column): bool
    {
    }

    /**
     * Adds a foreign key to a table
     *
     * @param string $tableName
     * @param string $schemaName
     * @param \Phalcon\Db\ReferenceInterface $reference
     * @return bool
     */
    public function addForeignKey(string $tableName, string $schemaName, \Phalcon\Db\ReferenceInterface $reference): bool
    {
    }

    /**
     * Adds an index to a table
     *
     * @param string $tableName
     * @param string $schemaName
     * @param \Phalcon\Db\IndexInterface $index
     * @return bool
     */
    public function addIndex(string $tableName, string $schemaName, \Phalcon\Db\IndexInterface $index): bool
    {
    }

    /**
     * Adds a primary key to a table
     *
     * @param string $tableName
     * @param string $schemaName
     * @param \Phalcon\Db\IndexInterface $index
     * @return bool
     */
    public function addPrimaryKey(string $tableName, string $schemaName, \Phalcon\Db\IndexInterface $index): bool
    {
    }

    /**
     * Creates a materialized view (PostgreSQL only - MySQL and SQLite
     * throw via the dialect).
     *
     * @phpstan-param db_view_definition $definition
     * @param string $viewName
     * @param array $definition
     * @param string|null $schemaName
     * @return bool
     */
    public function createMaterializedView(string $viewName, array $definition, ?string $schemaName = null): bool
    {
    }

    /**
     * Creates a new savepoint
     *
     * @throws SavepointsNotSupported
     * @param string $name
     * @return bool
     */
    public function createSavepoint(string $name): bool
    {
    }

    /**
     * Creates a table
     *
     * @phpstan-param db_table_definition $definition
     *
     * @throws TableMustHaveColumn
     * @param string $tableName
     * @param string $schemaName
     * @param array $definition
     * @return bool
     */
    public function createTable(string $tableName, string $schemaName, array $definition): bool
    {
    }

    /**
     * Creates a view
     *
     * @throws TableMustHaveColumn
     * @param string $viewName
     * @param array $definition
     * @param string|null $schemaName
     * @return bool
     */
    public function createView(string $viewName, array $definition, ?string $schemaName = null): bool
    {
    }

    /**
     * Deletes data from a table using custom RBDM SQL syntax
     *
     * ```php
     * // Deleting existing invoice
     * $success = $connection->delete(
     *     "co_invoices",
     *     "inv_id = 101"
     * );
     *
     * // Next SQL sentence is generated
     * DELETE FROM `co_invoices` WHERE `inv_id` = 101
     * ```
     *
     * Warning! If $whereCondition is string it not escaped.
     *
     * @param array|string $table
     * @param string|null $whereCondition
     * @param array $placeholders
     * @param array $dataTypes *
     * @return bool
     */
    public function delete($table, ?string $whereCondition = null, array $placeholders = [], array $dataTypes = []): bool
    {
    }

    /**
     * Lists table indexes
     *
     * ```php
     * print_r(
     *     $connection->describeIndexes("co_orders_x_products")
     * );
     * ```
     *
     * This base implementation consumes the dialect's `describeIndexes()` SQL
     * as `FETCH_NUM` rows by position: column index 2 is the index key name and
     * column index 4 is the indexed column name. A custom dialect's
     * `describeIndexes()` SQL must emit columns in that order, or a custom
     * adapter must override this method. All bundled adapters except PostgreSQL
     * override it.
     *
     * @param string $table
     * @param string|null $schema
     * @return array|\Phalcon\Db\IndexInterface[]
     */
    public function describeIndexes(string $table, ?string $schema = null): array
    {
    }

    /**
     * Lists table references
     *
     * ```php
     * print_r(
     *     $connection->describeReferences("co_orders_x_products")
     * );
     * ```
     *
     * This base implementation consumes the dialect's `describeReferences()`
     * SQL as `FETCH_NUM` rows by position: index 1 is the local column, index 2
     * the constraint name, index 3 the referenced schema, index 4 the
     * referenced table, and index 5 the referenced column. A custom dialect's
     * `describeReferences()` SQL must emit columns in that order, or a custom
     * adapter must override this method. Every bundled adapter (MySQL,
     * PostgreSQL, SQLite) overrides it, so this base implementation has no
     * in-tree caller and effectively assumes the PostgreSQL row shape.
     *
     * @param string $table
     * @param string|null $schema
     * @return array|\Phalcon\Db\ReferenceInterface[]
     */
    public function describeReferences(string $table, ?string $schema = null): array
    {
    }

    /**
     * Drops a CHECK constraint from a table. SQLite throws.
     *
     * @param string $tableName
     * @param string $schemaName
     * @param string $checkName
     * @return bool
     */
    public function dropCheck(string $tableName, string $schemaName, string $checkName): bool
    {
    }

    /**
     * Drops a column from a table
     *
     * @param string $tableName
     * @param string $schemaName
     * @param string $columnName
     * @return bool
     */
    public function dropColumn(string $tableName, string $schemaName, string $columnName): bool
    {
    }

    /**
     * Drops a foreign key from a table
     *
     * @param string $tableName
     * @param string $schemaName
     * @param string $referenceName
     * @return bool
     */
    public function dropForeignKey(string $tableName, string $schemaName, string $referenceName): bool
    {
    }

    /**
     * Drop an index from a table
     *
     * @param string $tableName
     * @param string $schemaName
     * @param mixed $indexName
     * @return bool
     */
    public function dropIndex(string $tableName, string $schemaName, $indexName): bool
    {
    }

    /**
     * Drops a materialized view (PostgreSQL only).
     *
     * @param string $viewName
     * @param string|null $schemaName
     * @param bool $ifExists
     * @return bool
     */
    public function dropMaterializedView(string $viewName, ?string $schemaName = null, bool $ifExists = true): bool
    {
    }

    /**
     * Drops a table's primary key
     *
     * @param string $tableName
     * @param string $schemaName
     * @return bool
     */
    public function dropPrimaryKey(string $tableName, string $schemaName): bool
    {
    }

    /**
     * Drops a table from a schema/database
     *
     * @param string $tableName
     * @param string|null $schemaName
     * @param bool $ifExists
     * @return bool
     */
    public function dropTable(string $tableName, ?string $schemaName = null, bool $ifExists = true): bool
    {
    }

    /**
     * Drops a view
     *
     * @param string $viewName
     * @param string|null $schemaName
     * @param bool $ifExists
     * @return bool
     */
    public function dropView(string $viewName, ?string $schemaName = null, bool $ifExists = true): bool
    {
    }

    /**
     * Escapes a column/table/schema name
     *
     * ```php
     * $escapedTable = $connection->escapeIdentifier(
     *     "co_invoices"
     * );
     *
     * $escapedTable = $connection->escapeIdentifier(
     *     [
     *         "store",
     *         "co_invoices",
     *     ]
     * );
     * ```
     *
     * @phpstan-param db_identifier $identifier
     * @param mixed $identifier
     * @return string
     */
    public function escapeIdentifier($identifier): string
    {
    }

    /**
     * Dumps the complete result of a query into an array
     *
     * ```php
     * // Getting all invoices with associative indexes only
     * $invoices = $connection->fetchAll(
     *     "SELECT FROM co_invoices",
     *     \Phalcon\Db\Enum::FETCH_ASSOC
     * );
     *
     * foreach ($invoices as $invoice) {
     *     print_r($invoice);
     * }
     *
     *  // Getting all invoices whose title contains the word "Test"
     * $invoices = $connection->fetchAll(
     *     "SELECT FROM co_invoices WHERE inv_title LIKE :inv_title",
     *     \Phalcon\Db\Enum::FETCH_ASSOC,
     *     [
     *         "inv_title" => "%Test%",
     *     ]
     * );
     * foreach($invoices as $invoice) {
     *     print_r($invoice);
     * }
     * ```
     *
     * @phpstan-param db_bind_params $bindParams
     * @phpstan-param db_bind_types  $bindTypes
     *
     * @phpstan-return db_rows
     * @param string $sqlQuery
     * @param int $fetchMode
     * @param array $bindParams
     * @param array $bindTypes
     * @return array
     */
    public function fetchAll(string $sqlQuery, int $fetchMode = Enum::FETCH_ASSOC, array $bindParams = [], array $bindTypes = []): array
    {
    }

    /**
     * Returns the n'th field of first row in a SQL query result
     *
     * Returns false if the query returns no rows. The type of the value
     * comes from the database driver.
     *
     * ```php
     * // Getting count of invoices
     * $invoicesCount = $connection->fetchColumn("SELECT count() FROM co_invoices");
     * print_r($invoicesCount);
     *
     * // Getting the title of the last created invoice
     * $invoice = $connection->fetchColumn(
     *     "SELECT inv_id, inv_title FROM co_invoices ORDER BY inv_created_at DESC",
     *     1
     * );
     * print_r($invoice);
     * ```
     *
     * @phpstan-param int|string $column
     * @param string $sqlQuery
     * @param array $placeholders
     * @param mixed $column
     * @return mixed
     */
    public function fetchColumn(string $sqlQuery, array $placeholders = [], $column = 0): mixed
    {
    }

    /**
     * Returns the first row in a SQL query result
     *
     * ```php
     * // Getting first invoice
     * $invoice = $connection->fetchOne("SELECT FROM co_invoices");
     * print_r($invoice);
     *
     * // Getting first invoice with associative indexes only
     * $invoice = $connection->fetchOne(
     *     "SELECT FROM co_invoices",
     *     \Phalcon\Db\Enum::FETCH_ASSOC
     * );
     * print_r($invoice);
     * ```
     *
     * @todo v7 check the return type, it should be also bool
     * @param string $sqlQuery
     * @param mixed $fetchMode
     * @param array $bindParams
     * @param array $bindTypes
     * @return array
     */
    public function fetchOne(string $sqlQuery, $fetchMode = Enum::FETCH_ASSOC, array $bindParams = [], array $bindTypes = []): array
    {
    }

    /**
     * Returns a SQL modified with a FOR UPDATE clause. The optional
     * `modifier` is passed straight to the dialect (use `Dialect::LOCK_NOWAIT`
     * / `Dialect::LOCK_SKIP_LOCKED` / `Dialect::LOCK_NONE`).
     *
     * @param string $sqlQuery
     * @param string $modifier
     * @return string
     */
    public function forUpdate(string $sqlQuery, string $modifier = ''): string
    {
    }

    /**
     * Returns the SQL column definition from a column
     *
     * @param \Phalcon\Db\ColumnInterface $column
     * @return string
     */
    public function getColumnDefinition(\Phalcon\Db\ColumnInterface $column): string
    {
    }

    /**
     * Gets a list of columns
     *
     * @param mixed $columnList
     * @return string
     */
    public function getColumnList($columnList): string
    {
    }

    /**
     * Gets the active connection unique identifier
     *
     * @return int
     */
    public function getConnectionId(): int
    {
    }

    /**
     * Returns the default identity value to be inserted in an identity column
     *
     * ```php
     * // Inserting a new invoice with a valid default value for the column 'inv_id'
     * $success = $connection->insert(
     *     "co_invoices",
     *     [
     *         $connection->getDefaultIdValue(),
     *         "Test Invoice",
     *         100,
     *     ],
     *     [
     *         "inv_id",
     *         "inv_title",
     *         "inv_total",
     *     ]
     * );
     * ```
     *
     * @return RawValue
     */
    public function getDefaultIdValue(): RawValue
    {
    }

    /**
     * Returns the default value to make the RBDM use the default value declared
     * in the table definition
     *
     * ```php
     * // Inserting a new invoice with a valid default value for the column 'inv_total'
     * $success = $connection->insert(
     *     "co_invoices",
     *     [
     *         "Test Invoice",
     *         $connection->getDefaultValue()
     *     ],
     *     [
     *         "inv_title",
     *         "inv_total",
     *     ]
     * );
     * ```
     *
     * @todo Return NULL if this is not supported by the adapter
     * @return RawValue
     */
    public function getDefaultValue(): RawValue
    {
    }

    /**
     * Return descriptor used to connect to the active database
     *
     * @phpstan-return db_descriptor
     * @return array
     */
    public function getDescriptor(): array
    {
    }

    /**
     * Returns internal dialect instance
     *
     * @return DialectInterface
     */
    public function getDialect(): DialectInterface
    {
    }

    /**
     * Name of the dialect used
     *
     * @return string
     */
    public function getDialectType(): string
    {
    }

    /**
     * Returns the internal event manager
     *
     * @return ManagerInterface|null
     */
    public function getEventsManager(): ManagerInterface|null
    {
    }

    /**
     * Returns the savepoint name to use for nested transactions
     *
     * @return string
     */
    public function getNestedTransactionSavepointName(): string
    {
    }

    /**
     * Active SQL statement in the object without replace bound parameters
     *
     * @return string
     */
    public function getRealSQLStatement(): string
    {
    }

    /**
     * Active SQL statement in the object
     *
     * @phpstan-return db_bind_types
     * @return array
     */
    public function getSQLBindTypes(): array
    {
    }

    /**
     * Active SQL statement in the object
     *
     * @return string
     */
    public function getSQLStatement(): string
    {
    }

    /**
     * Active SQL variables in the object
     *
     * @return array
     */
    public function getSQLVariables(): array
    {
    }

    /**
     * Type of database system the adapter is used for
     *
     * @return string
     */
    public function getType(): string
    {
    }

    /**
     * Inserts data into a table using custom RDBMS SQL syntax
     *
     * ```php
     * // Inserting a new invoice
     * $success = $connection->insert(
     *     "co_invoices",
     *     ["Test Invoice", 100],
     *     ["inv_title", "inv_total"]
     * );
     *
     * // Next SQL sentence is sent to the database system
     * INSERT INTO `co_invoices` (`inv_title`, `inv_total`) VALUES ("Test Invoice", 100);
     * ```
     *
     * @phpstan-param db_bind_params      $values
     * @phpstan-param db_column_names|null $fields
     * @phpstan-param db_bind_types       $dataTypes
     * @param string $table
     * @param array $values
     * @param mixed $fields
     * @param mixed $dataTypes
     * @return bool
     */
    public function insert(string $table, array $values, $fields = null, $dataTypes = null): bool
    {
    }

    /**
     * Inserts data into a table using custom RBDM SQL syntax
     *
     * ```php
     * // Inserting a new invoice
     * $success = $connection->insertAsDict(
     *     "co_invoices",
     *     [
     *         "inv_title" => "Test Invoice",
     *         "inv_total" => 100,
     *     ]
     * );
     *
     * // Next SQL sentence is sent to the database system
     * INSERT INTO `co_invoices` (`inv_title`, `inv_total`) VALUES ("Test Invoice", 100);
     * ```
     *
     * @param string $table
     * @param mixed $data
     * @param mixed $dataTypes
     * @return bool
     */
    public function insertAsDict(string $table, $data, $dataTypes = null): bool
    {
    }

    /**
     * Returns if nested transactions should use savepoints
     *
     * @return bool
     */
    public function isNestedTransactionsWithSavepoints(): bool
    {
    }

    /**
     * Appends a LIMIT clause to $sqlQuery argument
     *
     * ```php
     * echo $connection->limit("SELECT FROM co_invoices", 5);
     * ```
     *
     * @phpstan-param db_limit_number $number
     * @param string $sqlQuery
     * @param mixed $number
     * @return string
     */
    public function limit(string $sqlQuery, $number): string
    {
    }

    /**
     * List all tables on a database
     *
     * ```php
     * print_r(
     *     $connection->listTables("blog")
     * );
     * ```
     *
     * @phpstan-return db_table_names
     *
     * @todo optimize this
     * @param string|null $schemaName
     * @return array
     */
    public function listTables(?string $schemaName = null): array
    {
    }

    /**
     * List all views on a database
     *
     * ```php
     * print_r(
     *     $connection->listViews("blog")
     * );
     * ```
     *
     * @phpstan-return db_table_names
     * @param string|null $schemaName
     * @return array
     */
    public function listViews(?string $schemaName = null): array
    {
    }

    /**
     * Modifies a table column based on a definition
     *
     * @param string $tableName
     * @param string $schemaName
     * @param \Phalcon\Db\ColumnInterface $column
     * @param \Phalcon\Db\ColumnInterface|null $currentColumn
     * @return bool
     */
    public function modifyColumn(string $tableName, string $schemaName, \Phalcon\Db\ColumnInterface $column, ?\Phalcon\Db\ColumnInterface $currentColumn = null): bool
    {
    }

    /**
     * Appends an `ON CONFLICT (...) DO UPDATE SET col = excluded.col`
     * upsert clause to the supplied INSERT statement. Supported by
     * PostgreSQL and SQLite 3.24+; MySQL throws.
     *
     * @phpstan-param db_column_names $conflictColumns
     * @phpstan-param db_column_names $updateColumns
     * @param string $sqlQuery
     * @param array $conflictColumns
     * @param array $updateColumns
     * @return string
     */
    public function onConflictUpdate(string $sqlQuery, array $conflictColumns, array $updateColumns): string
    {
    }

    /**
     * Refreshes a materialized view (PostgreSQL only). Pass
     * `concurrent = true` for non-blocking refresh.
     *
     * @param string $viewName
     * @param string|null $schemaName
     * @param bool $concurrent
     * @return bool
     */
    public function refreshMaterializedView(string $viewName, ?string $schemaName = null, bool $concurrent = false): bool
    {
    }

    /**
     * Releases given savepoint
     *
     * @param string $name
     * @return bool
     */
    public function releaseSavepoint(string $name): bool
    {
    }

    /**
     * Appends a RETURNING clause to an INSERT/UPDATE/DELETE SQL statement
     * and returns the modified SQL. Supported by PostgreSQL and SQLite 3.35+;
     * MySQL throws (no RETURNING construct). Pass `[""]` for `RETURNING`.
     *
     * @phpstan-param db_column_names $columns
     * @param string $sqlQuery
     * @param array $columns
     * @return string
     */
    public function returning(string $sqlQuery, array $columns): string
    {
    }

    /**
     * Rollbacks given savepoint
     *
     * @param string $name
     * @return bool
     */
    public function rollbackSavepoint(string $name): bool
    {
    }

    /**
     * Sets the event manager
     *
     * @param \Phalcon\Events\ManagerInterface $eventsManager
     * @return void
     */
    public function setEventsManager(\Phalcon\Events\ManagerInterface $eventsManager): void
    {
    }

    /**
     * Sets the dialect used to produce the SQL
     *
     * @param \Phalcon\Db\DialectInterface $dialect
     */
    public function setDialect(\Phalcon\Db\DialectInterface $dialect)
    {
    }

    /**
     * Set if nested transactions should use savepoints
     *
     * @param bool $nestedTransactionsWithSavepoints
     * @return AdapterInterface
     */
    public function setNestedTransactionsWithSavepoints(bool $nestedTransactionsWithSavepoints): AdapterInterface
    {
    }

    /**
     * Returns a SQL modified with a shared-lock clause. The optional
     * `modifier` is passed straight to the dialect (use
     * `Dialect::LOCK_NOWAIT` / `Dialect::LOCK_SKIP_LOCKED` for PostgreSQL).
     *
     * @param string $sqlQuery
     * @param string $modifier
     * @return string
     */
    public function sharedLock(string $sqlQuery, string $modifier = ''): string
    {
    }

    /**
     * Check whether the database system support the DEFAULT
     * keyword (SQLite does not support it)
     *
     * @deprecated Will be removed in a future major release.
     * @return bool
     */
    public function supportsDefaultValue(): bool
    {
    }

    /**
     * Check whether the database system requires a sequence to produce
     * auto-numeric values
     *
     * @return bool
     */
    public function supportSequences(): bool
    {
    }

    /**
     * Generates SQL checking for the existence of a schema.table
     *
     * ```php
     * var_dump(
     *     $connection->tableExists("blog", "posts")
     * );
     * ```
     *
     * @param string $tableName
     * @param string|null $schemaName
     * @return bool
     */
    public function tableExists(string $tableName, ?string $schemaName = null): bool
    {
    }

    /**
     * Gets creation options from a table
     *
     * ```php
     * print_r(
     *     $connection->tableOptions("co_invoices")
     * );
     * ```
     *
     * @phpstan-return db_table_options
     * @param string $tableName
     * @param string|null $schemaName
     * @return array
     */
    public function tableOptions(string $tableName, ?string $schemaName = null): array
    {
    }

    /**
     * Updates data on a table using custom RBDM SQL syntax
     *
     * ```php
     * // Updating existing invoice
     * $success = $connection->update(
     *     "co_invoices",
     *     ["inv_title"],
     *     ["New Test Invoice"],
     *     "inv_id = 101"
     * );
     *
     * // Next SQL sentence is sent to the database system
     * UPDATE `co_invoices` SET `inv_title` = "New Test Invoice" WHERE inv_id = 101
     *
     * // Updating existing invoice with array condition and $dataTypes
     * $success = $connection->update(
     *     "co_invoices",
     *     ["inv_title"],
     *     ["New Test Invoice"],
     *     [
     *         "conditions" => "inv_id = ?",
     *         "bind"       => [$some_unsafe_id],
     *         "bindTypes"  => [PDO::PARAM_INT], // use only if you use $dataTypes param
     *     ],
     *     [
     *         PDO::PARAM_STR
     *     ]
     * );
     *
     * ```
     *
     * Warning! If $whereCondition is string, it is not escaped.
     *
     * @throws Exception
     * @param string $table
     * @param mixed $fields
     * @param mixed $values
     * @param mixed $whereCondition
     * @param mixed $dataTypes
     * @return bool
     */
    public function update(string $table, $fields, $values, $whereCondition = null, $dataTypes = null): bool
    {
    }

    /**
     * Updates data on a table using custom RBDM SQL syntax
     * Another, more convenient syntax
     *
     * ```php
     * // Updating existing invoice
     * $success = $connection->updateAsDict(
     *     "co_invoices",
     *     [
     *         "inv_title" => "New Test Invoice",
     *     ],
     *     "inv_id = 101"
     * );
     *
     * // Next SQL sentence is sent to the database system
     * UPDATE `co_invoices` SET `inv_title` = "New Test Invoice" WHERE inv_id = 101
     * ```
     *
     * @param string $table
     * @param mixed $data
     * @param mixed $whereCondition
     * @param mixed $dataTypes
     * @return bool
     */
    public function updateAsDict(string $table, $data, $whereCondition = null, $dataTypes = null): bool
    {
    }

    /**
     * Check whether the database system requires an explicit value for identity
     * columns
     *
     * @return bool
     */
    public function useExplicitIdValue(): bool
    {
    }

    /**
     * Generates SQL checking for the existence of a schema.view
     *
     * ```php
     * var_dump(
     *     $connection->viewExists("active_users", "posts")
     * );
     * ```
     *
     * @param string $viewName
     * @param string|null $schemaName
     * @return bool
     */
    public function viewExists(string $viewName, ?string $schemaName = null): bool
    {
    }

    /**
     * Check if savepoints are supported
     *
     * @throws Exception
     * @return void
     */
    protected function checkSavepoints(): void
    {
    }

    /**
     * Builds the SQL value fragment for a single INSERT/UPDATE value, shared by
     * insert() and update(). RawValue instances are inlined as raw SQL, objects
     * are cast via __toString, null becomes the literal "null", and every other
     * value becomes a "?" placeholder.
     *
     * Zephir cannot mutate caller arrays by reference, so the bound value and
     * bind type are returned for the caller to collect. The returned array has:
     *
     *  - "placeholder": string  - the SQL fragment ("null", "?", or raw SQL)
     *  - "bind":        bool    - whether "value" must be bound
     *  - "value":       mixed   - the value to bind (when "bind" is true)
     *  - "hasBindType": bool    - whether "bindType" must be collected
     *  - "bindType":    mixed   - the bind type to collect (when applicable)
     *
     * @param mixed $value
     * @param mixed $position
     * @param mixed $dataTypes
     *
     * @return array
     *
     * @phpstan-param int|string         $position
     * @phpstan-param db_bind_types|null $dataTypes
     *
     * @phpstan-return db_value_placeholder
     */
    private function buildValuePlaceholder($value, $position, $dataTypes): array
    {
    }
}
