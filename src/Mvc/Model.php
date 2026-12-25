<?php

/* This file is part of the Phalcon Framework.
 *
 * (c) Phalcon Team <team@phalcon.io>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace Phalcon\Mvc;

use JsonSerializable;
use Phalcon\Contracts\Mvc\MvcTypes;
use Phalcon\Db\Adapter\AdapterInterface;
use Phalcon\Db\Column;
use Phalcon\Db\DialectInterface;
use Phalcon\Db\Enum;
use Phalcon\Db\Exceptions\InvalidWkb;
use Phalcon\Db\Geometry\WkbParser;
use Phalcon\Db\RawValue;
use Phalcon\Di\AbstractInjectionAware;
use Phalcon\Di\Di;
use Phalcon\Di\DiInterface;
use Phalcon\Events\ManagerInterface as EventsManagerInterface;
use Phalcon\Filter\Validation\ValidationInterface;
use Phalcon\Messages\Message;
use Phalcon\Messages\MessageInterface;
use Phalcon\Mvc\Model\BehaviorInterface;
use Phalcon\Mvc\Model\Criteria;
use Phalcon\Mvc\Model\CriteriaInterface;
use Phalcon\Mvc\Model\Eager\Loader;
use Phalcon\Mvc\Model\Eager\PathTree;
use Phalcon\Mvc\Model\Exception;
use Phalcon\Mvc\Model\Exceptions\BelongsToRequiresObject;
use Phalcon\Mvc\Model\Exceptions\BindTypeNotDefined;
use Phalcon\Mvc\Model\Exceptions\CannotResolveAttribute;
use Phalcon\Mvc\Model\Exceptions\ColumnNotInMap;
use Phalcon\Mvc\Model\Exceptions\ColumnNotInTableColumns;
use Phalcon\Mvc\Model\Exceptions\ColumnNotInTableMap;
use Phalcon\Mvc\Model\Exceptions\DataTypeNotDefined;
use Phalcon\Mvc\Model\Exceptions\IdentityNotInColumnMap;
use Phalcon\Mvc\Model\Exceptions\IdentityNotInTableColumns;
use Phalcon\Mvc\Model\Exceptions\InvalidEagerParameter;
use Phalcon\Mvc\Model\Exceptions\InvalidFindParameters;
use Phalcon\Mvc\Model\Exceptions\InvalidModelsManagerService;
use Phalcon\Mvc\Model\Exceptions\InvalidModelsMetadataService;
use Phalcon\Mvc\Model\Exceptions\MethodNotFound;
use Phalcon\Mvc\Model\Exceptions\ModelOrmServicesUnavailable;
use Phalcon\Mvc\Model\Exceptions\PrimaryKeyAttributeNotSet;
use Phalcon\Mvc\Model\Exceptions\PrimaryKeyRequired;
use Phalcon\Mvc\Model\Exceptions\PropertyNotAccessible;
use Phalcon\Mvc\Model\Exceptions\RecordCannotRefresh;
use Phalcon\Mvc\Model\Exceptions\RecordNotPersisted;
use Phalcon\Mvc\Model\Exceptions\RelationNotDefined;
use Phalcon\Mvc\Model\Exceptions\RelationRequiresObjectOrArray;
use Phalcon\Mvc\Model\Exceptions\SnapshotsDisabled;
use Phalcon\Mvc\Model\Exceptions\StaticMethodRequiresOneArgument;
use Phalcon\Mvc\Model\Exceptions\UnsupportedEagerHydration;
use Phalcon\Mvc\Model\Exceptions\UnsupportedEagerResultset;
use Phalcon\Mvc\Model\Exceptions\UpdateSnapshotDisabled;
use Phalcon\Mvc\Model\Hydration\CaseInsensitiveColumnMap;
use Phalcon\Mvc\Model\Hydration\CloneResult;
use Phalcon\Mvc\Model\Hydration\CloneResultMapHydrate;
use Phalcon\Mvc\Model\Hydration\GetPrivateProperties;
use Phalcon\Mvc\Model\ManagerInterface;
use Phalcon\Mvc\Model\MetaDataInterface;
use Phalcon\Mvc\Model\Query;
use Phalcon\Mvc\Model\Query\Builder;
use Phalcon\Mvc\Model\Query\BuilderInterface;
use Phalcon\Mvc\Model\QueryInterface;
use Phalcon\Mvc\Model\Relation;
use Phalcon\Mvc\Model\RelationInterface;
use Phalcon\Mvc\Model\ResultInterface;
use Phalcon\Mvc\Model\Resultset;
use Phalcon\Mvc\Model\ResultsetInterface;
use Phalcon\Mvc\Model\Resultset\Simple;
use Phalcon\Mvc\Model\Row;
use Phalcon\Mvc\Model\TransactionInterface;
use Phalcon\Mvc\Model\ValidationFailed;
use Phalcon\Mvc\ModelInterface;
use Phalcon\Support\Collection;
use Phalcon\Support\Collection\CollectionInterface;
use Phalcon\Support\Settings;

/**
 * Phalcon\Mvc\Model connects business objects and database tables to create a
 * persistable domain model where logic and data are presented in one wrapping.
 * It‘s an implementation of the object-relational mapping (ORM).
 *
 * A model represents the information (data) of the application and the rules to
 * manipulate that data. Models are primarily used for managing the rules of
 * interaction with a corresponding database table. In most cases, each table in
 * your database will correspond to one model in your application. The bulk of
 * your application's business logic will be concentrated in the models.
 *
 * Phalcon\Mvc\Model is the first ORM written in Zephir/C languages for PHP,
 * giving to developers high performance when interacting with databases while
 * is also easy to use.
 *
 * ```php
 * $invoice = new Invoices();
 *
 * $invoice->inv_status_flag = "mechanical";
 * $invoice->inv_title = "Test Invoice";
 * $invoice->inv_total = 1952;
 *
 * if ($invoice->save() === false) {
 *     echo "Umh, We can store invoices: ";
 *
 *     $messages = $invoice->getMessages();
 *
 *     foreach ($messages as $message) {
 *         echo $message;
 *     }
 * } else {
 *     echo "Great, a new invoice was saved successfully!";
 * }
 * ```
 *
 * Magic property and method resolution:
 *
 * `__get($property)` resolves in order: a relation alias (returning unsaved
 * `dirtyRelated` records first, then a non-reusable single related model held
 * in the `related` cache - resultsets and reusable relations are never served
 * from that cache - otherwise the freshly fetched related records); then a
 * `get<Property>()` getter when one exists; otherwise it raises an
 * "undefined property" notice and returns null.
 *
 * `__call()` / `__callStatic($method, $arguments)` resolve the `findBy<Field>`,
 * `findFirstBy<Field>`, and `countBy<Field>` magic finders through
 * `invokeFinder()`. The instance `__call()` additionally tries relation getters
 * and a behavior/listener `missingMethod()` hook. An unresolved method throws
 * `Phalcon\Mvc\Model\Exceptions\MethodNotFound`.
 *
 * @template T of static
 *
 * @phpstan-import-type mvc_model_attributes from MvcTypes
 * @phpstan-import-type mvc_model_bind_params from MvcTypes
 * @phpstan-import-type mvc_model_bind_types from MvcTypes
 * @phpstan-import-type mvc_model_cache_options from MvcTypes
 * @phpstan-import-type mvc_model_data from MvcTypes
 * @phpstan-import-type mvc_model_foreign_key from MvcTypes
 * @phpstan-import-type mvc_model_messages from MvcTypes
 * @phpstan-import-type mvc_model_parameters from MvcTypes
 * @phpstan-import-type mvc_model_related from MvcTypes
 * @phpstan-import-type mvc_model_serialized from MvcTypes
 * @phpstan-import-type mvc_model_snapshot from MvcTypes
 * @phpstan-import-type mvc_model_sync_related from MvcTypes
 * @phpstan-import-type mvc_metadata_column_map from MvcTypes
 * @phpstan-import-type mvc_hydration_column_map from MvcTypes
 * @phpstan-import-type mvc_relation_fields from MvcTypes
 * @phpstan-import-type mvc_relation_options from MvcTypes
 */
