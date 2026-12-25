<?php

/* This file is part of the Phalcon Framework.
 *
 * (c) Phalcon Team <team@phalcon.io>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace Phalcon\Support\Helper\Arr;

/**
 * Sorts a collection of arrays or objects by an attribute of the object. It
 * supports ascending/descending sorts but also flags that are identical to
 * the ones used by `asort` and `arsort`. Items with an equal attribute stay in
 * the order of the collection. A null attribute is sorted as an empty string
 */
class Order
{
    /**
     * @var int
     */
    const int ORDER_ASC = 1;

    /**
     * @var int
     */
    const int ORDER_DESC = 2;


    /**
     * @param array<array-key, mixed> $collection
     *
     * @return array<array-key, mixed>
     * @param mixed $attribute
     * @param int $order
     * @param int $flags
     */
    public function __invoke(array $collection, $attribute, int $order = self::ORDER_ASC, int $flags = 0): array
    {
    }

    /**
     * @param array<array-key, mixed> $values
     * @param string                  $attribute
     * @param mixed                   $item
     * @param int|string              $index
     *
     * @return array<array-key, mixed>
     */
    private function checkNonObject(array $values, string $attribute, $item, $index): array
    {
    }

    /**
     * @param array<array-key, mixed> $values
     * @param string                  $attribute
     * @param mixed                   $item
     * @param int|string              $index
     *
     * @return array<array-key, mixed>
     */
    private function checkObject(array $values, string $attribute, $item, $index): array
    {
    }
}
