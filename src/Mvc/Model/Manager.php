<?php

/* This file is part of the Phalcon Framework.
 *
 * (c) Phalcon Team <team@phalcon.io>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace Phalcon\Mvc\Model;

use Phalcon\Annotations\Exceptions\InvalidSourceTable;
use Phalcon\Annotations\Models\MetaData\Source;
use Phalcon\Contracts\Mvc\Model\Relation\CacheKeyProvider;
use Phalcon\Contracts\Mvc\MvcTypes;
use Phalcon\Db\Adapter\AdapterInterface;
use Phalcon\Di\DiInterface;
use Phalcon\Di\InjectionAwareInterface;
use Phalcon\Events\EventsAwareInterface;
use Phalcon\Events\Exception as EventsException;
use Phalcon\Events\ManagerInterface as EventsManagerInterface;
use Phalcon\Mvc\Model\Exceptions\InvalidConnectionService;
use Phalcon\Mvc\Model\Exceptions\ManagerOrmServicesUnavailable;
use Phalcon\Mvc\Model\Exceptions\ModelCouldNotLoad;
use Phalcon\Mvc\Model\Exceptions\ReferencedFieldsMismatch;
use Phalcon\Mvc\Model\Exceptions\RelationAliasMustBeString;
use Phalcon\Mvc\Model\Exceptions\UnknownRelationType;
use Phalcon\Mvc\Model\Query\Builder;
use Phalcon\Mvc\Model\Query\BuilderInterface;
use Phalcon\Mvc\Model\Query\StatusInterface;
use Phalcon\Mvc\ModelInterface;
use Phalcon\Support\Settings;
use ReflectionClass;
use ReflectionException;
use ReflectionProperty;

/**
 * This components controls the initialization of models, keeping record of
 * relations between the different models of the application.
 *
 * A ModelsManager is injected to a model via a Dependency Injector/Services
 * Container such as Phalcon\Di\Di.
 *
 * ```php
 * use Phalcon\Di\Di;
 * use Phalcon\Mvc\Model\Manager as ModelsManager;
 *
 * $di = new Di();
 *
 * $di->set(
 *     "modelsManager",
 *     function() {
 *         return new ModelsManager();
 *     }
 * );
 *
 * $invoice = new Invoices($di);
 * ```
 *
 * @phpstan-import-type mvc_manager_relations from MvcTypes
 * @phpstan-import-type mvc_model_bind_params from MvcTypes
 * @phpstan-import-type mvc_model_bind_types from MvcTypes
 * @phpstan-import-type mvc_model_parameters from MvcTypes
 * @phpstan-import-type mvc_relation_options from MvcTypes
 */
class Manager implements \Phalcon\Mvc\Model\ManagerInterface, \Phalcon\Di\InjectionAwareInterface, \Phalcon\Events\EventsAwareInterface
{
    /**
     * @phpstan-var array<string, RelationInterface>
     */
    protected array $aliases = [];

    /**
     * Models' behaviors
     *
     * @phpstan-var array<string, array<int, BehaviorInterface>>
     */
    protected array $behaviors = [];

    /**
     * Belongs to relations
     *
     * @phpstan-var mvc_manager_relations
     */
    protected array $belongsTo = [];

    /**
     * All the relationships by model
     *
     * @phpstan-var mvc_manager_relations
     */
    protected array $belongsToSingle = [];

    protected ?\Phalcon\Mvc\Model\Query\BuilderInterface $builder = null;

    protected ?\Phalcon\Di\DiInterface $container = null;

    /**
     * @phpstan-var array<string, EventsManagerInterface>
     */
    protected array $customEventsManager = [];

    /**
     * Write connection services that have been written to during the current
     * request cycle. Used by the sticky mechanism to route reads to the write
     * connection after a write.
     *
     * @phpstan-var array<string, bool>
     */
    protected array $dirtyWriteServices = [];