abstract class Model extends AbstractInjectionAware implements \Phalcon\Mvc\EntityInterface, \Phalcon\Mvc\ModelInterface, \Phalcon\Mvc\Model\ResultInterface, \JsonSerializable
{
    /**
     * @var int
     */
    const int DIRTY_STATE_DETACHED = 2;

    /**
     * @var int
     */
    const int DIRTY_STATE_PERSISTENT = 0;

    /**
     * @var int
     */
    const int DIRTY_STATE_TRANSIENT = 1;

    /**
     * @var int
     */
    const int OP_CREATE = 1;

    /**
     * @var int
     */
    const int OP_DELETE = 3;

    /**
     * @var int
     */
    const int OP_NONE = 0;

    /**
     * @var int
     */
    const int OP_UPDATE = 2;

    /**
     * @var string
     */
    const string TRANSACTION_INDEX = 'transaction';

    /**
     * @phpstan-var mvc_model_related
     */
    protected array $dirtyRelated = [];

    protected int $dirtyState = 1;

    /**
     * @phpstan-var mvc_model_messages
     */
    protected array $errorMessages = [];

    protected ?\Phalcon\Mvc\Model\ManagerInterface $modelsManager = null;

    protected ?\Phalcon\Mvc\Model\MetaDataInterface $modelsMetaData = null;

    /**
     * @phpstan-var mvc_model_snapshot
     */
    protected array $oldSnapshot = [];

    protected int $operationMade = 0;

    /**
     * @phpstan-var array<string, mixed>
     */
    protected array $rawValues = [];

    /**
     * @phpstan-var mvc_model_related
     */
    protected array $related = [];

    protected bool $skipped = false;

    /**
     * @phpstan-var mvc_model_snapshot
     */
    protected array $snapshot = [];

    /**
     * Per-save many-to-many sync overrides, keyed by lowercased relation
     * alias (or "" wildcard) => bool. Cleared after each save().
     *
     * @phpstan-var mvc_model_sync_related
     */
    protected array $syncRelated = [];

    /**
     * @var TransactionInterface|null
     */
    protected $transaction = null;

    /**
     * @var string|null
     */
    protected $uniqueKey = null;

    /**
     * @var array
     *
     * @phpstan-var mvc_model_bind_params
     */
    protected $uniqueParams = [];

    /**
     * @phpstan-var mvc_model_bind_types
     */
    protected array $uniqueTypes = [];

    /**
     * Phalcon\Mvc\Model constructor
     *
     * @param mixed $data
     * @param \Phalcon\Di\DiInterface|null $container
     * @param \Phalcon\Mvc\Model\ManagerInterface|null $modelsManager
     */
    final public function __construct($data = null, ?\Phalcon\Di\DiInterface $container = null, ?\Phalcon\Mvc\Model\ManagerInterface $modelsManager = null)
    {
    }

    /**
     * Handles method calls when a method is not implemented
     *
     * @return mixed
     * @throws \Phalcon\Mvc\Model\Exception If the method does not exist
     *
     * @phpstan-param list<mixed> $arguments
     * @param string $method
     * @param array $arguments
     */
    public function __call(string $method, array $arguments)
    {
    }

    /**
     * Handles method calls when a static method is not implemented
     *
     * @return mixed
     * @throws \Phalcon\Mvc\Model\Exception If the method does not exist
     *
     * @phpstan-param list<mixed> $arguments
     * @phpstan-return int|ResultsetInterface|Row|static|null
     * @param string $method
     * @param array $arguments
     */
    public static function __callStatic(string $method, array $arguments)
    {
    }

    /**
     * Magic method to get related records using the relation alias as a
     * property
     *
     * @return mixed
     * @param string $property
     */
    public function __get(string $property)
    {
    }

    /**
     * Magic method to check if a property is a valid relation
     *
     * @param string $property
     * @return bool
     */
    public function __isset(string $property): bool
    {
    }

    /**
     * Serializes a model
     *
     * @phpstan-return mvc_model_serialized
     * @return array
     */
    public function __serialize(): array
    {
    }

    /**
     * Magic method to assign values to the the model
     *
     * @param mixed $value
     * @param string $property
     */
    public function __set(string $property, $value)
    {
    }

    /**
     * Unserializes an array to the model
     *
     * @phpstan-param array<string, mixed> $data
     * @param array $data
     * @return void
     */
    public function __unserialize(array $data): void
    {
    }

    /**
     * Enables/disables options in the ORM.
     *
     * The options are written to process-global `Phalcon\Support\Settings`
     * (`orm.` flags) and therefore affect every model in the process at once.
     * Call this once during bootstrap; it is not per-model or per-container
     * configuration, and one application's `setup()` reconfigures the ORM for
     * every other user in the same process.
     *
     * @phpstan-param array<string, mixed> $options
     * @param array $options
     * @return void
     */
    public static function setup(array $options): void
    {
    }

    /**
     * Returns the average value on a column for a result-set of rows matching
     * the specified conditions.
     *
     * Returned value will be a float for simple queries or a ResultsetInterface
     * instance for when the GROUP condition is used. The results will
     * contain the average of each group.
     *
     * ```php
     * // What's the average price of invoices?
     * $average = Invoices::average(
     *     [
     *         "column" => "inv_total",
     *     ]
     * );
     *
     * echo "The average price is ", $average, "\n";
     *
     * // What's the average price of paid invoices?
     * $average = Invoices::average(
     *     [
     *         "inv_status_flag = 1",
     *         "column" => "inv_total",
     *     ]
     * );
     *
     * echo "The average price of paid invoices is ", $average, "\n";
     * ```
     *
     * @phpstan-param mvc_model_parameters $parameters
     * @param array $parameters
     * @return double|ResultsetInterface
     */
    public static function average(array $parameters = []): ResultsetInterface|float
    {
    }

    /**
     * Assigns values to a model from an array returning a new model
     *
     * ```php
     * $invoice = Phalcon\Mvc\Model::cloneResult(
     *     new Invoices(),
     *     [
     *         "type" => "mechanical",
     *         "name" => "Test Invoice",
     *         "year" => 1952,
     *     ]
     * );
     * ```
     *
     * @phpstan-param mvc_model_data $data
     * @param \Phalcon\Mvc\ModelInterface $base
     * @param array $data
     * @param int $dirtyState
     * @return ModelInterface
     */
    public static function cloneResult(\Phalcon\Mvc\ModelInterface $base, array $data, int $dirtyState = 0): ModelInterface
    {
    }

    /**
     * Assigns values to a model from an array, returning a new model.
     *
     * ```php
     * $invoice = \Phalcon\Mvc\Model::cloneResultMap(
     *     new Invoices(),
     *     [
     *         "type" => "mechanical",
     *         "name" => "Test Invoice",
     *         "year" => 1952,
     *     ]
     * );
     * ```
     *
     * @param ModelInterface|\Phalcon\Mvc\Model\Row $base
     * @param mixed $columnMap
     * @param int $dirtyState
     * @param bool $keepSnapshots *
     * @return ModelInterface
     *
     * @phpstan-param mvc_model_data $data
     * @param array $data
     */
    public static function cloneResultMap($base, array $data, $columnMap, int $dirtyState = 0, ?bool $keepSnapshots = null): ModelInterface
    {
    }

    /**
     * Returns an hydrated result based on the data and the column map
     *
     * @param array $data
     * @param mixed $columnMap
     * @param int $hydrationMode *
     * @return mixed
     *
     * @phpstan-param mvc_model_data $data
     */
    public static function cloneResultMapHydrate(array $data, $columnMap, int $hydrationMode)
    {
    }

    /**
     * Counts how many records match the specified conditions.
     *
     * Returns an integer for simple queries or a ResultsetInterface
     * instance for when the GROUP condition is used. The results will
     * contain the count of each group.
     *
     * ```php
     * // How many invoices are there?
     * $number = Invoices::count();
     *
     * echo "There are ", $number, "\n";
     *
     * // How many paid invoices are there?
     * $number = Invoices::count("inv_status_flag = 1");
     *
     * echo "There are ", $number, " paid invoices\n";
     * ```
     *
     * @param array|string|null $parameters
     *
     * @phpstan-param mvc_model_parameters|string|null $parameters
     * @return int|ResultsetInterface
     */
    public static function count($parameters = null): ResultsetInterface|int
    {
    }

