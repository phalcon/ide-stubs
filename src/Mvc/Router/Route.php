<?php

/* This file is part of the Phalcon Framework.
 *
 * (c) Phalcon Team <team@phalcon.io>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace Phalcon\Mvc\Router;

use Phalcon\Contracts\Mvc\MvcTypes;
use Phalcon\Mvc\Router\Exceptions\InvalidRoutePaths;

/**
 * This class represents every route added to the router
 *
 * @phpstan-import-type mvc_router_converters from MvcTypes
 * @phpstan-import-type mvc_router_http_methods from MvcTypes
 * @phpstan-import-type mvc_router_named_params from MvcTypes
 * @phpstan-import-type mvc_router_paths from MvcTypes
 * @phpstan-import-type mvc_router_reversed_paths from MvcTypes
 */
class Route implements \Phalcon\Mvc\Router\RouteInterface
{
    /**
     * @var int
     */
    protected static $uniqueId = 0;

    /**
     * @var callable|null
     *
     * @phpstan-var callable|null
     */
    protected $beforeMatch = null;

    /**
     * Cached compiled hostname regex. `false` means "not yet computed";
     * `null` means "hostname is literal - use string equality"; any string
     * means "use this as the PCRE pattern."
     *
     * @var string|null|false
     */
    protected $compiledHostName = false;

    /**
     * @var string|null
     */
    protected $compiledPattern = null;

    /**
     * @var array
     *
     * @phpstan-var mvc_router_converters
     */
    protected $converters = [];

    /**
     * @var GroupInterface|null
     */
    protected $group = null;

    /**
     * @var string|null
     */
    protected $hostname = null;

    /**
     * @var callable|null
     *
     * @phpstan-var callable|null
     */
    protected $match = null;

    /**
     * @var array|string|null
     *
     * @phpstan-var mvc_router_http_methods|string|null
     */
    protected $methods = [];

    /**
     * @var string|null
     */
    protected $name = null;

    /**
     * @var array
     *
     * @phpstan-var mvc_router_paths
     */
    protected $paths = [];

    /**
     * @var string
     */
    protected $pattern;

    /**
     * @var string
     */
    protected $routeId = '';

    /**
     * Phalcon\Mvc\Router\Route constructor
     *
     * @param string $pattern
     * @param mixed $paths
     * @param mixed $httpMethods
     */
    public function __construct(string $pattern, $paths = null, $httpMethods = null)
    {
    }

    /**
     * Returns routePaths
     *
     * @phpstan-return mvc_router_paths
     * @param mixed $paths
     * @return array
     */
    public static function getRoutePaths($paths = null): array
    {
    }

    /**
     * Resets the internal route id generator
     *
     * @return void
     */
    public static function reset(): void
    {
    }

    /**
     * Sets a callback that is called if the route is matched.
     * The developer can implement any arbitrary conditions here
     * If the callback returns false the route is treated as not matched
     *
     * ```php
     * $router->add(
     *     "/login",
     *     [
     *         "module"     => "admin",
     *         "controller" => "session",
     *     ]
     * )->beforeMatch(
     *     function ($uri, $route) {
     *         // Check if the request was made with Ajax
     *         if ($_SERVER["HTTP_X_REQUESTED_WITH"] === "xmlhttprequest") {
     *             return false;
     *         }
     *
     *         return true;
     *     }
     * );
     * ```
     *
     * @param callable $callback
     * @return RouteInterface
     */
    public function beforeMatch($callback): RouteInterface
    {
    }

    /**
     * Replaces placeholders from pattern returning a valid PCRE regular expression
     *
     * @param string $pattern
     * @return string
     */
    public function compilePattern(string $pattern): string
    {
    }

    /**
     * {@inheritdoc}
     *
     * @param string $name
     * @param mixed $converter
     * @return RouteInterface
     */
    public function convert(string $name, $converter): RouteInterface
    {
    }

    /**
     * Extracts parameters from a string
     *
     * @phpstan-return mvc_router_named_params|false
     * @param string $pattern
     * @return array|bool
     */
    public function extractNamedParams(string $pattern): bool|array
    {
    }

    /**
     * Returns the 'before match' callback if any
     *
     * @return mixed|null
     */
    public function getBeforeMatch(): null
    {
    }

    /**
     * Returns the compiled hostname regex, or null when the hostname is
     * literal and a string-equality comparison should be used.
     *
     * The result is cached after first computation; setHostname() clears
     * the cache.
     *
     * @return string|null
     */
    public function getCompiledHostName(): string|null
    {
    }

