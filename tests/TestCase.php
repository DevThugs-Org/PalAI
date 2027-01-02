<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $sqlite = config('database.default') === 'sqlite'
            && config('database.connections.sqlite.database') === ':memory:'
            && ! config('database.connections.sqlite.url');

        $socket = config('database.connections.mysql.unix_socket');
        $mysql = config('database.default') === 'mysql'
            && ! config('database.connections.mysql.url')
            && config('database.connections.mysql.database') === 'palai_auth_test'
            && config('database.connections.mysql.username') === 'auth_runner'
            && preg_match('~^/tmp/pal-mysql-[a-zA-Z0-9]+/mysql[.]sock$~D', (string) $socket)
            && realpath($socket) === $socket;

        if (! $app->environment('testing') || (! $sqlite && ! $mysql)) {
            throw new \LogicException('Tests require isolated storage.');
        }
        if ($mysql) {
            $actual = $app['db']->selectOne('SELECT DATABASE() AS db, @@datadir AS dir');
            if ($actual->db !== 'palai_auth_test' || $actual->dir !== dirname($socket).'/data/') {
                throw new \LogicException('Unexpected MySQL test target.');
            }
        }

        return $app;
    }
}