    /**
     * Query for a set of records that match the specified conditions
     *
     * ```php
     * // How many invoices are there?
     * $invoices = Invoices::find();
     *
     * echo "There are ", count($invoices), "\n";
     *
     * // How many paid invoices are there?
     * $invoices = Invoices::find(
     *     "inv_status_flag = 1"
     * );
     *
     * echo "There are ", count($invoices), "\n";
     *
     * // Get and print virtual invoices ordered by name
     * $invoices = Invoices::find(
     *     [
     *         "type = 'virtual'",
     *         "order" => "name",
     *     ]
     * );
     *
     * foreach ($invoices as $invoice) {
     *     echo $invoice->inv_title, "\n";
     * }
     *
     * // Get first 100 virtual invoices ordered by name
     * $invoices = Invoices::find(
     *     [
     *         "type = 'virtual'",
     *         "order" => "name",
     *         "limit" => 100,
     *     ]
     * );
     *
     * foreach ($invoices as $invoice) {
     *     echo $invoice->inv_title, "\n";
     * }
     *
     * // encapsulate find it into an running transaction esp. useful for application unit-tests
     * // or complex business logic where we wanna control which transactions are used.
     *
     * $myTransaction = new Transaction(\Phalcon\Di\Di::getDefault());
     * $myTransaction->begin();
     *
     * $newInvoices = new Invoices();
     * $newInvoices->setTransaction($myTransaction);
     *
     * $newInvoices->assign(
     *     [
     *         'name' => 'test',
     *         'type' => 'mechanical',
     *         'year' => 1944,
     *     ]
     * );
     *
     * $newInvoices->save();
     *
     * $resultInsideTransaction = Invoices::find(
     *     [
     *         'name' => 'test',
     *         Model::TRANSACTION_INDEX => $myTransaction,
     *     ]
     * );
     *
     * $resultOutsideTransaction = Invoices::find(['name' => 'test']);
     *
     * foreach ($setInsideTransaction as $invoice) {
     *     echo $invoice->inv_title, "\n";
     * }
     *
     * foreach ($setOutsideTransaction as $invoice) {
     *     echo $invoice->inv_title, "\n";
     * }
     *
     * // reverts all not commited changes
     * $myTransaction->rollback();
     *
     * // creating two different transactions
     * $myTransaction1 = new Transaction(\Phalcon\Di\Di::getDefault());
     * $myTransaction1->begin();
     * $myTransaction2 = new Transaction(\Phalcon\Di\Di::getDefault());
     * $myTransaction2->begin();
     *
     *  // add a new invoices
     * $firstNewInvoices = new Invoices();
     * $firstNewInvoices->setTransaction($myTransaction1);
     * $firstNewInvoices->assign(
     *     [
     *         'name' => 'first-transaction-invoice',
     *         'type' => 'mechanical',
     *         'year' => 1944,
     *     ]
     * );
     * $firstNewInvoices->save();
     *
     * $secondNewInvoices = new Invoices();
     * $secondNewInvoices->setTransaction($myTransaction2);
     * $secondNewInvoices->assign(
     *     [
     *         'name' => 'second-transaction-invoice',
     *         'type' => 'fictional',
     *         'year' => 1984,
     *     ]
     * );
     * $secondNewInvoices->save();
     *
     * // this transaction will find the invoice.
     * $resultInFirstTransaction = Invoices::find(
     *     [
     *         'name'                   => 'first-transaction-invoice',
     *         Model::TRANSACTION_INDEX => $myTransaction1,
     *     ]
     * );
     *
     * // this transaction won't find the invoice.
     * $resultInSecondTransaction = Invoices::find(
     *     [
     *         'name'                   => 'first-transaction-invoice',
     *         Model::TRANSACTION_INDEX => $myTransaction2,
     *     ]
     * );
     *
     * // this transaction won't find the invoice.
     * $resultOutsideAnyExplicitTransaction = Invoices::find(
     *     [
     *         'name' => 'first-transaction-invoice',
     *     ]
     * );
     *
     * // this transaction won't find the invoice.
     * $resultInFirstTransaction = Invoices::find(
     *     [
     *         'name'                   => 'second-transaction-invoice',
     *         Model::TRANSACTION_INDEX => $myTransaction2,
     *     ]
     * );
     *
     * // this transaction will find the invoice.
     * $resultInSecondTransaction = Invoices::find(
     *     [
     *         'name'                   => 'second-transaction-invoice',
     *         Model::TRANSACTION_INDEX => $myTransaction1,
     *     ]
     * );
     *
     * // this transaction won't find the invoice.
     * $resultOutsideAnyExplicitTransaction = Invoices::find(
     *     [
     *         'name' => 'second-transaction-invoice',
     *     ]
     * );
     *
     * $transaction1->rollback();
     * $transaction2->rollback();
     * ```
     *
     * @param array|string|int|null $parameters = [
     *     'conditions' => '',
     *     'columns' => '',
     *     'bind' => [],
     *     'bindTypes' => [],
     *     'order' => '',
     *     'limit' => 10,
     *     'offset' => 5,
     *     'group' => 'name, status',
     *     'for_update' => false,
     *     'shared_lock' => false,
     *     'cache' => [
     *         'lifetime' => 3600,
     *         'key' => 'my-find-key'
     *     ],
     *     'hydration' => null
     * ]
     * @return \Phalcon\Mvc\Model\Resultset<int, T>
     *
     * @phpstan-param mvc_model_parameters|int|string|null $parameters
     */
    public static function find($parameters = null): ResultsetInterface
    {
    }

    /**
     * Query the first record that matches the specified conditions
     *
     * ```php
     * // What's the first invoice in invoices table?
     * $invoice = Invoices::findFirst();
     *
     * echo "The invoice name is ", $invoice->inv_title;
     *
     * // What's the first paid invoice in invoices table?
     * $invoice = Invoices::findFirst(
     *     "inv_status_flag = 1"
     * );
     *
     * echo "The first paid invoice name is ", $invoice->inv_title;
     *
     * // Get first virtual invoice ordered by name
     * $invoice = Invoices::findFirst(
     *     [
     *         "type = 'virtual'",
     *         "order" => "name",
     *     ]
     * );
     *
     * echo "The first virtual invoice name is ", $invoice->inv_title;
     *
     * // behavior with transaction
     * $myTransaction = new Transaction(\Phalcon\Di\Di::getDefault());
     * $myTransaction->begin();
     *
     * $newInvoices = new Invoices();
     * $newInvoices->setTransaction($myTransaction);
     * $newInvoices->assign(
     *     [
     *         'name' => 'test',
     *         'type' => 'mechanical',
     *         'year' => 1944,
     *     ]
     * );
     * $newInvoices->save();
     *
     * $findsAInvoices = Invoices::findFirst(
     *     [
     *         'name'                   => 'test',
     *         Model::TRANSACTION_INDEX => $myTransaction,
     *     ]
     * );
     *
     * $doesNotFindAInvoices = Invoices::findFirst(
     *     [
     *         'name' => 'test',
     *     ]
     * );
     *
     * var_dump($findAInvoices);
     * var_dump($doesNotFindAInvoices);
     *
     * $transaction->commit();
     *
     * $doesFindTheInvoicesNow = Invoices::findFirst(
     *     [
     *         'name' => 'test',
     *     ]
     * );
     * ```
     *
     * @param array|string|int|null $parameters = [
     *     'conditions' => '',
     *     'columns' => '',
     *     'bind' => [],
     *     'bindTypes' => [],
     *     'order' => '',
     *     'limit' => 10,
     *     'offset' => 5,
     *     'group' => 'name, status',
     *     'for_update' => false,
     *     'shared_lock' => false,
     *     'cache' => [
     *         'lifetime' => 3600,
     *         'key' => 'my-find-key'
     *     ],
     *     'hydration' => null
     * ]
     *
     * @return T|\Phalcon\Mvc\Model\Row|null
     *
     * @phpstan-param mvc_model_parameters|scalar|null $parameters
     */
    public static function findFirst($parameters = null): mixed
    {
    }

