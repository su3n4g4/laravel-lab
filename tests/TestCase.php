<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * 設定キャッシュが残っていると、phpunit.xmlの指定が無視されて開発用DBに接続する。
     * RefreshDatabaseが開発用データを消す前に、ここで止める。
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $database = $app['config']->get('database.connections.mysql.database');

        if (! $app->environment('testing') || $database !== 'laravel_lab_test') {
            throw new RuntimeException('テスト用の設定ではありません。php artisan config:clear を実行してください。');
        }

        return $app;
    }
}
