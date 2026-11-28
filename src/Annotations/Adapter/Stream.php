<?php

/* This file is part of the Phalcon Framework.
 *
 * (c) Phalcon Team <team@phalcon.io>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace Phalcon\Annotations\Adapter;

use Phalcon\Annotations\Exception;
use Phalcon\Annotations\Exceptions\AnnotationsDirectoryNotWritable;
use Phalcon\Annotations\Exceptions\CannotReadAnnotationData;
use Phalcon\Annotations\Reflection;
use Phalcon\Contracts\Annotations\AnnotationsTypes;
use Phalcon\Traits\Php\FileTrait;
use RuntimeException;

/**
 * Stores the parsed annotations in files. This adapter is suitable for production
 *
 * ```php
 * use Phalcon\Annotations\Adapter\Stream;
 *
 * $annotations = new Stream(
 *     [
 *         "annotationsDir" => "app/cache/annotations/",
 *     ]
 * );
 * ```
 *
 * @phpstan-import-type annotations_options from AnnotationsTypes
 */
class Stream extends \Phalcon\Annotations\Adapter\AbstractAdapter
{
    use \Phalcon\Traits\Php\FileTrait;

    /**
     * The start of each cache file. PHP stops at __halt_compiler(), so a web
     * request to a cache file shows nothing.
     *
     * @var string
     */
    const string FILE_HEADER = '<?php __halt_compiler();';

    /**
     * @var string
     */
    protected $annotationsDir = './';

    /**
     * @param array $options = [
     *     'annotationsDir' => 'phalconDir'
     * ]
     *
     * Phalcon\Annotations\Adapter\Stream constructor
     *
     * @phpstan-param annotations_options $options
     */
    public function __construct(array $options = [])
    {
    }

    /**
     * Reads parsed annotations from files
     *
     * @param string $key
     * @return bool|int|Reflection
     */
    public function read(string $key): Reflection|int|bool
    {
    }

    /**
     * Writes parsed annotations to files
     *
     * @param string $key
     * @param \Phalcon\Annotations\Reflection $data
     * @return void
     */
    public function write(string $key, \Phalcon\Annotations\Reflection $data): void
    {
    }

    /**
     * Builds the cache file path. Namespace separators become "_", so a
     * name that itself contains "_" gets a hash suffix; otherwise "A\\B"
     * and "A_B" would share one file. The name also stops at a NUL byte,
     * which is in the name of each anonymous class, so a shorter name gets
     * the hash suffix too.
     *
     * @param string $key
     * @return string
     */
    private function getFilePath(string $key): string
    {
    }
}