    /**
     * Returns the maximum value of a column for a result-set of rows that match
     * the specified conditions
     *
     * ```php
     * // What is the maximum invoice id?
     * $id = Invoices::maximum(
     *     [
     *         "column" => "id",
     *     ]
     * );
     *
     * echo "The maximum invoice id is: ", $id, "\n";
     *
     * // What is the maximum id of paid invoices?
     * $sum = Invoices::maximum(
     *     [
     *         "inv_status_flag = 1",
     *         "column" => "id",
     *     ]
     * );
     *
     * echo "The maximum invoice id of paid invoices is ", $id, "\n";
     * ```
     *
     * @param array $parameters
     * @return mixed
     *
     * @phpstan-param mvc_model_parameters|string|null $parameters
     */
    public static function maximum($parameters = null): mixed
    {
    }

    /**
     * Returns the minimum value of a column for a result-set of rows that match
     * the specified conditions
     *
     * ```php
     * // What is the minimum invoice id?
     * $id = Invoices::minimum(
     *     [
     *         "column" => "id",
     *     ]
     * );
     *
     * echo "The minimum invoice id is: ", $id;
     *
     * // What is the minimum id of paid invoices?
     * $sum = Invoices::minimum(
     *     [
     *         "inv_status_flag = 1",
     *         "column" => "id",
     *     ]
     * );
     *
     * echo "The minimum invoice id of paid invoices is ", $id;
     * ```
     *
     * @param array $parameters *
     * @phpstan-param mvc_model_parameters|string|null $parameters
     * @return mixed
     */
    public static function minimum($parameters = null): mixed
    {
    }

    /**
     * Create a criteria for a specific model
     *
     * @param \Phalcon\Di\DiInterface|null $container
     * @return CriteriaInterface
     */
    public static function query(?\Phalcon\Di\DiInterface $container = null): CriteriaInterface
    {
    }

    /**
     * Calculates the sum on a column for a result-set of rows that match the
     * specified conditions
     *
     * ```php
     * // How much are all invoices?
     * $sum = Invoices::sum(
     *     [
     *         "column" => "inv_total",
     *     ]
     * );
     *
     * echo "The total price of invoices is ", $sum, "\n";
     *
     * // How much are paid invoices?
     * $sum = Invoices::sum(
     *     [
     *         "inv_status_flag = 1",
     *         "column" => "inv_total",
     *     ]
     * );
     *
     * echo "The total price of paid invoices is  ", $sum, "\n";
     * ```
     *
     * @param array $parameters
     * @return double | ResultsetInterface
     *
     * @phpstan-param mvc_model_parameters|string|null $parameters
     */
    public static function sum($parameters = null): ResultsetInterface|float
    {
    }

    /**
     * Generate a PHQL SELECT statement for an aggregate
     *
     * @param string $functionName
     * @param string $alias
     * @param array|string|null $parameters *
     * @return int|float|string|null|ResultsetInterface
     */
    protected static function groupResult(string $functionName, string $alias, $parameters = null): mixed
    {
    }

    /**
     * Try to check if the query must invoke a finder
     *
     * @return ModelInterface[]|ModelInterface|bool
     *
     * @phpstan-param array<array-key, mixed> $arguments
     * @phpstan-return false|int|ResultsetInterface|Row|static|null
     * @param string $method
     * @param array $arguments
     */
    final protected static function invokeFinder(string $method, array $arguments)
    {
    }

    /**
     * shared prepare query logic for find and findFirst method
     *
     * @phpstan-param int|null $limit
     * @param mixed $params
     * @param mixed $limit
     * @return QueryInterface
     */
    private static function getPreparedQuery($params, $limit = null): QueryInterface
    {
    }

    /**
     * shared prepare query logic for find and findFirst method
     *
     * @phpstan-param object $resultset
     * @phpstan-param mvc_model_parameters $params
     * @param mixed $resultset
     * @param mixed $eager
     * @param array $params
     * @return void
     */
    private static function loadEager($resultset, $eager, array $params): void
    {
    }

    /**
     * Setups a behavior in a model
     *
     * ```php
     * use Phalcon\Mvc\Model;
     * use Phalcon\Mvc\Model\Behavior\Timestampable;
     *
     * class Invoices extends Model
     * {
     *     public function initialize()
     *     {
     *         $this->addBehavior(
     *             new Timestampable(
     *                 [
     *                     "beforeCreate" => [
     *                         "field"  => "created_at",
     *                         "format" => "Y-m-d",
     *                     ],
     *                 ]
     *             )
     *         );
     *
     *         $this->addBehavior(
     *             new Timestampable(
     *                 [
     *                     "beforeUpdate" => [
     *                         "field"  => "updated_at",
     *                         "format" => "Y-m-d",
     *                     ],
     *                 ]
     *             )
     *         );
     *     }
     * }
     * ```
     *
     * @param \Phalcon\Mvc\Model\BehaviorInterface $behavior
     * @return void
     */
    public function addBehavior(\Phalcon\Mvc\Model\BehaviorInterface $behavior): void
    {
    }

    /**
     * Appends a customized message on the validation process
     *
     * ```php
     * use Phalcon\Mvc\Model;
     * use Phalcon\Messages\Message as Message;
     *
     * class Invoices extends Model
     * {
     *     public function beforeSave()
     *     {
     *         if ($this->name === "Peter") {
     *             $message = new Message(
     *                 "Sorry, but an invoice cannot be named Peter"
     *             );
     *
     *             $this->appendMessage($message);
     *         }
     *     }
     * }
     * ```
     *
     * @param \Phalcon\Messages\MessageInterface $message
     * @return ModelInterface
     */
    public function appendMessage(\Phalcon\Messages\MessageInterface $message): ModelInterface
    {
    }

    /**
     * Append messages to this model from another Model.
     *
     * @param mixed $model
     * @return void
     */
    public function appendMessagesFrom($model): void
    {
    }

    /**
     * Assigns values to a model from an array
     *
     * ```php
     * $invoice->assign(
     *     [
     *         "type" => "mechanical",
     *         "name" => "Test Invoice",
     *         "year" => 1952,
     *     ]
     * );
     *
     * // Assign by db row, column map needed
     * $invoice->assign(
     *     $dbRow,
     *     [
     *         "db_type" => "type",
     *         "db_name" => "name",
     *         "db_year" => "year",
     *     ]
     * );
     *
     * // Allow assign only name and year
     * $invoice->assign(
     *     $_POST,
     *     [
     *         "name",
     *         "year",
     *     ]
     * );
     *
     * // By default assign method will use setters if exist, you can disable it by using ini_set to directly use properties
     *
     * ini_set("phalcon.orm.disable_assign_setters", true);
     *
     * $invoice->assign(
     *     $_POST,
     *     [
     *         "name",
     *         "year",
     *     ]
     * );
     * ```
     *
     * @param array $data
     * @param mixed $whiteList
     * @param mixed $dataColumnMap Array to transform keys of data to another
     *
     * @return ModelInterface
     *
     * @phpstan-param mvc_model_data $data
     */
    public function assign(array $data, $whiteList = null, $dataColumnMap = null): ModelInterface
    {
    }

    /**
     * Inserts a model instance. If the instance already exists in the
     * persistence it will throw an exception
     * Returning true on success or false otherwise.
     *
     * ```php
     * // Creating a new invoice
     * $invoice = new Invoices();
     *
     * $invoice->inv_status_flag = "mechanical";
     * $invoice->inv_title = "Test Invoice";
     * $invoice->inv_total = 1952;
     *
     * $invoice->create();
     *
     * // Passing an array to create
     * $invoice = new Invoices();
     *
     * $invoice->assign(
     *     [
     *         "type" => "mechanical",
     *         "name" => "Test Invoice",
     *         "year" => 1952,
     *     ]
     * );
     *
     * $invoice->create();
     * ```
     *
     * @return bool
     */
    public function create(): bool
    {
    }

    /**
     * Deletes a model instance. Returning true on success or false otherwise.
     *
     * ```php
     * $invoice = Invoices::findFirst("id=100");
     *
     * $invoice->delete();
     *
     * $invoices = Invoices::find("inv_status_flag = 1");
     *
     * foreach ($invoices as $invoice) {
     *     $invoice->delete();
     * }
     * ```
     *
     * @return bool
     */
    public function delete(): bool
    {
    }

