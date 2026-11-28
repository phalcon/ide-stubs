<?php

/* This file is part of the Phalcon Framework.
 *
 * (c) Phalcon Team <team@phalcon.io>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace Phalcon\Db;

/**
 * Constants for Phalcon\Db
 */
class Enum
{
    /**
     * @var int
     */
    const int FETCH_ASSOC = 2;

    /**
     * @var int
     */
    const int FETCH_BOTH = 4;

    /**
     * @var int
     */
    const int FETCH_BOUND = 6;

    /**
     * @var int
     */
    const int FETCH_CLASS = 8;

    /**
     * @var int
     */
    const int FETCH_CLASSTYPE = \PDO::FETCH_CLASSTYPE;

    /**
     * @var int
     */
    const int FETCH_COLUMN = 7;

    /**
     * @var int
     */
    const int FETCH_FUNC = 10;

    /**
     * @var int
     */
    const int FETCH_GROUP = \PDO::FETCH_GROUP;

    /**
     * @var int
     */
    const int FETCH_INTO = 9;

    /**
     * @var int
     */
    const int FETCH_KEY_PAIR = 12;

    /**
     * @var int
     */
    const int FETCH_LAZY = 1;

    /**
     * @var int
     */
    const int FETCH_NAMED = 11;

    /**
     * @var int
     */
    const int FETCH_NUM = 3;

    /**
     * @var int
     */
    const int FETCH_OBJ = 5;

    /**
     * @var int
     */
    const int FETCH_ORI_NEXT = 0;

    /**
     * @var int
     */
    const int FETCH_PROPS_LATE = \PDO::FETCH_PROPS_LATE;

    /**
     * @var int
     */
    const int FETCH_SERIALIZE = \PDO::FETCH_SERIALIZE;

    /**
     * @var int
     */
    const int FETCH_UNIQUE = \PDO::FETCH_UNIQUE;

    /**
     * @var int
     */
    const int FETCH_DEFAULT = 0;
}