    /**
     * Does the model use dynamic update, instead of updating all rows?
     *
     * @phpstan-var array<string, bool>
     */
    protected array $dynamicUpdate = [];

    protected ?\Phalcon\Events\ManagerInterface $eventsManager = null;

    /**
     * Has many relations
     *
     * @phpstan-var mvc_manager_relations
     */
    protected array $hasMany = [];

    /**
     * Has many relations by model
     *
     * @phpstan-var mvc_manager_relations
     */
    protected array $hasManySingle = [];

    /**
     * Has many-Through relations
     *
     * @phpstan-var mvc_manager_relations
     */
    protected array $hasManyToMany = [];

    /**
     * Has many-Through relations by model
     *
     * @phpstan-var mvc_manager_relations
     */
    protected array $hasManyToManySingle = [];

    /**
     * Has one relations
     *
     * @phpstan-var mvc_manager_relations
     */
    protected array $hasOne = [];

    /**
     * Has one relations by model
     *
     * @phpstan-var mvc_manager_relations
     */
    protected array $hasOneSingle = [];

    /**
     * Has one through relations
     *
     * @phpstan-var mvc_manager_relations
     */
    protected array $hasOneThrough = [];

    /**
     * Has one through relations by model
     *
     * @phpstan-var mvc_manager_relations
     */
    protected array $hasOneThroughSingle = [];

    /**
     * Mark initialized models
     *
     * @phpstan-var array<string, bool>
     */
    protected array $initialized = [];

    /**
     * @phpstan-var array<string, bool>
     */
    protected array $keepSnapshots = [];

    /**
     * Last model initialized
     *
     * @var ModelInterface|null
     */
    protected $lastInitialized = null;

    /**
     * Last query created/executed
     *
     * @var QueryInterface|null
     */
    protected $lastQuery = null;

    /**
     * @phpstan-var array<string, array<string, bool>>
     */
    protected array $modelVisibility = [];

    protected string $prefix = '';

    /**
     * @phpstan-var array<string, string>
     */
    protected array $readConnectionServices = [];

    /**
     * Stores a list of reusable instances
     *
     * @phpstan-var array<string, mixed>
     */
    protected array $reusable = [];

    /**
     * @phpstan-var array<string, string>
     */
    protected array $schemas = [];

    /**
     * @phpstan-var array<string, string>
     */
    protected array $sources = [];

    /**
     * Whether reads should stick to the write connection after a write has
     * occurred during the current request cycle.
     */
    protected bool $sticky = false;

    /**
     * @phpstan-var array<string, string>
     */
    protected array $writeConnectionServices = [];

    /**
     * Destroys the current PHQL cache
     */
    public function __destruct()
    {
    }

    /**
     * Merge two arrays of find parameters
     *
     * The order matters. Conditions coming from key 0 or "conditions" are
     * ANDed in argument order; `bind` and `bindTypes` are merged for the
     * second argument only and assigned outright for the first. Pass the
     * parameters whose bindings must survive as the second argument.
     *
     * Static because it reads nothing but its arguments, and public so bulk
     * loaders can reuse the merge instead of duplicating these semantics.
     *
     * @param mixed $findParamsOne
     * @param mixed $findParamsTwo
     *
     * @return array
     *
     * @phpstan-return mvc_model_parameters
     */
    final public static function mergeFindParameters($findParamsOne, $findParamsTwo): array
    {
    }

    /**
     * Binds a behavior to a model
     *
     * @param \Phalcon\Mvc\ModelInterface $model
     * @param BehaviorInterface $behavior
     * @return void
     */
    public function addBehavior(\Phalcon\Mvc\ModelInterface $model, BehaviorInterface $behavior): void
    {
    }

    /**
     * Setup a relation reverse many to one between two models
     *
     * @param ModelInterface $model
     * @param mixed          $fields
     * @param string         $referencedModel
     * @param mixed          $referencedFields
     * @param array          $options
     *
     * @return RelationInterface
     *
     * @phpstan-param mvc_relation_options $options
     */
    public function addBelongsTo(\Phalcon\Mvc\ModelInterface $model, $fields, string $referencedModel, $referencedFields, array $options = []): RelationInterface
    {
    }

