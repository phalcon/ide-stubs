<?php

/* This file is part of the Phalcon Framework.
 *
 * (c) Phalcon Team <team@phalcon.io>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace Phalcon\Filter\Validation\Validator\StringLength;

use Phalcon\Filter\Validation;
use Phalcon\Filter\Validation\AbstractValidator;
use Phalcon\Traits\Php\InfoTrait;

/**
 * Shared validation for the string length validators. The validator compares
 * the length with its limit in validateLength().
 */
abstract class AbstractStringLength extends AbstractValidator
{
    use \Phalcon\Traits\Php\InfoTrait;



    /**
     * Executes the validation
     *
     * @param \Phalcon\Filter\Validation $validation
     * @param mixed $field
     * @return bool
     */
    public function validate(\Phalcon\Filter\Validation $validation, $field): bool
    {
    }

    /**
     * Compares the length of the value with the limit
     *
     * @param \Phalcon\Filter\Validation $validation
     * @param mixed $field
     * @param int $length
     * @return bool
     */
    abstract protected function validateLength(\Phalcon\Filter\Validation $validation, $field, int $length): bool;
}
