<?php

namespace Bow\Tests\Support;

use Bow\Support\Env;
use ErrorException;
use PHPUnit\Framework\TestCase;

class EnvFileTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/bow_env_' . uniqid();
        mkdir($this->dir);
        Env::reset();
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/{,.}*', GLOB_BRACE) as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        rmdir($this->dir);

        // Leave the shared stub environment loaded for the other test classes
        Env::reset();
        Env::configure(__DIR__ . '/../Config/stubs/env.json');
    }

    private function load(): Env
    {
        Env::configure([$this->dir . '/.env.json', $this->dir . '/.env']);

        return Env::getInstance();
    }

    public function test_no_env_file_gives_an_empty_loaded_environment()
    {
        $env = $this->load();

        $this->assertTrue($env->isLoaded());
        $this->assertSame([], $env->all());
    }

    public function test_an_empty_env_json_gives_an_empty_environment()
    {
        file_put_contents($this->dir . '/.env.json', "  \n");

        $this->assertSame([], $this->load()->all());
    }

    public function test_loads_a_dotenv_file()
    {
        file_put_contents($this->dir . '/.env', implode("\n", [
            '# a comment',
            '',
            'BOW_ENV_TEST_NAME=Bow App',
            'export BOW_ENV_TEST_EXPORTED=yes',
            'BOW_ENV_TEST_DOUBLE="hello # not a comment"',
            "BOW_ENV_TEST_SINGLE='raw \\n value'",
            'BOW_ENV_TEST_INLINE=value # trailing comment',
            'BOW_ENV_TEST_EMPTY=',
            'BOW_ENV_TEST_PORT=8000',
            'BOW_ENV_TEST_DEBUG=true',
            'BOW_ENV_TEST_URL=http://${BOW_ENV_TEST_NAME}',
        ]));

        $env = $this->load();

        $this->assertSame('Bow App', $env->get('BOW_ENV_TEST_NAME'));
        $this->assertSame('yes', $env->get('BOW_ENV_TEST_EXPORTED'));
        $this->assertSame('hello # not a comment', $env->get('BOW_ENV_TEST_DOUBLE'));
        $this->assertSame('raw \\n value', $env->get('BOW_ENV_TEST_SINGLE'));
        $this->assertSame('value', $env->get('BOW_ENV_TEST_INLINE'));
        $this->assertSame('', $env->get('BOW_ENV_TEST_EMPTY'));
        $this->assertSame(8000, $env->get('BOW_ENV_TEST_PORT'));
        $this->assertTrue($env->get('BOW_ENV_TEST_DEBUG'));
        $this->assertSame('http://Bow App', $env->get('BOW_ENV_TEST_URL'));
    }

    public function test_loads_both_files_and_env_json_wins_on_conflicts()
    {
        file_put_contents($this->dir . '/.env.json', json_encode([
            'BOW_ENV_TEST_SHARED' => 'from json',
            'BOW_ENV_TEST_JSON_ONLY' => 'json',
        ]));
        file_put_contents($this->dir . '/.env', "BOW_ENV_TEST_SHARED=from dotenv\nBOW_ENV_TEST_DOTENV_ONLY=dotenv\n");

        $env = $this->load();

        $this->assertSame('from json', $env->get('BOW_ENV_TEST_SHARED'));
        $this->assertSame('json', $env->get('BOW_ENV_TEST_JSON_ONLY'));
        $this->assertSame('dotenv', $env->get('BOW_ENV_TEST_DOTENV_ONLY'));
    }

    public function test_boot_requires_an_app_key()
    {
        // A second Loader next to the shared singleton, pointed at the empty dir
        $reflection = new \ReflectionClass(\Bow\Testing\KernelTesting::class);
        $loader = $reflection->newInstanceWithoutConstructor();
        $reflection->getConstructor()->invoke($loader, $this->dir);

        // A real environment variable counts too: clear the one the shared
        // stub env exported (tearDown loads it again)
        putenv('APP_KEY');

        $this->expectException(\Bow\Application\Exception\ApplicationException::class);
        $this->expectExceptionMessage('php bow generate:key');

        $loader->boot();
    }

    public function test_a_malformed_env_json_is_reported()
    {
        file_put_contents($this->dir . '/.env.json', '{"BOW_ENV_TEST_BROKEN": ');

        $this->expectException(ErrorException::class);
        $this->expectExceptionMessage('.env.json');

        $this->load();
    }
}