    /**
     * Setup a relation 1-n between two models
     *
     * @param ModelInterface $model
     * @param mixed          $fields
     * @param string         $referencedModel
     * @param mixed          $referencedFields
     * @param array          $options
     *
     * @return RelationInterface
     *
     * @phpstan-param mvc_relation_options $options
     */
    public function addHasMany(\Phalcon\Mvc\ModelInterface $model, $fields, string $referencedModel, $referencedFields, array $options = []): RelationInterface
    {
    }

    /**
     * Setups a relation n-m between two models
     *
     * @param ModelInterface $model
     * @param mixed          $fields
     * @param string         $intermediateModel
     * @param mixed          $intermediateFields
     * @param mixed          $intermediateReferencedFields
     * @param string         $referencedModel
     * @param mixed          $referencedFields
     * @param array          $options
     *
     * @return RelationInterface
     *
     * @phpstan-param mvc_relation_options $options
     */
    public function addHasManyToMany(\Phalcon\Mvc\ModelInterface $model, $fields, string $intermediateModel, $intermediateFields, $intermediateReferencedFields, string $referencedModel, $referencedFields, array $options = []): RelationInterface
    {
    }

    /**
     * Setup a 1-1 relation between two models
     *
     * @param ModelInterface $model
     * @param mixed          $fields
     * @param string         $referencedModel
     * @param mixed          $referencedFields
     * @param array          $options
     *
     * @return RelationInterface
     *
     * @phpstan-param mvc_relation_options $options
     */
    public function addHasOne(\Phalcon\Mvc\ModelInterface $model, $fields, string $referencedModel, $referencedFields, array $options = []): RelationInterface
    {
    }

    /**
     * Setups a relation 1-1 between two models using an intermediate model
     *
     * @param ModelInterface $model
     * @param mixed          $fields
     * @param string         $intermediateModel
     * @param mixed          $intermediateFields
     * @param mixed          $intermediateReferencedFields
     * @param string         $referencedModel
     * @param mixed          $referencedFields
     * @param array          $options
     *
     * @return RelationInterface
     *
     * @phpstan-param mvc_relation_options $options
     */
    public function addHasOneThrough(\Phalcon\Mvc\ModelInterface $model, $fields, string $intermediateModel, $intermediateFields, $intermediateReferencedFields, string $referencedModel, $referencedFields, array $options = []): RelationInterface
    {
    }

    /**
     * Clears the internal reusable list
     *
     * @return void
     */
    public function clearReusableObjects(): void
    {
    }

    /**
     * Creates a Phalcon\Mvc\Model\Query\Builder
     *
     * @param array|string|null $params
     * @return BuilderInterface
     */
    public function createBuilder($params = null): BuilderInterface
    {
    }

    /**
     * Creates a Phalcon\Mvc\Model\Query without execute it
     *
     * @throws Exception
     * @param string $phql
     * @return QueryInterface
     */
    public function createQuery(string $phql): QueryInterface
    {
    }

    /**
     * Creates a Phalcon\Mvc\Model\Query and execute it
     *
     * ```php
     * $model = new Invoices();
     * $manager = $model->getModelsManager();
     *
     * // \Phalcon\Mvc\Model\Resultset\Simple
     * $manager->executeQuery('SELECT FROM Invoices');
     *
     * // \Phalcon\Mvc\Model\Resultset\Complex
     * $manager->executeQuery('SELECT COUNT(inv_status_flag) FROM Invoices GROUP BY inv_status_flag');
     *
     * // \Phalcon\Mvc\Model\Query\StatusInterface
     * $manager->executeQuery('INSERT INTO Invoices (inv_id) VALUES (1)');
     *
     * // \Phalcon\Mvc\Model\Query\StatusInterface
     * $manager->executeQuery('UPDATE Invoices SET inv_id = 0 WHERE inv_id = :id:', ['id' => 1]);
     *
     * // \Phalcon\Mvc\Model\Query\StatusInterface
     * $manager->executeQuery('DELETE FROM Invoices WHERE inv_id = :id:', ['id' => 1]);
     * ```
     *
     * @param string     $phql
     * @param array|null $placeholders
     * @param array|null $types
     *
     * @return ResultsetInterface|StatusInterface
     */
    public function executeQuery(string $phql, $placeholders = null, $types = null): mixed
    {
    }