    /**
     * Inserted or updates model instance, expects a visited list of objects.
     *
     * @param CollectionInterface $visited
     *
     * @return bool
     *
     * @phpstan-param CollectionInterface<mixed> $visited
     */
    public function doSave(\Phalcon\Support\Collection\CollectionInterface $visited): bool
    {
    }

    /**
     * Returns a simple representation of the object that can be used with
     * `var_dump()`
     *
     * ```php
     * var_dump(
     *     $invoice->dump()
     * );
     * ```
     *
     * @phpstan-return array<string, mixed>
     * @return array
     */
    public function dump(): array
    {
    }

    /**
     * Fires an event, implicitly calls behaviors and listeners in the events
     * manager are notified
     *
     * @param string $eventName
     * @return bool
     */
    public function fireEvent(string $eventName): bool
    {
    }

    /**
     * Fires an event, implicitly calls behaviors and listeners in the events
     * manager are notified
     * This method stops if one of the callbacks/listeners returns bool false
     *
     * @param string $eventName
     * @return bool
     */
    public function fireEventCancel(string $eventName): bool
    {
    }

    /**
     * Returns a list of changed values.
     *
     * ```php
     * $invoices = Invoices::findFirst();
     * print_r($invoices->getChangedFields()); // []
     *
     * $invoices->deleted = 'Y';
     *
     * $invoices->getChangedFields();
     * print_r($invoices->getChangedFields()); // ["deleted"]
     * ```
     *
     * @phpstan-return list<string>
     * @return array
     */
    public function getChangedFields(): array
    {
    }

    /**
     * Returns one of the DIRTY_STATE_ constants telling if the record exists
     * in the database or not
     *
     * @return int
     */
    public function getDirtyState(): int
    {
    }

    /**
     * Returns the custom events manager or null if there is no custom events manager
     *
     * @return EventsManagerInterface|null
     */
    public function getEventsManager(): EventsManagerInterface|null
    {
    }

    /**
     * Returns array of validation messages
     *
     * ```php
     * $invoice = new Invoices();
     *
     * $invoice->inv_status_flag = "mechanical";
     * $invoice->inv_title = "Test Invoice";
     * $invoice->inv_total = 1952;
     *
     * if ($invoice->save() === false) {
     *     echo "Umh, We can't store invoices right now ";
     *
     *     $messages = $invoice->getMessages();
     *
     *     foreach ($messages as $message) {
     *         echo $message;
     *     }
     * } else {
     *     echo "Great, a new invoice was saved successfully!";
     * }
     * ```
     *
     * @phpstan-return mvc_model_messages
     * @param mixed $filter
     * @return array|\Phalcon\Messages\MessageInterface[]
     */
    public function getMessages($filter = null): array
    {
    }

    /**
     * Returns the models manager related to the entity instance
     *
     * @return ManagerInterface
     */
    public function getModelsManager(): ManagerInterface
    {
    }

    /**
     * {@inheritdoc}
     *
     * @return MetaDataInterface
     */
    public function getModelsMetaData(): MetaDataInterface
    {
    }

    /**
     * Returns the internal old snapshot data
     *
     * @phpstan-return mvc_model_snapshot
     * @return array
     */
    public function getOldSnapshotData(): array
    {
    }

    /**
     * Returns the type of the latest operation performed by the ORM
     * Returns one of the OP_ class constants
     *
     * @return int
     */
    public function getOperationMade(): int
    {
    }

    /**
     * Gets the connection used to read data for the model
     *
     * @return AdapterInterface
     */
    final public function getReadConnection(): AdapterInterface
    {
    }

    /**
     * Returns the DependencyInjection connection service name used to read data
     * related the model
     *
     * @return string
     */
    final public function getReadConnectionService(): string
    {
    }

    /**
     * Returns related records based on defined relations
     *
     * @param array $arguments
     * @return \Phalcon\Mvc\Model\Resultset\Simple|false
     * @param string $alias
     */
    public function getRelated(string $alias, $arguments = null)
    {
    }

    /**
     * Returns schema name where the mapped table is located
     *
     * @return string|null
     */
    final public function getSchema(): string|null
    {
    }

    /**
     * Returns the internal snapshot data
     *
     * @phpstan-return mvc_model_snapshot
     * @return array
     */
    public function getSnapshotData(): array
    {
    }

    /**
     * Returns the table name mapped in the model
     *
     * @return string
     */
    final public function getSource(): string
    {
    }

    /**
     * @return TransactionInterface|null
     */
    public function getTransaction(): TransactionInterface|null
    {
    }

    /**
     * Returns a list of updated values.
     *
     * ```php
     * $invoices = Invoices::findFirst();
     * print_r($invoices->getChangedFields()); // []
     *
     * $invoices->deleted = 'Y';
     *
     * $invoices->getChangedFields();
     * print_r($invoices->getChangedFields()); // ["deleted"]
     * $invoices->save();
     * print_r($invoices->getChangedFields()); // []
     * print_r($invoices->getUpdatedFields()); // ["deleted"]
     * ```
     *
     * @phpstan-return list<string>
     * @return array
     */
    public function getUpdatedFields(): array
    {
    }

    /**
     * Gets the connection used to write data to the model
     *
     * @return AdapterInterface
     */
    final public function getWriteConnection(): AdapterInterface
    {
    }

    /**
     * Returns the DependencyInjection connection service name used to write
     * data related to the model
     *
     * @return string
     */
    final public function getWriteConnectionService(): string
    {
    }

    /**
     * Check if a specific attribute has changed
     * This only works if the model is keeping data snapshots
     *
     * ```php
     * $invoice = new Invoices();
     *
     * $invoice->inv_status_flag = "mechanical";
     * $invoice->inv_title = "Test Invoice";
     * $invoice->inv_total = 1952;
     *
     * $invoice->create();
     *
     * $invoice->inv_status_flag = "hydraulic";
     *
     * $hasChanged = $invoice->hasChanged("type"); // returns true
     * $hasChanged = $invoice->hasChanged(["type", "name"]); // returns true
     * $hasChanged = $invoice->hasChanged(["type", "name"], true); // returns false
     * ```
     *
     * @param string|array $fieldName
     * @param boolean $allFields *
     * @phpstan-param list<string>|string|null $fieldName
     * @return bool
     */
    public function hasChanged($fieldName = null, bool $allFields = false): bool
    {
    }

    /**
     * Checks if the object has internal snapshot data
     *
     * @return bool
     */
    public function hasSnapshotData(): bool
    {
    }

    /**
     * Check if a specific attribute was updated
     * This only works if the model is keeping data snapshots
     *
     * @param string|array $fieldName
     * @param bool $allFields
     * @return bool
     */
    public function hasUpdated($fieldName = null, bool $allFields = false): bool
    {
    }

    /**
     * Checks if saved related records have already been loaded.
     *
     * Only returns true if the records were previously fetched
     * through the model without any additional parameters.
     *
     * ```php
     * $invoice = Invoices::findFirst();
     * var_dump($invoice->isRelationshipLoaded('ordersProducts')); // false
     *
     * $invoicesParts = $invoice->getOrdersProducts(['id > 0']);
     * var_dump($invoice->isRelationshipLoaded('ordersProducts')); // false
     *
     * $invoicesParts = $invoice->getOrdersProducts(); // or $invoice->ordersProducts
     * var_dump($invoice->isRelationshipLoaded('ordersProducts')); // true
     *
     * $invoice->ordersProducts = [new OrdersProducts()];
     * var_dump($invoice->isRelationshipLoaded('ordersProducts')); // false
     * ```
     *
     * @param string $relationshipAlias
     * @return bool
     */
    public function isRelationshipLoaded(string $relationshipAlias): bool
    {
    }

    /**
     * Serializes the object for json_encode
     *
     * ```php
     * echo json_encode($invoice);
     * ```
     *
     * @phpstan-return array<string, mixed>
     * @return array
     */
    public function jsonSerialize(): array
    {
    }

    /**
     * Reads an attribute value by its name
     *
     * ```php
     * echo $invoice->readAttribute("name");
     * ```
     *
     * @param string $attribute
     * @return mixed|null
     */
    public function readAttribute(string $attribute): mixed
    {
    }

    /**
     * Refreshes the model attributes re-querying the record from the database
     *
     * @return ModelInterface
     */
    public function refresh(): ModelInterface
    {
    }

