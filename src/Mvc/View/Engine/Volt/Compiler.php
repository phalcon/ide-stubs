<?php

/* This file is part of the Phalcon Framework.
 *
 * (c) Phalcon Team <team@phalcon.io>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace Phalcon\Mvc\View\Engine\Volt;

use Closure;
use Phalcon\Contracts\Mvc\MvcTypes;
use Phalcon\Di\DiInterface;
use Phalcon\Di\InjectionAwareInterface;
use Phalcon\Mvc\View\Engine\Volt\Exceptions\CallNotSupported;
use Phalcon\Mvc\View\Engine\Volt\Exceptions\CannotOpenCompiledFile;
use Phalcon\Mvc\View\Engine\Volt\Exceptions\CorruptedStatement;
use Phalcon\Mvc\View\Engine\Volt\Exceptions\CorruptedStatementWithData;
use Phalcon\Mvc\View\Engine\Volt\Exceptions\InvalidCompilationPrefix;
use Phalcon\Mvc\View\Engine\Volt\Exceptions\InvalidExtension;
use Phalcon\Mvc\View\Engine\Volt\Exceptions\InvalidIntermediateRepresentation;
use Phalcon\Mvc\View\Engine\Volt\Exceptions\InvalidOptionType;
use Phalcon\Mvc\View\Engine\Volt\Exceptions\InvalidPathClosureReturn;
use Phalcon\Mvc\View\Engine\Volt\Exceptions\InvalidPathType;
use Phalcon\Mvc\View\Engine\Volt\Exceptions\InvalidStatement;
use Phalcon\Mvc\View\Engine\Volt\Exceptions\InvalidUserFilterDefinition;
use Phalcon\Mvc\View\Engine\Volt\Exceptions\InvalidUserFunctionDefinition;
use Phalcon\Mvc\View\Engine\Volt\Exceptions\MacroAlreadyDefined;
use Phalcon\Mvc\View\Engine\Volt\Exceptions\TemplateFileNotFound;
use Phalcon\Mvc\View\Engine\Volt\Exceptions\TemplateFileNotOpenable;
use Phalcon\Mvc\View\Engine\Volt\Exceptions\TemplatePathCollision;
use Phalcon\Mvc\View\Engine\Volt\Exceptions\UnknownVoltExpression;
use Phalcon\Mvc\View\Engine\Volt\Exceptions\UnknownVoltFilter;
use Phalcon\Mvc\View\Engine\Volt\Exceptions\UnknownVoltFilterType;
use Phalcon\Mvc\View\Engine\Volt\Exceptions\UnknownVoltStatement;
use Phalcon\Mvc\View\Engine\Volt\Exceptions\VoltDirectoryNotWritable;
use Phalcon\Mvc\ViewBaseInterface;
use Phalcon\Tag;
use Phalcon\Traits\Php\FileTrait;

/**
 * This class reads and compiles Volt templates into PHP plain code
 *
 * ```php
 * $compiler = new \Phalcon\Mvc\View\Engine\Volt\Compiler();
 *
 * $compiler->compile("views/partials/header.volt");
 *
 * require $compiler->getCompiledTemplatePath();
 * ```
 *
 * @phpstan-import-type mvc_volt_node from MvcTypes
 */
class Compiler implements \Phalcon\Di\InjectionAwareInterface
{
    use \Phalcon\Traits\Php\FileTrait;


    protected bool $autoescape = false;

    protected int $blockLevel = 0;

    /**
     * @var array|null
     *
     * TODO: Make array only?
     *
     * @phpstan-var array<array-key, mixed>|null
     */
    protected $blocks;

    protected ?\Phalcon\Di\DiInterface $container = null;

    /**
     * @var string|null
     */
    protected $compiledTemplatePath;

    /**
     * @var string|null
     */
    protected $currentBlock = null;

    /**
     * @var string|null
     */
    protected $currentPath = null;

    protected int $exprLevel = 0;

    protected bool $extended = false;

    /**
     * @var array|bool
     *
     * TODO: Make it always array
     *
     * @phpstan-var array<array-key, mixed>|bool|string
     */
    protected $extendedBlocks;

    /**
     * @phpstan-var list<object>
     */
    protected array $extensions = [];

    /**
     * @phpstan-var array<string, mixed>
     */
    protected array $filters = [];

    protected int $foreachLevel = 0;

    /**
     * @phpstan-var array<int, string>
     */
    protected array $forElsePointers = [];

    /**
     * @phpstan-var array<string, mixed>
     */
    protected array $functions = [];