    /**
     * Checks whether a model has a belongsTo relation with another model
     *
     * @deprecated
     * @param string $modelName
     * @param string $modelRelation
     * @return bool
     */
    public function existsBelongsTo(string $modelName, string $modelRelation): bool
    {
    }

    /**
     * Checks whether a model has a hasMany relation with another model
     *
     * @deprecated
     * @param string $modelName
     * @param string $modelRelation
     * @return bool
     */
    public function existsHasMany(string $modelName, string $modelRelation): bool
    {
    }

    /**
     * Checks whether a model has a hasManyToMany relation with another model
     *
     * @deprecated
     * @param string $modelName
     * @param string $modelRelation
     * @return bool
     */
    public function existsHasManyToMany(string $modelName, string $modelRelation): bool
    {
    }

    /**
     * Checks whether a model has a hasOne relation with another model
     *
     * @deprecated
     * @param string $modelName
     * @param string $modelRelation
     * @return bool
     */
    public function existsHasOne(string $modelName, string $modelRelation): bool
    {
    }

    /**
     * Checks whether a model has a hasOneThrough relation with another model
     *
     * @deprecated
     * @param string $modelName
     * @param string $modelRelation
     * @return bool
     */
    public function existsHasOneThrough(string $modelName, string $modelRelation): bool
    {
    }

    /**
     * Gets all the belongsTo relations defined in a model
     *
     * ```php
     * $relations = $modelsManager->getBelongsTo(
     *     new Invoices()
     * );
     * ```
     *
     * @return array|RelationInterface[]
     * @param \Phalcon\Mvc\ModelInterface $model
     */
    public function getBelongsTo(\Phalcon\Mvc\ModelInterface $model): array
    {
    }

    /**
     * Gets belongsTo related records from a model
     *
     * @param string         $modelName
     * @param string         $modelRelation
     * @param ModelInterface $record
     * @param mixed|null     $parameters
     * @param string|null    $method
     *
     * @return ResultsetInterface | bool
     *
     * @phpstan-param mvc_model_parameters|string|null $parameters
     */
    public function getBelongsToRecords(string $modelName, string $modelRelation, \Phalcon\Mvc\ModelInterface $record, $parameters = null, ?string $method = null): ResultsetInterface|bool
    {
    }

    /**
     * Returns the newly created Phalcon\Mvc\Model\Query\Builder or null
     *
     * @return BuilderInterface|null
     */
    public function getBuilder(): BuilderInterface|null
    {
    }

    /**
     * Returns the connection service name used to read or write data related to
     * a model depending on the connection services
     *
     * @phpstan-param array<string, string> $connectionServices
     * @param \Phalcon\Mvc\ModelInterface $model
     * @param array $connectionServices
     * @return string
     */
    public function getConnectionService(\Phalcon\Mvc\ModelInterface $model, array $connectionServices): string
    {
    }

    /**
     * Returns a custom events manager related to a model or null if there is
     * no related events manager
     *
     * @param \Phalcon\Mvc\ModelInterface $model
     * @return EventsManagerInterface|null
     */
    public function getCustomEventsManager(\Phalcon\Mvc\ModelInterface $model): EventsManagerInterface|null
    {
    }

    /**
     * Returns the DependencyInjector container
     *
     * @return DiInterface
     */
    public function getDI(): DiInterface
    {
    }

