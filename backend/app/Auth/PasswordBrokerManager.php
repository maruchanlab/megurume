<?php

namespace App\Auth;

use Illuminate\Auth\Passwords\PasswordBrokerManager as LaravelPasswordBrokerManager;
use Illuminate\Auth\Passwords\TokenRepositoryInterface;

class PasswordBrokerManager extends LaravelPasswordBrokerManager
{
    protected function createTokenRepository(array $config): TokenRepositoryInterface
    {
        if (empty($config['without_expiry'])) {
            return parent::createTokenRepository($config);
        }

        $key = $this->app['config']['app.key'];
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7));
        }

        return new PersistentPasswordResetTokenRepository(
            $this->app['db']->connection($config['connection'] ?? null),
            $this->app['hash'],
            $config['table'],
            $key,
            throttle: $config['throttle'] ?? 0,
        );
    }
}
