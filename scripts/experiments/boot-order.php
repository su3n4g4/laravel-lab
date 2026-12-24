<?php

/*
 * 実験: public/index.php と同じ手順でLaravelを起動し、各段階が実行された順序を表示する。
 *
 *   docker compose exec app php scripts/experiments/boot-order.php
 *
 * Laravel本体は変更せず、本体が発行するイベントとコールバックだけを使う。
 * 説明は docs/experiments/boot-order.md を参照。
 */

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Events\Terminating;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Http\Request;
use Illuminate\Routing\Events\RouteMatched;

$step = 0;
$say = function (string $message) use (&$step): void {
    printf("%2d. %s\n", ++$step, $message);
};
$root = dirname(__DIR__, 2);

// ---- public/index.php と同じ処理 ----
require $root.'/vendor/autoload.php';
$say('Composerのオートローダーを登録');

$app = require $root.'/bootstrap/app.php';
$say('bootstrap/app.php がApplicationを返した');

$state = fn (): string => sprintf(
    '読み込み済みProvider=%d, configあり=%s, 起動完了=%s',
    count($app->getLoadedProviders()),
    $app->bound('config') ? 'はい' : 'いいえ',
    $app->isBooted() ? 'はい' : 'いいえ',
);
echo '    ', $state(), "\n";

// ---- 観察のための登録(index.phpにはない) ----
$app['events']->listen('bootstrapped: *', function (string $event) use ($say, $state): void {
    $say('Bootstrapper完了: '.class_basename(substr($event, strlen('bootstrapped: '))));
    echo '    ', $state(), "\n";
});
$app->registered(fn () => $say('全Providerのregisterが完了(registeredコールバック)'));
$app->booting(fn () => $say('bootの開始(bootingコールバック)'));
$app->booted(fn () => $say('全Providerのbootが完了(bootedコールバック)'));
$app['events']->listen(RouteMatched::class, fn (RouteMatched $e) => $say('ルートが決定: '.$e->route->uri()));
$app['events']->listen(RequestHandled::class, fn () => $say('レスポンスが完成(RequestHandled)'));
$app['events']->listen(Terminating::class, fn () => $say('終了処理の開始(Terminating)'));
$app->terminating(fn () => $say('Applicationのterminatingコールバック'));

// ---- Application::handleRequest() と同じ処理 ----
$kernel = $app->make(Kernel::class);
$say('HTTP Kernelを生成');

$request = Request::create('/api/lab/config');
$response = $kernel->handle($request);
$say('Kernel::handle() が応答を返した: HTTP '.$response->getStatusCode());

// index.phpではここでsend()し、クライアントへ送信する。
$kernel->terminate($request, $response);
$say('Kernel::terminate() が完了');