    /**
     * Returns the internal event manager
     *
     * @return EventsManagerInterface|null
     */
    public function getEventsManager(): EventsManagerInterface|null
    {
    }

    /**
     * Gets hasMany relations defined on a model
     *
     * @param \Phalcon\Mvc\ModelInterface $model
     * @return array|RelationInterface[]
     */
    public function getHasMany(\Phalcon\Mvc\ModelInterface $model): array
    {
    }

    /**
     * Gets hasMany related records from a model
     *
     * @phpstan-param mvc_model_parameters|string|null $parameters
     * @param string $modelName
     * @param string $modelRelation
     * @param \Phalcon\Mvc\ModelInterface $record
     * @param mixed $parameters
     * @param string|null $method
     * @return bool|ResultsetInterface
     */
    public function getHasManyRecords(string $modelName, string $modelRelation, \Phalcon\Mvc\ModelInterface $record, $parameters = null, ?string $method = null): ResultsetInterface|bool
    {
    }

    /**
     * Gets hasManyToMany relations defined on a model
     *
     * @param \Phalcon\Mvc\ModelInterface $model
     * @return array|RelationInterface[]
     */
    public function getHasManyToMany(\Phalcon\Mvc\ModelInterface $model): array
    {
    }

    /**
     * Gets hasOne relations defined on a model
     *
     * @param \Phalcon\Mvc\ModelInterface $model
     * @return array
     */
    public function getHasOne(\Phalcon\Mvc\ModelInterface $model): array
    {
    }

    /**
     * Gets hasOne relations defined on a model
     *
     * @param \Phalcon\Mvc\ModelInterface $model
     * @return array|RelationInterface[]
     */
    public function getHasOneAndHasMany(\Phalcon\Mvc\ModelInterface $model): array
    {
    }

    /**
     * Gets belongsTo related records from a model
     *
     * @phpstan-param mvc_model_parameters|string|null $parameters
     * @param string $modelName
     * @param string $modelRelation
     * @param \Phalcon\Mvc\ModelInterface $record
     * @param mixed $parameters
     * @param string|null $method
     * @return bool|ModelInterface
     */
    public function getHasOneRecords(string $modelName, string $modelRelation, \Phalcon\Mvc\ModelInterface $record, $parameters = null, ?string $method = null): ModelInterface|bool
    {
    }

    /**
     * Gets hasOneThrough relations defined on a model
     *
     * @param \Phalcon\Mvc\ModelInterface $model
     * @return array|RelationInterface[]
     */
    public function getHasOneThrough(\Phalcon\Mvc\ModelInterface $model): array
    {
    }

    /**
     * Get last initialized model
     *
     * @return ModelInterface|null
     */
    public function getLastInitialized(): ModelInterface|null
    {
    }

    /**
     * Returns the last query created or executed in the models manager
     *
     * @return QueryInterface
     */
    public function getLastQuery(): QueryInterface
    {
    }

    /**
     * Returns the prefix for all model sources.
     *
     * @return string
     */
    public function getModelPrefix(): string
    {
    }

    /**
     * Returns the mapped schema for a model
     *
     * @param \Phalcon\Mvc\ModelInterface $model
     * @return string|null
     */
    public function getModelSchema(\Phalcon\Mvc\ModelInterface $model): string|null
    {
    }

    /**
     * Returns the mapped source for a model. An explicit source takes
     * precedence over a class-level Source attribute when AttributesReader
     * is configured, followed by the uncamelized class name.
     *
     * @param \Phalcon\Mvc\ModelInterface $model
     * @return string
     */
    public function getModelSource(\Phalcon\Mvc\ModelInterface $model): string
    {
    }

    /**
     * Returns the connection to read data related to a model
     *
     * @param \Phalcon\Mvc\ModelInterface $model
     * @return AdapterInterface
     */
    public function getReadConnection(\Phalcon\Mvc\ModelInterface $model): AdapterInterface
    {
    }

