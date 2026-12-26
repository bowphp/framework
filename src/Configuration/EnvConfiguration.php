<?php

declare(strict_types=1);

namespace Bow\Configuration;

use Bow\Support\Env;

class EnvConfiguration extends Configuration
{
    /**
     * @inheritdoc
     */
    public function create(Loader $config): void
    {
        // .env.json is the default format; a plain .env works too. Both are
        // optional, and .env.json wins when a key is in both.
        Env::configure([$config->getPath('.env.json'), $config->getPath('.env')]);

        $event = Env::getInstance();

        $this->container->instance('env', $event);
    }

    /**
     * @inheritdoc
     */
    public function run(): void
    {
        //
    }
}
