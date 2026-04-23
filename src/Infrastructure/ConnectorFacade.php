<?php

declare(strict_types = 1);

namespace Raketa\BackendTestTask\Infrastructure;

use Redis;

class ConnectorFacade
{
    protected Connector $connector;

    public function __construct(private RedisConnectionConfig $config)
    {
    }

    protected function build(): void
    {
        $redis = new Redis();

        try {
            $connected = $redis->connect($this->config->host, $this->config->port);
            if (! $connected) {
                throw new ConnectorException('Redis connect failed');
            }

            if ($this->config->password !== null && $this->config->password !== '') {
                if (! $redis->auth($this->config->password)) {
                    throw new ConnectorException('Redis auth failed');
                }
            }

            if ($this->config->dbindex !== null && ! $redis->select($this->config->dbindex)) {
                throw new ConnectorException('Redis select db failed');
            }

            if ($redis->ping() === false) {
                throw new ConnectorException('Redis ping failed');
            }

            $this->connector = new Connector($redis);
        } catch (\Throwable $e) {
            throw new ConnectorException('Redis bootstrap failed', (int)$e->getCode(), $e);
        }
    }
}
