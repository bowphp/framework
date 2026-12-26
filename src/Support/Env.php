<?php

declare(strict_types=1);

namespace Bow\Support;

use ErrorException;
use JsonException;

/**
 * Class Env
 *
 * @package Bow\Support
 * @method static bool  isLoaded()
 * @method static mixed get(string $key, mixed $default = null)
 * @method static bool  set(string $key, mixed $value)
 * @method static array all()
 */
class Env
{
    /**
     * The env collection
     *
     * @var bool
     */
    private static bool $loaded = false;

    /**
     * The Env instance
     *
     * @var ?Env
     */
    private static ?Env $instance = null;

    /**
     * The static envs
     *
     * @var array
     */
    private array $envs = [];

    /**
     * Env constructor.
     *
     * Every file is optional: a missing or empty file adds nothing. A `.json`
     * file holds a JSON object, any other file `KEY=VALUE` lines (dotenv).
     * When a key appears in several files, the first file wins.
     *
     * @param  string|array|null $filenames
     * @throws ErrorException
     */
    public function __construct(string|array|null $filenames = null)
    {
        if ($this->isLoaded()) {
            return;
        }

        $this->envs = [];

        foreach (array_reverse((array) $filenames) as $filename) {
            $this->envs = array_replace($this->envs, $this->parseFile($filename));
        }

        $this->envs = $this->bindVariables($this->envs);

        foreach ($this->envs as $key => $value) {
            $key = Str::upper(trim($key));
            putenv($key . '=' . json_encode($value));
        }

        static::$loaded = true;
    }

    /**
     * Read one environment file
     *
     * @param  ?string $filename
     * @return array
     * @throws ErrorException
     */
    private function parseFile(?string $filename): array
    {
        if ($filename === null || !is_file($filename)) {
            return [];
        }

        $contents = file_get_contents($filename);

        if (trim($contents) === '') {
            return [];
        }

        if (str_ends_with($filename, '.json')) {
            try {
                $envs = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                throw new ErrorException(sprintf(
                    'Check environment file json syntax (%s): %s',
                    basename($filename),
                    $exception->getMessage()
                ));
            }

            if (!is_array($envs)) {
                throw new ErrorException(
                    sprintf('The environment file %s must hold a JSON object', basename($filename))
                );
            }

            return $envs;
        }

        return $this->parseDotenv($contents);
    }

    /**
     * Parse `KEY=VALUE` lines: blank lines and `#` comments are skipped, an
     * `export ` prefix is allowed, double quotes understand \n, \t, \" and
     * \\, single quotes are literal, and an unquoted value ends at ` #`.
     *
     * @param  string $contents
     * @return array
     */
    private function parseDotenv(string $contents): array
    {
        $envs = [];

        foreach (preg_split('/\R/', $contents) as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (!preg_match('/^(?:export\s+)?([A-Za-z_][A-Za-z0-9_.]*)\s*=\s*(.*)$/', $line, $matches)) {
                continue;
            }

            [, $key, $value] = $matches;

            if (preg_match('/^"((?:[^"\\\\]|\\\\.)*)"/', $value, $quoted)) {
                $value = strtr($quoted[1], ['\\n' => "\n", '\\t' => "\t", '\\"' => '"', '\\\\' => '\\']);
            } elseif (preg_match("/^'([^']*)'/", $value, $quoted)) {
                $value = $quoted[1];
            } else {
                $value = trim(preg_replace('/\s+#.*$/', '', $value));
            }

            $envs[$key] = $value;
        }

        return $envs;
    }

    /**
     * Load the environment files
     *
     * @param  string|array|null $filename One file or a list, first wins
     * @return void
     * @throws
     */
    public static function configure(string|array|null $filename = null): void
    {
        if (static::$instance !== null) {
            return;
        }

        static::$instance = new Env($filename);
    }

    /**
     * Reset the singleton state. Intended for test setup/teardown so a fresh
     * configure() can load a different env file; not meant for production code.
     */
    public static function reset(): void
    {
        static::$instance = null;
        static::$loaded = false;
    }

    /**
     * Check if env is load
     *
     * @return bool
     */
    public function isLoaded(): bool
    {
        return static::$loaded;
    }

    /**
     * Get the Env instance
     *
     * @return Env
     */
    public static function getInstance(): Env
    {
        if (!is_null(static::$instance)) {
            return static::$instance;
        }

        static::$instance = new Env();

        return static::$instance;
    }

    /**
     * Retrieve information from the environment
     *
     * @param  string $key
     * @param  mixed  $default
     * @return mixed
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $key = Str::upper(trim($key));

        $value = $this->envs[$key] ?? getenv($key);

        if ($value === false) {
            return $default;
        }

        if (!is_string($value)) {
            return $value;
        }

        $data = json_decode($value, true, 512);

        return json_last_error() ? $value : $data;
    }

    /**
     * Allows you to modify the information of the environment
     *
     * @param  string $key
     * @param  mixed  $value
     * @return mixed
     */
    public function set(string $key, mixed $value): bool
    {
        $key = Str::upper(trim($key));

        $this->envs[$key] = $value;

        return putenv($key . '=' . $value);
    }

    /**
     * Retrieve all environment information
     *
     * @return array
     */
    public function all(): array
    {
        return $this->envs;
    }

    /**
     * Bind variable
     *
     * @param  array $envs
     * @return array
     */
    private function bindVariables(array $envs): array
    {
        $keys = array_keys($this->envs);

        foreach ($envs as $env_key => $value) {
            foreach ($keys as $key) {
                if ($key == $env_key) {
                    break;
                }
                if (is_array($value)) {
                    $envs[$env_key] = $this->bindVariables($value);
                    break;
                }
                if (is_string($value) && preg_match("/\\$\{\s*$key\s*\}/", $value)) {
                    $envs[$env_key] = str_replace('${' . $key . '}', $this->envs[$key], $value);
                    break;
                }
            }
        }

        return $envs;
    }

    /**
     * Handle dynamic calls to the class methods.
     *
     * @param  string $name
     * @param  array  $arguments
     * @return mixed
     */
    public static function __callStatic($name, $arguments)
    {
        if (method_exists(static::$instance, $name)) {
            return call_user_func_array([static::$instance, $name], $arguments);
        }

        throw new \BadMethodCallException("Method {$name} does not exist.");
    }
}