    protected int $level = 0;

    /**
     * @phpstan-var array<int, int>
     */
    protected array $loopPointers = [];

    /**
     * @phpstan-var array<string, string>
     */
    protected array $macros = [];

    /**
     * @phpstan-var array<string, mixed>
     */
    protected array $options = [];

    /**
     * @var string
     *
     * @phpstan-var Closure|string
     */
    protected $prefix = '';

    /**
     * @var ViewBaseInterface|null
     */
    protected $view;

    /**
     * The virtual path of each template path (see compile())
     *
     * @phpstan-var array<string, string>
     */
    protected array $virtualPaths = [];

    /**
     * Phalcon\Mvc\View\Engine\Volt\Compiler
     *
     * @param ViewBaseInterface|null $view
     */
    public function __construct(?\Phalcon\Mvc\ViewBaseInterface $view = null)
    {
    }

    /**
     * Registers a Volt's extension
     *
     * @param mixed $extension *
     * @return static
     */
    public function addExtension($extension): static
    {
    }

    /**
     * Register a new filter in the compiler
     *
     * @param string $name
     * @param mixed $definition *
     * @return static
     */
    public function addFilter(string $name, $definition): static
    {
    }

    /**
     * Register a new function in the compiler
     *
     * @param string $name
     * @param mixed $definition *
     * @return static
     */
    public function addFunction(string $name, $definition): static
    {
    }

    /**
     * Resolves attribute reading
     *
     * @param array $expr *
     * @return string
     *
     * @phpstan-param mvc_volt_node $expr
     */
    public function attributeReader(array $expr): string
    {
    }

    /**
     * Compiles a template into a file applying the compiler options
     * This method does not return the compiled path if the template was not compiled
     *
     * ```php
     * $compiler->compile("views/layouts/main.volt");
     *
     * require $compiler->getCompiledTemplatePath();
     * ```
     *
     * @param string $templatePath
     * @param bool $extendsMode *
     * @throws \Phalcon\Mvc\View\Engine\Volt\Exception
     * @return mixed
     */
    public function compile(string $templatePath, bool $extendsMode = false)
    {
    }

    /**
     * Compiles a "autoescape" statement returning PHP code
     *
     * @param array $statement
     * @param bool $extendsMode *
     * @return string
     *
     * @phpstan-param mvc_volt_node $statement
     */
    public function compileAutoEscape(array $statement, bool $extendsMode): string
    {
    }

    /**
     * Compiles calls to macros
     *
     * @param array $statement
     * @param bool $extendsMode *
     * @phpstan-param mvc_volt_node $statement
     *
     * @throws Exception
     * @return string
     */
    public function compileCall(array $statement, bool $extendsMode): string
    {
    }

    /**
     * Compiles a "case"/"default" clause returning PHP code
     *
     * @param array $statement
     * @param bool $caseClause *
     * @return string
     *
     * @phpstan-param mvc_volt_node $statement
     */
    public function compileCase(array $statement, bool $caseClause = true): string
    {
    }

    /**
     * Compiles a "do" statement returning PHP code
     *
     * @phpstan-param mvc_volt_node $statement
     *
     * @throws Exception
     * @param array $statement
     * @return string
     */
    public function compileDo(array $statement): string
    {
    }

    /**
     * Compiles a `{{` `}}` statement returning PHP code
     *
     * @phpstan-param mvc_volt_node $statement
     *
     * @throws Exception
     * @param array $statement
     * @return string
     */
    public function compileEcho(array $statement): string
    {
    }

    /**
     * Compiles a "elseif" statement returning PHP code
     *
     * @phpstan-param mvc_volt_node $statement
     *
     * @throws Exception
     * @param array $statement
     * @return string
     */
    public function compileElseIf(array $statement): string
    {
    }

    /**
     * Compiles a template into a file forcing the destination path
     *
     * ```php
     * $compiler->compileFile(
     *     "views/layouts/main.volt",
     *     "views/layouts/main.volt.php"
     * );
     * ```
     *
     * @param string $path
     * @param string $compiledPath
     * @param bool $extendsMode *
     * @throws \Phalcon\Mvc\View\Engine\Volt\Exception
     * @return string|array
     *
     * @phpstan-return array<array-key, mixed>|string
     */
    public function compileFile(string $path, string $compiledPath, bool $extendsMode = false)
    {
    }