    /**
     * Inserts or updates a model instance. Returning true on success or false
     * otherwise.
     *
     * ```php
     * // Creating a new invoice
     * $invoice = new Invoices();
     *
     * $invoice->inv_status_flag = "mechanical";
     * $invoice->inv_title = "Test Invoice";
     * $invoice->inv_total = 1952;
     *
     * $invoice->save();
     *
     * // Updating an invoice name
     * $invoice = Invoices::findFirst("id = 100");
     *
     * $invoice->inv_title = "Biomass";
     *
     * $invoice->save();
     * ```
     *
     * @return bool
     */
    public function save(): bool
    {
    }

    /**
     * Serializes the object ignoring connections, services, related objects or
     * static properties
     *
     * @return string|null
     */
    public function serialize(): string|null
    {
    }

    /**
     * Sets the DependencyInjection connection service name
     *
     * @param string $connectionService
     * @return void
     */
    final public function setConnectionService(string $connectionService): void
    {
    }

    /**
     * Sets the dirty state of the object using one of the DIRTY_STATE_ constants
     *
     * @param int $dirtyState
     * @return bool|ModelInterface
     */
    public function setDirtyState(int $dirtyState): ModelInterface|bool
    {
    }

    /**
     * Sets a custom events manager
     *
     * @param \Phalcon\Events\ManagerInterface $eventsManager
     */
    public function setEventsManager(\Phalcon\Events\ManagerInterface $eventsManager)
    {
    }

    /**
     * Sets the record's old snapshot data.
     * This method is used internally to set old snapshot data when the model
     * was set up to keep snapshot data
     *
     * @param array $data
     * @param array $columnMap *
     * @phpstan-param array<string, mixed> $data
     * @phpstan-param mvc_hydration_column_map|null $columnMap
     */
    public function setOldSnapshotData(array $data, $columnMap = null)
    {
    }

    /**
     * Sets the DependencyInjection connection service name used to read data
     *
     * @param string $connectionService
     * @return void
     */
    final public function setReadConnectionService(string $connectionService): void
    {
    }

    /**
     * Stores related records in the relation cache, so that a subsequent
     * getRelated() or property access returns them without querying.
     *
     * This is the write side of the cache getRelated() already reads. The value
     * lands in `related`, never in `dirtyRelated`.
     *
     * That is not the same as leaving save() untouched. collectRelatedToSave()
     * promotes a `related` entry into `dirtyRelated` when the entry is a single
     * ModelInterface that is new or has changed, so passing such a record here
     * does cascade on the next save(). Arrays, resultsets, and unchanged
     * records carrying snapshot data are skipped - which is why eager loading,
     * the caller this exists for, never triggers a cascade.
     *
     * @param mixed $records ModelInterface, Row, ResultsetInterface or null
     * @param string $alias
     * @return ModelInterface
     */
    public function setRelated(string $alias, $records): ModelInterface
    {
    }

    /**
     * Sets the record's snapshot data.
     * This method is used internally to set snapshot data when the model was
     * set up to keep snapshot data
     *
     * @param array $columnMap *
     * @phpstan-param mvc_model_data $data
     * @param array $data
     * @return void
     */
    public function setSnapshotData(array $data, $columnMap = null): void
    {
    }

    /**
     * Marks one or more many-to-many relationships to be synchronized (or not)
     * on the next save() call, overriding the relation's `sync` option for that
     * save only. The flag is cleared after save().
     *
     * When syncing is enabled, intermediate rows for related records no longer
     * present in the assigned array are deleted.
     *
     * ```php
     * // Sync only the "tags" relationship on this save
     * $post->setSync("tags")->save();
     *
     * // Sync every many-to-many relationship on this save
     * $post->setSync()->save();
     *
     * // Disable syncing for every relationship on this save
     * $post->setSync("", false)->save();
     *
     * // Disable syncing for specific relationships on this save
     * $post->setSync(["tags", "categories"], false)->save();
     * ```
     *
     * @param array|string|null $elements
     *
     * @phpstan-param array<array-key, mixed> $elements
     * @param bool $enabled
     * @return ModelInterface
     */
    public function setSync($elements = null, bool $enabled = true): ModelInterface
    {
    }

    /**
     * Sets a transaction related to the Model instance
     *
     * ```php
     * use Phalcon\Mvc\Model\Transaction\Manager as TxManager;
     * use Phalcon\Mvc\Model\Transaction\Failed as TxFailed;
     *
     * try {
     *     $txManager = new TxManager();
     *
     *     $transaction = $txManager->get();
     *
     *     $invoice = new Invoices();
     *
     *     $invoice->setTransaction($transaction);
     *
     *     $invoice->inv_title       = "WALL·E";
     *     $invoice->created_at = date("Y-m-d");
     *
     *     if ($invoice->save() === false) {
     *         $transaction->rollback("Can't save invoice");
     *     }
     *
     *     $invoicePart = new OrdersProducts();
     *
     *     $invoicePart->setTransaction($transaction);
     *
     *     $invoicePart->type = "head";
     *
     *     if ($invoicePart->save() === false) {
     *         $transaction->rollback("Invoices part cannot be saved");
     *     }
     *
     *     $transaction->commit();
     * } catch (TxFailed $e) {
     *     echo "Failed, reason: ", $e->getMessage();
     * }
     * ```
     *
     * @param \Phalcon\Mvc\Model\TransactionInterface $transaction
     * @return ModelInterface
     */
    public function setTransaction(\Phalcon\Mvc\Model\TransactionInterface $transaction): ModelInterface
    {
    }

    /**
     * Sets the DependencyInjection connection service name used to write data
     *
     * @param string $connectionService
     * @return void
     */
    final public function setWriteConnectionService(string $connectionService): void
    {
    }

    /**
     * Skips the current operation forcing a success state
     *
     * @param bool $skip
     * @return void
     */
    public function skipOperation(bool $skip): void
    {
    }

    /**
     * Returns the instance as an array representation
     *
     * ```php
     * print_r(
     *     $invoice->toArray()
     * );
     * ```
     *
     * @param array $columns
     *
     * @phpstan-return array<string, mixed>
     * @param mixed $useGetter
     * @return array
     */
    public function toArray($columns = null, $useGetter = true): array
    {
    }

    /**
     * Unserializes the object from a serialized string
     *
     * @param string $data
     * @return void
     */
    public function unserialize(string $data): void
    {
    }

    /**
     * Updates a model instance. If the instance does not exist in the
     * persistence it will throw an exception. Returning `true` on success or
     * `false` otherwise.
     *
     * ```php
     * <?php
     *
     * use MyApp\Models\Invoices;
     *
     * $invoice = Invoices::findFirst('inv_id = 4');
     *
     * $invoice->inv_total = 120;
     *
     * $invoice->update();
     * ```
     *
     * !!! warning "NOTE"
     *
     *     When retrieving the record with `findFirst()`, you need to get the full
     *     object back (no `columns` definition) but also retrieve it using the
     *     primary key. If not, the ORM will issue an `INSERT` instead of `UPDATE`.
     *
     * @return bool
     */
    public function update(): bool
    {
    }

    /**
     * Check whether validation process has generated any messages
     *
     * ```php
     * use Phalcon\Mvc\Model;
     * use Phalcon\Filter\Validation;
     * use Phalcon\Filter\Validation\Validator\ExclusionIn;
     *
     * class Subscriptors extends Model
     * {
     *     public function validation()
     *     {
     *         $validator = new Validation();
     *
     *         $validator->validate(
     *             "status",
     *             new ExclusionIn(
     *                 [
     *                     "domain" => [
     *                         "A",
     *                         "I",
     *                     ],
     *                 ]
     *             )
     *         );
     *
     *         return $this->validate($validator);
     *     }
     * }
     * ```
     *
     * @return bool
     */
    public function validationHasFailed(): bool
    {
    }

    /**
     * Writes an attribute value by its name
     *
     * ```php
     * $invoice->writeAttribute("name", "Rosey");
     * ```
     *
     * @param string $attribute
     * @param mixed $value
     * @return void
     */
    public function writeAttribute(string $attribute, $value): void
    {
    }