    /**
     * Returns the connection service name used to read data related to a model
     *
     * @param \Phalcon\Mvc\ModelInterface $model
     * @return string
     */
    public function getReadConnectionService(\Phalcon\Mvc\ModelInterface $model): string
    {
    }

    /**
     * Returns a relation by its alias
     *
     * @param string $modelName
     * @param string $alias
     * @return bool|RelationInterface
     */
    public function getRelationByAlias(string $modelName, string $alias): RelationInterface|bool
    {
    }

    /**
     * Helper method to query records based on a relation definition
     *
     * @param RelationInterface $relation
     * @param ModelInterface    $record
     * @param mixed|null        $parameters
     * @param string|null       $method
     *
     * @return \Phalcon\Mvc\Model\Resultset\Simple|int|false
     */
    public function getRelationRecords(RelationInterface $relation, \Phalcon\Mvc\ModelInterface $record, $parameters = null, ?string $method = null)
    {
    }

    /**
     * Query all the relationships defined on a model
     *
     * @return RelationInterface[]
     * @param string $modelName
     */
    public function getRelations(string $modelName): array
    {
    }

    /**
     * Query the first relationship defined between two models
     *
     * @return bool|RelationInterface[]
     * @param string $first
     * @param string $second
     */
    public function getRelationsBetween(string $first, string $second): bool|array
    {
    }

    /**
     * Returns a reusable object from the internal list
     *
     * @return mixed
     * @param string $modelName
     * @param string $key
     */
    public function getReusableRecords(string $modelName, string $key)
    {
    }

    /**
     * Returns the connection to write data related to a model
     *
     * @param \Phalcon\Mvc\ModelInterface $model
     * @return AdapterInterface
     */
    public function getWriteConnection(\Phalcon\Mvc\ModelInterface $model): AdapterInterface
    {
    }

    /**
     * Returns the connection service name used to write data related to a model
     *
     * @param \Phalcon\Mvc\ModelInterface $model
     * @return string
     */
    public function getWriteConnectionService(\Phalcon\Mvc\ModelInterface $model): string
    {
    }

    /**
     * Checks whether a model has a belongsTo relation with another model
     *
     * @param string $modelName
     * @param string $modelRelation
     * @return bool
     */
    public function hasBelongsTo(string $modelName, string $modelRelation): bool
    {
    }

    /**
     * Checks whether a model has a hasMany relation with another model
     *
     * @param string $modelName
     * @param string $modelRelation
     * @return bool
     */
    public function hasHasMany(string $modelName, string $modelRelation): bool
    {
    }

    /**
     * Checks whether a model has a hasManyToMany relation with another model
     *
     * @param string $modelName
     * @param string $modelRelation
     * @return bool
     */
    public function hasHasManyToMany(string $modelName, string $modelRelation): bool
    {
    }

    /**
     * Checks whether a model has a hasOne relation with another model
     *
     * @param string $modelName
     * @param string $modelRelation
     * @return bool
     */
    public function hasHasOne(string $modelName, string $modelRelation): bool
    {
    }

    /**
     * Checks whether a model has a hasOneThrough relation with another model
     *
     * @param string $modelName
     * @param string $modelRelation
     * @return bool
     */
    public function hasHasOneThrough(string $modelName, string $modelRelation): bool
    {
    }

    /**
     * Initializes a model in the model manager
     *
     * @throws EventsException
     * @param \Phalcon\Mvc\ModelInterface $model
     * @return bool
     */
    public function initialize(\Phalcon\Mvc\ModelInterface $model): bool
    {
    }

    /**
     * Check whether a model is already initialized
     *
     * @param string $className
     * @return bool
     */
    public function isInitialized(string $className): bool
    {
    }

    /**
     * Checks if a model is keeping snapshots for the queried records
     *
     * @param \Phalcon\Mvc\ModelInterface $model
     * @return bool
     */
    public function isKeepingSnapshots(\Phalcon\Mvc\ModelInterface $model): bool
    {
    }