    /**
     * Compiles a "foreach" intermediate code representation into plain PHP code
     *
     * @param array $statement
     * @param bool $extendsMode *
     * @return string
     *
     * @phpstan-param mvc_volt_node $statement
     */
    public function compileForeach(array $statement, bool $extendsMode = false): string
    {
    }

    /**
     * Generates a 'forelse' PHP code
     *
     * @return string
     */
    public function compileForElse(): string
    {
    }

    /**
     * Compiles a 'if' statement returning PHP code
     *
     * @param array $statement
     * @param bool $extendsMode *
     * @throws \Phalcon\Mvc\View\Engine\Volt\Exception
     * @return string
     *
     * @phpstan-param mvc_volt_node $statement
     */
    public function compileIf(array $statement, bool $extendsMode = false): string
    {
    }

    /**
     * Compiles a 'include' statement returning PHP code
     *
     * @param array $statement *
     * @throws \Phalcon\Mvc\View\Engine\Volt\Exception
     * @return string
     *
     * @phpstan-param mvc_volt_node $statement
     */
    public function compileInclude(array $statement): string
    {
    }

    /**
     * Compiles macros
     *
     * @phpstan-param mvc_volt_node $statement
     *
     * @throws Exception
     * @param array $statement
     * @param bool $extendsMode
     * @return string
     */
    public function compileMacro(array $statement, bool $extendsMode): string
    {
    }

    /**
     * Compiles a "return" statement returning PHP code
     *
     * @phpstan-param mvc_volt_node $statement
     *
     * @throws Exception
     * @param array $statement
     * @return string
     */
    public function compileReturn(array $statement): string
    {
    }

    /**
     * Compiles a "set" statement returning PHP code. The method accepts an
     * array produced by the Volt parser and creates the `set` statement in PHP.
     * This method is not particularly useful in development, since it requires
     * advanced knowledge of the Volt parser.
     *
     * ```php
     * <?php
     *
     * use Phalcon\Mvc\View\Engine\Volt\Compiler;
     *
     * $compiler = new Compiler();
     *
     * // {% set a = ['first': 1] %}
     * $source = [
     *     "type" => 306,
     *     "assignments" => [
     *         [
     *             "variable" => [
     *                 "type" => 265,
     *                 "value" => "a",
     *                 "file" => "eval code",
     *                 "line" => 1
     *             ],
     *             "op" => 61,
     *             "expr" => [
     *                 "type" => 360,
     *                 "left" => [
     *                     [
     *                         "expr" => [
     *                             "type" => 258,
     *                             "value" => "1",
     *                             "file" => "eval code",
     *                             "line" => 1
     *                         ],
     *                         "name" => "first",
     *                         "file" => "eval code",
     *                         "line" => 1
     *                     ]
     *                 ],
     *                 "file" => "eval code",
     *                 "line" => 1
     *             ],
     *             "file" => "eval code",
     *             "line" => 1
     *         ]
     *     ]
     * ];
     *
     * echo $compiler->compileSet($source);
     * // <?php $a = ['first' => 1]; ?>";
     * ```
     *
     * @phpstan-param mvc_volt_node $statement
     *
     * @throws Exception
     * @param array $statement
     * @return string
     */
    public function compileSet(array $statement): string
    {
    }

    /**
     * Compiles a template into a string
     *
     * ```php
     * echo $compiler->compileString('{{ "hello world" }}');
     * ```
     *
     * @throws Exception
     * @param string $viewCode
     * @param bool $extendsMode
     * @return string
     */
    public function compileString(string $viewCode, bool $extendsMode = false): string
    {
    }

    /**
     * Compiles a 'switch' statement returning PHP code
     *
     * @phpstan-param mvc_volt_node $statement
     *
     * @throws Exception
     * @param array $statement
     * @param bool $extendsMode
     * @return string
     */
    public function compileSwitch(array $statement, bool $extendsMode = false): string
    {
    }

    /**
     * Resolves an expression node in an AST volt tree
     *
     * @phpstan-param mvc_volt_node $expr
     *
     * @throws Exception
     * @param array $expr
     * @param bool $doubleQuotes
     * @return string
     */
    final public function expression(array $expr, bool $doubleQuotes = false): string
    {
    }

    /**
     * Fires an event to registered extensions
     *
     * @phpstan-param array<array-key, mixed> $arguments
     *
     * @return mixed
     * @param string $name
     * @param array $arguments
     */
    final public function fireExtensionEvent(string $name, array $arguments = [])
    {
    }

