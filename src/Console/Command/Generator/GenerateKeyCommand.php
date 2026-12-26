<?php

declare(strict_types=1);

namespace Bow\Console\Command\Generator;

use Bow\Console\AbstractCommand;
use Bow\Console\Color;
use Bow\Console\Exception\ConsoleException;
use JsonException;

class GenerateKeyCommand extends AbstractCommand
{
    /**
     * Generate the application key and write it as APP_KEY
     *
     * The key goes in .env.json when it exists, else in .env when it exists,
     * else in a new .env.json: the default format. Runs before the
     * application boots, since booting requires the key.
     *
     * @return void
     * @throws ConsoleException
     */
    public function run(): void
    {
        $key = base64_encode(random_bytes(32));

        $base = $this->setting->getBaseDirectory();
        $json_file = $base . DIRECTORY_SEPARATOR . '.env.json';
        $dotenv_file = $base . DIRECTORY_SEPARATOR . '.env';

        if (!is_file($json_file) && is_file($dotenv_file)) {
            $this->writeDotenv($dotenv_file, $key);
            $env_file = $dotenv_file;
        } else {
            $this->writeJson($json_file, $key);
            $env_file = $json_file;
        }

        echo sprintf("Application key written to %s => %s\n", basename($env_file), Color::green($key));
    }

    /**
     * Set APP_KEY in a JSON environment file, creating it when missing
     *
     * @param  string $filename
     * @param  string $key
     * @return void
     * @throws ConsoleException
     */
    private function writeJson(string $filename, string $key): void
    {
        $contents = is_file($filename) ? file_get_contents($filename) : '';

        if (trim($contents) === '') {
            $contents = '{}';
        }

        try {
            $envs = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new ConsoleException(
                sprintf('Check %s json syntax: %s', basename($filename), $exception->getMessage())
            );
        }

        if (!is_array($envs)) {
            throw new ConsoleException(sprintf('%s must hold a JSON object', basename($filename)));
        }

        // Replace in place to keep the file's formatting, else add the key
        if (array_key_exists('APP_KEY', $envs)) {
            $contents = preg_replace_callback(
                '@"APP_KEY"\s*:\s*(?:"(?:[^"\\\\]|\\\\.)*"|null)@',
                fn () => '"APP_KEY": ' . json_encode($key),
                $contents,
                1
            );
        } else {
            $contents = json_encode(
                ['APP_KEY' => $key] + $envs,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
            ) . "\n";
        }

        file_put_contents($filename, $contents);
    }

    /**
     * Set APP_KEY in a dotenv file
     *
     * @param  string $filename
     * @param  string $key
     * @return void
     */
    private function writeDotenv(string $filename, string $key): void
    {
        $contents = file_get_contents($filename);
        $line = 'APP_KEY=' . $key;

        $replaced = preg_replace_callback(
            '/^[ \t]*(?:export[ \t]+)?APP_KEY[ \t]*=.*$/m',
            fn () => $line,
            $contents,
            1,
            $count
        );

        if ($count === 0) {
            $replaced = $contents === '' || str_ends_with($contents, "\n") ? $contents : $contents . "\n";
            $replaced .= $line . "\n";
        }

        file_put_contents($filename, $replaced);
    }
}
