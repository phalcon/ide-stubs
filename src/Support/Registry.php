<?php

/* This file is part of the Phalcon Framework.
 *
 * (c) Phalcon Team <team@phalcon.io>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace Phalcon\Support;

use Traversable;

/**
 * A registry is a container for storing objects and values in the application
 * space. By storing the value in a registry, the same object is always
 * available throughout your application.
 *
 * ```php
 * $registry = new \Phalcon\Support\Registry();
 *
 * // Set value
 * $registry->something = "something";
 * // or
 * $registry["something"] = "something";
 *
 * // Get value
 * $value = $registry->something;
 * // or
 * $value = $registry["something"];
 *
 * // Check if the key exists
 * $exists = isset($registry->something);
 * // or
 * $exists = isset($registry["something"]);
 *
 * // Unset
 * unset($registry->something);
 * // or
 * unset($registry["something"]);
 * ```
 *
 * Phalcon\Support\Registry extends Phalcon\Support\Collection. It implements
 * ArrayAccess, Countable, IteratorAggregate and JsonSerializable. Use
 * count($registry) to get the number of elements, and use foreach to iterate
 * over the registry.
 *
 * The keys are not case-sensitive. Phalcon\Support\Registry is a final class.
 * You cannot extend it.
 *
 * @extends Collection<mixed>
 */
final class Registry extends \Phalcon\Support\Collection
{
    /**
     * Constructor
     *
     * @param array $data
     */
    final public function __construct(array $data = [])
    {
    }

    /**
     * Magic getter to get an element from the collection
     *
     * @param string $element
     * @return mixed
     */
    final public function __get(string $element): mixed
    {
    }

    /**
     * Magic isset to check whether an element exists or not
     *
     * @param string $element
     * @return bool
     */
    final public function __isset(string $element): bool
    {
    }

    /**
     * Magic setter to assign values to an element
     *
     * @param string $element
     * @param mixed $value
     * @return void
     */
    final public function __set(string $element, $value): void
    {
    }

    /**
     * Magic unset to remove an element from the collection
     *
     * @param string $element
     * @return void
     */
    final public function __unset(string $element): void
    {
    }

    /**
     * Clears the internal collection
     *
     * @return void
     */
    final public function clear(): void
    {
    }

    /**
     * Count elements of an object
     *
     * @return int
     */
    final public function count(): int
    {
    }

    /**
     * Get the element from the collection
     *
     * @param string $element
     * @param mixed $defaultValue
     * @param string|null $cast
     * @return mixed
     */
    final public function get(string $element, $defaultValue = null, ?string $cast = null): mixed
    {
    }

    /**
     * Returns the iterator of the class
     *
     * @return Traversable<int|string, mixed>
     */
    final public function getIterator(): Traversable
    {
    }

    /**
     * Determines whether an element is present in the collection.
     *
     * @param string $element
     * @return bool
     */
    final public function has(string $element): bool
    {
    }

    /**
     * Initialize internal array
     *
     * @param array $data
     * @return void
     */
    final public function init(array $data = []): void
    {
    }

    /**
     * Specify data which should be serialized to JSON
     *
     * @return array
     */
    final public function jsonSerialize(): array
    {
    }

    /**
     * Whether a offset exists
     *
     * @param mixed $element
     * @return bool
     */
    final public function offsetExists($element): bool
    {
    }

    /**
     * Offset to retrieve
     *
     * @param mixed $element
     * @return mixed
     */
    final public function offsetGet($element): mixed
    {
    }

    /**
     * Offset to set
     *
     * @param mixed $element
     * @param mixed $value
     * @return void
     */
    final public function offsetSet($element, $value): void
    {
    }

    /**
     * Offset to unset
     *
     * @param mixed $element
     * @return void
     */
    final public function offsetUnset($element): void
    {
    }

    /**
     * Delete the element from the collection
     *
     * @param string $element
     * @return void
     */
    final public function remove(string $element): void
    {
    }

    /**
     * String representation of object
     *
     * @return string|null
     */
    final public function serialize(): string|null
    {
    }

    /**
     * Set an element in the collection
     *
     * @param string $element
     * @param mixed $value
     * @return void
     */
    final public function set(string $element, $value): void
    {
    }

    /**
     * Returns the object in an array format
     *
     * @return array
     */
    final public function toArray(): array
    {
    }

    /**
     * Returns the object in a JSON format
     *
     * The default string uses the following options for json_encode
     *
     * JSON_HEX_TAG, JSON_HEX_APOS, JSON_HEX_AMP, JSON_HEX_QUOT,
     * JSON_UNESCAPED_SLASHES, JSON_THROW_ON_ERROR
     *
     * @param int $options
     * @return string
     */
    final public function toJson(int $options = 4194383): string
    {
    }

    /**
     * Unserializes the object
     *
     * @param string $data
     * @return void
     */
    final public function unserialize(string $data): void
    {
    }
}