    /**
     * Sets a list of attributes that must be skipped from the
     * generated UPDATE statement
     *
     * ```php
     * class Invoices extends \Phalcon\Mvc\Model
     * {
     *     public function initialize()
     *     {
     *         $this->allowEmptyStringValues(
     *             [
     *                 "name",
     *             ]
     *         );
     *     }
     * }
     * ```
     *
     * @phpstan-param mvc_model_attributes $attributes
     * @param array $attributes
     * @return void
     */
    protected function allowEmptyStringValues(array $attributes): void
    {
    }

    /**
     * Setup a reverse 1-1 or n-1 relation between two models
     *
     * ```php
     * class OrdersProducts extends \Phalcon\Mvc\Model
     * {
     *     public function initialize()
     *     {
     *         $this->belongsTo(
     *             "oxp_ord_id",
     *             Invoices::class,
     *             "id"
     *         );
     *     }
     * }
     * ```
     *
     * @param array $options = [
     *     'reusable' => false,
     *     'alias' => 'someAlias',
     *     'foreignKey' => [
     *         'message' => null,
     *         'allowNulls' => false,
     *         'action' => null
     *     ],
     *     'params' => [
     *         'conditions' => '',
     *         'columns' => '',
     *         'bind' => [],
     *         'bindTypes' => [],
     *         'order' => '',
     *         'limit' => 10,
     *         'offset' => 5,
     *         'group' => 'name, status',
     *         'for_update' => false,
     *         'shared_lock' => false,
     *         'cache' => [
     *             'lifetime' => 3600,
     *             'key' => 'my-find-key'
     *         ],
     *         'hydration' => null
     *     ]
     * ]
     *
     * @phpstan-param mvc_relation_options $options
     * @param mixed $fields
     * @param string $referenceModel
     * @param mixed $referencedFields
     * @return Relation
     */
    protected function belongsTo($fields, string $referenceModel, $referencedFields, array $options = []): Relation
    {
    }

    /**
     * Cancel the current operation
     */
    protected function cancelOperation()
    {
    }

    /**
     * Reads "belongs to" relations and check the virtual foreign keys when
     * inserting or updating records to verify that inserted/updated values are
     * present in the related entity
     *
     * @return bool
     */
    final protected function checkForeignKeysRestrict(): bool
    {
    }

    /**
     * Reads both "hasMany" and "hasOne" relations and checks the virtual
     * foreign keys (cascade) when deleting records
     *
     * @return bool
     */
    final protected function checkForeignKeysReverseCascade(): bool
    {
    }

    /**
     * Reads both "hasMany" and "hasOne" relations and checks the virtual
     * foreign keys (restrict) when deleting records
     *
     * @return bool
     */
    final protected function checkForeignKeysReverseRestrict(): bool
    {
    }

    /**
     * Collects previously queried (belongs-to, has-one and has-one-through)
     * related records along with freshly added one
     *
     * @return array Related records that should be saved
     *
     * @phpstan-return mvc_model_related
     */
    protected function collectRelatedToSave(): array
    {
    }

    /**
     * Sends a pre-build INSERT SQL statement to the relational database system
     *
     * @param string|array $table
     * @param bool|string $identityField
     * @param \Phalcon\Mvc\Model\MetaDataInterface $metaData
     * @param \Phalcon\Db\Adapter\AdapterInterface $connection
     * @return bool
     */
    protected function doLowInsert(\Phalcon\Mvc\Model\MetaDataInterface $metaData, \Phalcon\Db\Adapter\AdapterInterface $connection, $table, $identityField): bool
    {
    }

    /**
     * Sends a pre-build UPDATE SQL statement to the relational database system
     *
     * @param string|array $table
     * @param \Phalcon\Mvc\Model\MetaDataInterface $metaData
     * @param \Phalcon\Db\Adapter\AdapterInterface $connection
     * @return bool
     */
    protected function doLowUpdate(\Phalcon\Mvc\Model\MetaDataInterface $metaData, \Phalcon\Db\Adapter\AdapterInterface $connection, $table): bool
    {
    }

    /**
     * Returns related records defined relations depending on the method name.
     * Returns false if the relation is non-existent.
     *
     * @param string $modelName
     * @param string $method
     * @param array $arguments *
     * @return ResultsetInterface|ModelInterface|bool|null
     *
     * @phpstan-param list<mixed> $arguments
     */
    protected function getRelatedRecords(string $modelName, string $method, array $arguments)
    {
    }

    /**
     * Checks whether the current record already exists
     *
     * @return bool
     * @param \Phalcon\Mvc\Model\MetaDataInterface $metaData
     * @param \Phalcon\Db\Adapter\AdapterInterface $connection
     */
    protected function has(\Phalcon\Mvc\Model\MetaDataInterface $metaData, \Phalcon\Db\Adapter\AdapterInterface $connection): bool
    {
    }

    /**
     * Setup a 1-n relation between two models
     *
     * ```php
     * class Invoices extends \Phalcon\Mvc\Model
     * {
     *     public function initialize()
     *     {
     *         $this->hasMany(
     *             "id",
     *             OrdersProducts::class,
     *             "oxp_ord_id"
     *         );
     *     }
     * }
     * ```
     *
     * @param array $options = [
     *     'reusable' => false,
     *     'alias' => 'someAlias',
     *     'foreignKey' => [
     *         'message' => null,
     *         'allowNulls' => false,
     *         'action' => null
     *     ],
     *     'params' => [
     *         'conditions' => '',
     *         'columns' => '',
     *         'bind' => [],
     *         'bindTypes' => [],
     *         'order' => '',
     *         'limit' => 10,
     *         'offset' => 5,
     *         'group' => 'name, status',
     *         'for_update' => false,
     *         'shared_lock' => false,
     *         'cache' => [
     *             'lifetime' => 3600,
     *             'key' => 'my-find-key'
     *         ],
     *         'hydration' => null
     *     ]
     * ]
     *
     * @phpstan-param mvc_relation_options $options
     * @phpstan-param mvc_relation_fields $referencedFields
     * @param mixed $fields
     * @param string $referenceModel
     * @param mixed $referencedFields
     * @return Relation
     */
    protected function hasMany($fields, string $referenceModel, $referencedFields, array $options = []): Relation
    {
    }

    /**
     * Setup an n-n relation between two models, through an intermediate
     * relation
     *
     * ```php
     * class Invoices extends \Phalcon\Mvc\Model
     * {
     *     public function initialize()
     *     {
     *         // Setup a many-to-many relation to Parts through OrdersProducts
     *         $this->hasManyToMany(
     *             "id",
     *             OrdersProducts::class,
     *             "oxp_ord_id",
     *             "oxp_prd_id",
     *             Products::class,
     *             "id",
     *         );
     *     }
     * }
     * ```
     *
     * @param string|array $fields
     * @param string $intermediateModel
     * @param string|array $intermediateFields
     * @param string|array $intermediateReferencedFields
     * @param string $referenceModel
     * @param string|array $referencedFields
     * @param array $options = [
     *     'reusable' => false,
     *     'alias' => 'someAlias',
     *     'foreignKey' => [
     *         'message' => null,
     *         'allowNulls' => false,
     *         'action' => null
     *     ],
     *     'params' => [
     *         'conditions' => '',
     *         'columns' => '',
     *         'bind' => [],
     *         'bindTypes' => [],
     *         'order' => '',
     *         'limit' => 10,
     *         'offset' => 5,
     *         'group' => 'name, status',
     *         'for_update' => false,
     *         'shared_lock' => false,
     *         'cache' => [
     *             'lifetime' => 3600,
     *             'key' => 'my-find-key'
     *         ],
     *         'hydration' => null
     *     ]
     * ]
     *
     * @phpstan-param mvc_relation_options $options
     * @phpstan-param mvc_relation_fields $intermediateFields
     * @phpstan-param mvc_relation_fields $intermediateReferencedFields
     * @return Relation
     */
    protected function hasManyToMany($fields, string $intermediateModel, $intermediateFields, $intermediateReferencedFields, string $referenceModel, $referencedFields, array $options = []): Relation
    {
    }