    /**
     * Checks if a model is using dynamic update instead of all-field update
     *
     * @param \Phalcon\Mvc\ModelInterface $model
     * @return bool
     */
    public function isUsingDynamicUpdate(\Phalcon\Mvc\ModelInterface $model): bool
    {
    }

    /**
     * Check whether a model property is declared as public.
     *
     * ```php
     * $isPublic = $manager->isVisibleModelProperty(
     *     new Invoices(),
     *     "name"
     * );
     * ```
     *
     * @throws ReflectionException
     * @param \Phalcon\Mvc\ModelInterface $model
     * @param string $property
     * @return bool
     */
    final public function isVisibleModelProperty(\Phalcon\Mvc\ModelInterface $model, string $property): bool
    {
    }

    /**
     * Sets if a model must keep snapshots
     *
     * @param \Phalcon\Mvc\ModelInterface $model
     * @param bool $keepSnapshots
     * @return void
     */
    public function keepSnapshots(\Phalcon\Mvc\ModelInterface $model, bool $keepSnapshots): void
    {
    }

    /**
     * Loads a model throwing an exception if it does not exist
     *
     * @throws Exception
     * @param string $modelName
     * @return ModelInterface
     */
    public function load(string $modelName): ModelInterface
    {
    }

    /**
     * Dispatch an event to the listeners and behaviors
     * This method expects that the endpoint listeners/behaviors returns true
     * meaning that a least one was implemented
     *
     * @param ModelInterface $model
     * @param string         $eventName
     * @param mixed          $data
     *
     * @phpstan-param array<array-key, mixed> $data
     */
    public function missingMethod(\Phalcon\Mvc\ModelInterface $model, string $eventName, $data)
    {
    }

    /**
     * Receives events generated in the models and dispatches them to an
     * events-manager if available. Notify the behaviors that are listening in
     * the model
     *
     * @param string         $eventName
     * @param ModelInterface $model
     */
    public function notifyEvent(string $eventName, \Phalcon\Mvc\ModelInterface $model)
    {
    }

    /**
     * Marks the model's write connection service as written-to for the
     * current request cycle. Used by the sticky mechanism to route
     * subsequent reads to the write connection.
     *
     * @param \Phalcon\Mvc\ModelInterface $model
     * @return void
     */
    public function registerWrite(\Phalcon\Mvc\ModelInterface $model): void
    {
    }

    /**
     * Removes a behavior from a model
     *
     * @param ModelInterface $model
     * @param string         $behaviorClass
     *
     * @return void
     */
    public function removeBehavior(\Phalcon\Mvc\ModelInterface $model, string $behaviorClass): void
    {
    }

    /**
     * Clears the per-request sticky write tracking. Call this between
     * requests in long-running runtimes (e.g. Swoole, RoadRunner) where the
     * manager instance is reused across requests.
     *
     * @return void
     */
    public function resetConnectionState(): void
    {
    }

    /**
     * Sets both write and read connection service for a model
     *
     * @param \Phalcon\Mvc\ModelInterface $model
     * @param string $connectionService
     * @return void
     */
    public function setConnectionService(\Phalcon\Mvc\ModelInterface $model, string $connectionService): void
    {
    }

    /**
     * Sets a custom events manager for a specific model
     *
     * @param \Phalcon\Mvc\ModelInterface $model
     * @param \Phalcon\Events\ManagerInterface $eventsManager
     * @return void
     */
    public function setCustomEventsManager(\Phalcon\Mvc\ModelInterface $model, \Phalcon\Events\ManagerInterface $eventsManager): void
    {
    }

    /**
     * Sets the DependencyInjector container
     *
     * @param \Phalcon\Di\DiInterface $container
     * @return void
     */
    public function setDI(\Phalcon\Di\DiInterface $container): void
    {
    }

    /**
     * Sets a global events manager
     *
     * @param EventsManagerInterface $eventsManager
     *
     * @return void
     */
    public function setEventsManager(\Phalcon\Events\ManagerInterface $eventsManager): void
    {
    }

