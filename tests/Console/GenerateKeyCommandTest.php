<?php

namespace Bow\Tests\Console;

use Bow\Console\Argument;
use Bow\Console\Command\Generator\GenerateKeyCommand;
use Bow\Console\Setting;
use PHPUnit\Framework\TestCase;

class GenerateKeyCommandTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/bow_key_' . uniqid();
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/{,.}*', GLOB_BRACE) as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        rmdir($this->dir);
    }

    private function generate(): string
    {
        ob_start();
        (new GenerateKeyCommand(new Setting($this->dir), new Argument()))->run();

        return (string) ob_get_clean();
    }

    public function test_creates_an_env_json_when_no_env_file_exists()
    {
        $this->generate();

        $env = json_decode(file_get_contents($this->dir . '/.env.json'), true);

        $this->assertIsArray($env);
        $this->assertNotEmpty($env['APP_KEY']);
        $this->assertFileDoesNotExist($this->dir . '/.env');
    }

    public function test_replaces_the_key_in_an_existing_env_json_and_keeps_the_rest()
    {
        file_put_contents($this->dir . '/.env.json', "{\n    \"APP_NAME\": \"Bow\",\n    \"APP_KEY\": \"\"\n}\n");

        $this->generate();

        $env = json_decode(file_get_contents($this->dir . '/.env.json'), true);

        $this->assertSame('Bow', $env['APP_NAME']);
        $this->assertNotEmpty($env['APP_KEY']);
    }

    public function test_adds_the_key_to_an_env_json_without_one()
    {
        file_put_contents($this->dir . '/.env.json', '{"APP_NAME": "Bow"}');

        $this->generate();

        $env = json_decode(file_get_contents($this->dir . '/.env.json'), true);

        $this->assertSame('Bow', $env['APP_NAME']);
        $this->assertNotEmpty($env['APP_KEY']);
    }

    public function test_writes_into_a_dotenv_file_when_it_is_the_only_one()
    {
        file_put_contents($this->dir . '/.env', "APP_NAME=Bow\nAPP_KEY=old\n");

        $this->generate();

        $contents = file_get_contents($this->dir . '/.env');

        $this->assertFileDoesNotExist($this->dir . '/.env.json');
        $this->assertStringContainsString("APP_NAME=Bow\n", $contents);
        $this->assertMatchesRegularExpression('/^APP_KEY=(?!old$)\S+$/m', $contents);
        $this->assertSame(1, preg_match_all('/^APP_KEY=/m', $contents));
    }

    public function test_appends_the_key_to_a_dotenv_file_without_one()
    {
        file_put_contents($this->dir . '/.env', 'APP_NAME=Bow');

        $this->generate();

        $this->assertMatchesRegularExpression("/^APP_NAME=Bow\nAPP_KEY=\S+\n$/", file_get_contents($this->dir . '/.env'));
    }
}