    /**
     * Returns the route's compiled pattern
     *
     * @return string
     */
    public function getCompiledPattern(): string
    {
    }

    /**
     * Returns the router converter
     *
     * @phpstan-return mvc_router_converters
     * @return array
     */
    public function getConverters(): array
    {
    }

    /**
     * Returns the group associated with the route
     *
     * @return GroupInterface|null
     */
    public function getGroup(): GroupInterface|null
    {
    }

    /**
     * Returns the hostname restriction if any
     *
     * @return string|null
     */
    public function getHostname(): string|null
    {
    }

    /**
     * Returns the HTTP methods that constraint matching the route
     *
     * @phpstan-return mvc_router_http_methods|string|null
     * @return array|string|null
     */
    public function getHttpMethods(): string|array|null
    {
    }

    /**
     * Returns the data that the router needs for its method index, with
     * one call: the HTTP methods, the compiled pattern, the host name, the
     * compiled host name, the beforeMatch callback and the route id, in
     * this order. A route with no host name has no compiled host name, so
     * there is no getCompiledHostName() call for it.
     *
     * @return array
     */
    public function getIndexData(): array
    {
    }

    /**
     * Returns the 'match' callback if any
     *
     * @return mixed|null
     */
    public function getMatch(): null
    {
    }

    /**
     * Returns the route's name
     *
     * @return string|null
     */
    public function getName(): string|null
    {
    }

    /**
     * Returns the paths
     *
     * @phpstan-return mvc_router_paths
     * @return array
     */
    public function getPaths(): array
    {
    }

    /**
     * Returns the route's pattern
     *
     * @return string
     */
    public function getPattern(): string
    {
    }

    /**
     * Returns the paths using positions as keys and names as values
     *
     * @phpstan-return mvc_router_reversed_paths
     * @return array
     */
    public function getReversedPaths(): array
    {
    }

    /**
     * Returns the route's id
     *
     * @return string
     */
    public function getRouteId(): string
    {
    }

    /**
     * Allows to set a callback to handle the request directly in the route
     *
     * ```php
     * $router->add(
     *     "/help",
     *     []
     * )->match(
     *     function () {
     *         return $this->getResponse()->redirect("https://support.google.com/", true);
     *     }
     * );
     * ```
     *
     * @param mixed $callback
     * @return RouteInterface
     */
    public function match($callback): RouteInterface
    {
    }

    /**
     * Reconfigure the route adding a new pattern and a set of paths
     *
     * @param string $pattern
     * @param mixed $paths
     * @return void
     */
    public function reConfigure(string $pattern, $paths = null): void
    {
    }

    /**
     * Sets the group associated with the route
     *
     * @param GroupInterface $group
     * @return RouteInterface
     */
    public function setGroup(GroupInterface $group): RouteInterface
    {
    }

    /**
     * Sets a hostname restriction to the route
     *
     * ```php
     * $route->setHostname("localhost");
     * ```
     *
     * @param string $hostname
     * @return RouteInterface
     */
    public function setHostname(string $hostname): RouteInterface
    {
    }

    /**
     * Sets a set of HTTP methods that constraint the matching of the route (alias of via)
     *
     * ```php
     * $route->setHttpMethods("GET");
     *
     * $route->setHttpMethods(
     *     [
     *         "GET",
     *         "POST",
     *     ]
     * );
     * ```
     *
     * @param mixed $httpMethods
     * @return RouteInterface
     */
    public function setHttpMethods($httpMethods): RouteInterface
    {
    }

    /**
     * Sets the route's name
     *
     * ```php
     * $router->add(
     *     "/about",
     *     [
     *         "controller" => "about",
     *     ]
     * )->setName("about");
     * ```
     *
     * @param string $name
     * @return RouteInterface
     */
    public function setName(string $name): RouteInterface
    {
    }

    /**
     * Sets the route's id. Intended for restoring cached routes - most
     * applications should rely on the auto-incrementing id assigned by
     * the constructor.
     *
     * @param string $routeId
     * @return RouteInterface
     */
    public function setRouteId(string $routeId): RouteInterface
    {
    }

    /**
     * Set one or more HTTP methods that constraint the matching of the route
     *
     * ```php
     * $route->via("GET");
     *
     * $route->via(
     *     [
     *         "GET",
     *         "POST",
     *     ]
     * );
     * ```
     *
     * @param mixed $httpMethods
     * @return RouteInterface
     */
    public function via($httpMethods): RouteInterface
    {
    }
}