    /**
     * Setup a 1-1 relation between two models
     *
     * ```php
     * class Invoices extends \Phalcon\Mvc\Model
     * {
     *     public function initialize()
     *     {
     *         $this->hasOne(
     *             "id",
     *             InvoicesDescription::class,
     *             "oxp_ord_id"
     *         );
     *     }
     * }
     * ```
     *
     * @param array $options = [
     *     'reusable' => false,
     *     'alias' => 'someAlias',
     *     'foreignKey' => [
     *         'message' => null,
     *         'allowNulls' => false,
     *         'action' => null
     *     ],
     *     'params' => [
     *         'conditions' => '',
     *         'columns' => '',
     *         'bind' => [],
     *         'bindTypes' => [],
     *         'order' => '',
     *         'limit' => 10,
     *         'offset' => 5,
     *         'group' => 'name, status',
     *         'for_update' => false,
     *         'shared_lock' => false,
     *         'cache' => [
     *             'lifetime' => 3600,
     *             'key' => 'my-find-key'
     *         ],
     *         'hydration' => null
     *     ]
     * ]
     *
     * @phpstan-param mvc_relation_options $options
     * @param mixed $fields
     * @param string $referenceModel
     * @param mixed $referencedFields
     * @return Relation
     */
    protected function hasOne($fields, string $referenceModel, $referencedFields, array $options = []): Relation
    {
    }

    /**
     * Setup a 1-1 relation between two models, through an intermediate
     * relation
     *
     * ```php
     * class Invoices extends \Phalcon\Mvc\Model
     * {
     *     public function initialize()
     *     {
     *         // Setup a 1-1 relation to one item from Parts through OrdersProducts
     *         $this->hasOneThrough(
     *             "id",
     *             OrdersProducts::class,
     *             "oxp_ord_id",
     *             "oxp_prd_id",
     *             Products::class,
     *             "id",
     *         );
     *     }
     * }
     * ```
     *
     * @param    string|array $fields
     * @param    string|array $intermediateFields
     * @param    string|array $intermediateReferencedFields
     * @param    string|array $referencedFields
     * @param    array $options
     *
     * @phpstan-param mvc_relation_options $options
     * @phpstan-param mvc_relation_fields $intermediateFields
     * @phpstan-param mvc_relation_fields $intermediateReferencedFields
     * @param string $intermediateModel
     * @param string $referenceModel
     * @return Relation
     */
    protected function hasOneThrough($fields, string $intermediateModel, $intermediateFields, $intermediateReferencedFields, string $referenceModel, $referencedFields, array $options = []): Relation
    {
    }

    /**
     * Sets if the model must keep the original record snapshot in memory
     *
     * ```php
     * use Phalcon\Mvc\Model;
     *
     * class Invoices extends Model
     * {
     *     public function initialize()
     *     {
     *         $this->keepSnapshots(true);
     *     }
     * }
     * ```
     *
     * @param bool $keepSnapshot
     * @return void
     */
    protected function keepSnapshots(bool $keepSnapshot): void
    {
    }

    /**
     * Check for, and attempt to use, possible setter.
     *
     * @param string $property
     * @param mixed $value
     * @return bool
     */
    final protected function possibleSetter(string $property, $value): bool
    {
    }

    /**
     * Executes internal events after save a record
     *
     * @return bool
     * @param bool $success
     * @param bool $exists
     */
    protected function postSave(bool $success, bool $exists): bool
    {
    }

    /**
     * Save the related records assigned in the has-one/has-many relations
     *
     * @param ModelInterface[] $related
     * @param CollectionInterface $visited
     * @return bool
     *
     * @phpstan-param CollectionInterface<mixed> $visited
     * @param \Phalcon\Db\Adapter\AdapterInterface $connection
     */
    protected function postSaveRelatedRecords(\Phalcon\Db\Adapter\AdapterInterface $connection, $related, \Phalcon\Support\Collection\CollectionInterface $visited): bool
    {
    }

    /**
     * Executes internal hooks before save a record
     *
     * @return bool
     * @param \Phalcon\Mvc\Model\MetaDataInterface $metaData
     * @param bool $exists
     * @param mixed $identityField
     */
    protected function preSave(\Phalcon\Mvc\Model\MetaDataInterface $metaData, bool $exists, $identityField): bool
    {
    }

    /**
     * Saves related records that must be stored prior to save the master record
     *
     * @param ModelInterface[] $related
     * @param CollectionInterface $visited
     * @return bool
     *
     * @phpstan-param CollectionInterface<mixed> $visited
     * @param \Phalcon\Db\Adapter\AdapterInterface $connection
     */
    protected function preSaveRelatedRecords(\Phalcon\Db\Adapter\AdapterInterface $connection, $related, \Phalcon\Support\Collection\CollectionInterface $visited): bool
    {
    }

    /**
     * Sets schema name where the mapped table is located
     *
     * @param string $schema
     * @return ModelInterface
     */
    final protected function setSchema(string $schema): ModelInterface
    {
    }

    /**
     * Sets the table name to which model should be mapped
     *
     * @param string $source
     * @return ModelInterface
     */
    final protected function setSource(string $source): ModelInterface
    {
    }

    /**
     * Sets a list of attributes that must be skipped from the
     * generated INSERT/UPDATE statement
     *
     * ```php
     * class Invoices extends \Phalcon\Mvc\Model
     * {
     *     public function initialize()
     *     {
     *         $this->skipAttributes(
     *             [
     *                 "price",
     *             ]
     *         );
     *     }
     * }
     * ```
     *
     * @phpstan-param mvc_model_attributes $attributes
     * @param array $attributes
     * @return void
     */
    protected function skipAttributes(array $attributes): void
    {
    }

    /**
     * Sets a list of attributes that must be skipped from the
     * generated INSERT statement
     *
     * ```php
     * class Invoices extends \Phalcon\Mvc\Model
     * {
     *     public function initialize()
     *     {
     *         $this->skipAttributesOnCreate(
     *             [
     *                 "created_at",
     *             ]
     *         );
     *     }
     * }
     * ```
     *
     * @phpstan-param mvc_model_attributes $attributes
     * @param array $attributes
     * @return void
     */
    protected function skipAttributesOnCreate(array $attributes): void
    {
    }

    /**
     * Sets a list of attributes that must be skipped from the
     * generated UPDATE statement
     *
     * ```php
     * class Invoices extends \Phalcon\Mvc\Model
     * {
     *     public function initialize()
     *     {
     *         $this->skipAttributesOnUpdate(
     *             [
     *                 "modified_in",
     *             ]
     *         );
     *     }
     * }
     * ```
     *
     * @phpstan-param mvc_model_attributes $attributes
     * @param array $attributes
     * @return void
     */
    protected function skipAttributesOnUpdate(array $attributes): void
    {
    }

    /**
     * Sets if a model must use dynamic update instead of the all-field update
     *
     * ```php
     * use Phalcon\Mvc\Model;
     *
     * class Invoices extends Model
     * {
     *     public function initialize()
     *     {
     *         $this->useDynamicUpdate(true);
     *     }
     * }
     * ```
     *
     * @param bool $dynamicUpdate
     * @return void
     */
    protected function useDynamicUpdate(bool $dynamicUpdate): void
    {
    }

    /**
     * Executes validators on every validation call
     *
     * ```php
     * use Phalcon\Mvc\Model;
     * use Phalcon\Filter\Validation;
     * use Phalcon\Filter\Validation\Validator\ExclusionIn;
     *
     * class Subscriptors extends Model
     * {
     *     public function validation()
     *     {
     *         $validator = new Validation();
     *
     *         $validator->add(
     *             "status",
     *             new ExclusionIn(
     *                 [
     *                     "domain" => [
     *                         "A",
     *                         "I",
     *                     ],
     *                 ]
     *             )
     *         );
     *
     *         return $this->validate($validator);
     *     }
     * }
     * ```
     *
     * @param \Phalcon\Filter\Validation\ValidationInterface $validator
     * @return bool
     */
    protected function validate(\Phalcon\Filter\Validation\ValidationInterface $validator): bool
    {
    }

    /**
     * Returns the attribute name and the bind type of a column to update.
     * Returns null when the column is an automatic attribute.
     *
     * @param string $field
     * @param mixed $columnMap
     * @param array $automaticAttributes
     * @param array $bindDataTypes
     * @return array|null
     */
    private function getUpdateColumn(string $field, $columnMap, array $automaticAttributes, array $bindDataTypes): array|null
    {
    }
}