    /**
     * Sets the prefix for all model sources.
     *
     * ```php
     * use Phalcon\Mvc\Model\Manager;
     *
     * $di->set(
     *     "modelsManager",
     *     function () {
     *         $modelsManager = new Manager();
     *
     *         $modelsManager->setModelPrefix("wp_");
     *
     *         return $modelsManager;
     *     }
     * );
     *
     * $invoices = new Invoices();
     *
     * echo $invoices->getSource(); // wp_co_invoices
     * ```
     *
     * @param string $prefix
     * @return void
     */
    public function setModelPrefix(string $prefix): void
    {
    }

    /**
     * Sets the mapped schema for a model
     *
     * @param \Phalcon\Mvc\ModelInterface $model
     * @param string $schema
     * @return void
     */
    public function setModelSchema(\Phalcon\Mvc\ModelInterface $model, string $schema): void
    {
    }

    /**
     * Sets the mapped source for a model
     *
     * @param \Phalcon\Mvc\ModelInterface $model
     * @param string $source
     * @return void
     */
    public function setModelSource(\Phalcon\Mvc\ModelInterface $model, string $source): void
    {
    }

    /**
     * Sets read connection service for a model
     *
     * @param \Phalcon\Mvc\ModelInterface $model
     * @param string $connectionService
     * @return void
     */
    public function setReadConnectionService(\Phalcon\Mvc\ModelInterface $model, string $connectionService): void
    {
    }

    /**
     * Stores a reusable record in the internal list
     *
     * @param ModelInterface $model
     * @param string         $key
     * @param mixed          $records
     *
     * @return void
     * @param string $modelName
     */
    public function setReusableRecords(string $modelName, string $key, $records): void
    {
    }

    /**
     * Enables or disables sticky connections. When enabled, once a model has
     * written to its write connection during the current request cycle, any
     * further reads for that write service use the write connection.
     *
     * @param bool $sticky
     * @return void
     */
    public function setSticky(bool $sticky): void
    {
    }

    /**
     * Sets write connection service for a model
     *
     * @param \Phalcon\Mvc\ModelInterface $model
     * @param string $connectionService
     * @return void
     */
    public function setWriteConnectionService(\Phalcon\Mvc\ModelInterface $model, string $connectionService): void
    {
    }

    /**
     * Sets if a model must use dynamic update instead of the all-field update
     *
     * @param \Phalcon\Mvc\ModelInterface $model
     * @param bool $dynamicUpdate
     * @return void
     */
    public function useDynamicUpdate(\Phalcon\Mvc\ModelInterface $model, bool $dynamicUpdate): void
    {
    }

    /**
     * Returns the connection to read or write data related to a model
     * depending on the connection services.
     *
     * @throws Exception
     *
     * @phpstan-param array<string, string> $connectionServices
     * @param \Phalcon\Mvc\ModelInterface $model
     * @param array $connectionServices
     * @return AdapterInterface
     */
    protected function getConnection(\Phalcon\Mvc\ModelInterface $model, array $connectionServices): AdapterInterface
    {
    }

    /**
     * @param string $collection
     * @param string $modelName
     * @param string $modelRelation
     * @return bool
     */
    private function checkHasRelationship(string $collection, string $modelName, string $modelRelation): bool
    {
    }

    /**
     * Resolves an unset source. Reading attributes is opt-in so the default
     * docblock reader never parses a model just to determine its table name.
     *
     * @throws Exception
     * @param \Phalcon\Mvc\ModelInterface $model
     * @return string
     */
    private function getDefaultModelSource(\Phalcon\Mvc\ModelInterface $model): string
    {
    }

    /**
     * Counts the fields of a relation leg. A leg with one field is a string,
     * so it counts as one field.
     *
     * @param mixed $fields
     *
     * @return int
     */
    private function getFieldsCount($fields): int
    {
    }
}