    /**
     * Resolves function intermediate code into PHP function calls
     *
     * @phpstan-param mvc_volt_node $expr
     *
     * @throws Exception
     * @param array $expr
     * @param bool $doubleQuotes
     * @return string
     */
    public function functionCall(array $expr, bool $doubleQuotes = false): string
    {
    }

    /**
     * Returns the path to the last compiled template
     *
     * @return string
     */
    public function getCompiledTemplatePath(): string
    {
    }

    /**
     * Returns the internal dependency injector
     *
     * @return DiInterface
     */
    public function getDI(): DiInterface
    {
    }

    /**
     * Returns the list of extensions registered in Volt
     *
     * @phpstan-return list<object>
     * @return array
     */
    public function getExtensions(): array
    {
    }

    /**
     * Register the user registered filters
     *
     * @phpstan-return array<string, mixed>
     * @return array
     */
    public function getFilters(): array
    {
    }

    /**
     * Register the user registered functions
     *
     * @phpstan-return array<string, mixed>
     * @return array
     */
    public function getFunctions(): array
    {
    }

    /**
     * Returns a compiler's option
     *
     * @param string $option
     * @return string|null
     */
    public function getOption(string $option): string|null
    {
    }

    /**
     * Returns the compiler options
     *
     * @phpstan-return array<string, mixed>
     * @return array
     */
    public function getOptions(): array
    {
    }

    /**
     * Returns the path that is currently being compiled
     *
     * @return string
     */
    public function getTemplatePath(): string
    {
    }

    /**
     * Return a unique prefix to be used as prefix for compiled variables and
     * contexts
     *
     * @return string
     */
    public function getUniquePrefix(): string
    {
    }

    /**
     * Parses a Volt template returning its intermediate representation
     *
     * ```php
     * print_r(
     *     $compiler->parse("{{ 3 + 2 }}")
     * );
     * ```
     *
     * @phpstan-return mvc_volt_node
     * @param string $viewCode
     * @return array
     */
    public function parse(string $viewCode): array
    {
    }

    /**
     * Resolves filter intermediate code into a valid PHP expression
     *
     * @phpstan-param mvc_volt_node $test
     *
     * @throws Exception
     * @param array $test
     * @param string $left
     * @return string
     */
    public function resolveTest(array $test, string $left): string
    {
    }

    /**
     * Sets the dependency injector
     *
     * @param \Phalcon\Di\DiInterface $container
     * @return void
     */
    public function setDI(\Phalcon\Di\DiInterface $container): void
    {
    }

    /**
     * Sets a single compiler option
     *
     * @param mixed $value
     * @param string $option
     * @return static
     */
    public function setOption(string $option, $value): static
    {
    }

    /**
     * Sets the compiler options
     *
     * @phpstan-param array<string, mixed> $options
     * @param array $options
     * @return static
     */
    public function setOptions(array $options): static
    {
    }

    /**
     * Set a unique prefix to be used as prefix for compiled variables
     *
     * @param string $prefix
     * @return static
     */
    public function setUniquePrefix(string $prefix): static
    {
    }

    /**
     * Compiles a Volt source code returning a PHP plain version
     *
     * @phpstan-return array<array-key, mixed>|string
     * @param string $viewCode
     * @param bool $extendsMode
     * @return array|string
     */
    protected function compileSource(string $viewCode, bool $extendsMode = false): string|array
    {
    }

    /**
     * Gets the final path with VIEW
     *
     * @return string
     * @param string $path
     */
    protected function getFinalPath(string $path)
    {
    }

    /**
     * Resolves filter intermediate code into PHP function calls
     *
     * @phpstan-param mvc_volt_node $filter
     *
     * @throws Exception
     * @param array $filter
     * @param string $left
     * @return string
     */
    final protected function resolveFilter(array $filter, string $left): string
    {
    }

    /**
     * Traverses a statement list compiling each of its nodes
     *
     * @phpstan-param mvc_volt_node $statements
     * @phpstan-return string
     * @param array $statements
     * @param bool $extendsMode
     * @return string
     */
    final protected function statementList(array $statements, bool $extendsMode = false): string
    {
    }

    /**
     * Compiles a block of statements
     *
     * @param array $statements
     * @return string|array
     */
    final protected function statementListOrExtends($statements)
    {
    }

    /**
     * Checks whether a path is absolute (Unix root, Windows UNC or drive)
     *
     * @param string $path
     * @return bool
     */
    private function isAbsolutePath(string $path): bool
    {
    }

    /**
     * @phpstan-param mvc_volt_node $expression
     * @param array $expression
     * @return bool
     */
    private function isTagFactory(array $expression): bool
    {
    }
}
