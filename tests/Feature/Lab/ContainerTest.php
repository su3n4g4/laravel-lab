<?php

namespace Tests\Feature\Lab;

use App\Lab\Contracts\Greeter;
use App\Lab\Facades\SingletonServiceFacade;
use App\Lab\Greeters\EnglishGreeter;
use App\Lab\Providers\LabServiceProvider;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Application;
use Tests\TestCase;

class ContainerTest extends TestCase
{
    public function test_登録していない具体クラスが多段階で解決される(): void
    {
        $data = $this->getJson('/api/lab/di')->assertOk()->json();

        $this->assertFalse($data['registered_in_container']);
        $this->assertCount(3, array_unique($data['constructor_injection']));
        // 登録していないクラスは共有されないため、受け取るたびに別のインスタンスになる。
        $this->assertNotSame($data['constructor_injection']['level_one'], $data['method_injection']['level_one']);
        $this->assertSame('明示的に渡した値', $data['container_call']['label']);
        $this->assertStringContainsString('Unresolvable dependency', $data['unresolvable']);
    }

    public function test_interfaceは登録した実装に解決される(): void
    {
        $this->getJson('/api/lab/binding')->assertOk()
            ->assertJsonPath('result', 'こんにちは、Laravelさん')
            ->assertJsonPath('unbound_interface.message', 'Target [App\Lab\Contracts\UnboundContract] is not instantiable.');

        config(['lab.greeter' => 'en']);

        $this->getJson('/api/lab/binding')->assertOk()
            ->assertJsonPath('resolved_class', EnglishGreeter::class)
            ->assertJsonPath('result', 'Hello, Laravel');
    }

    public function test_登録方法ごとに共有される範囲が異なる(): void
    {
        $services = $this->getJson('/api/lab/lifetime')->assertOk()->json('services');

        $shared = array_map(fn (array $s) => [$s['same_in_request'], $s['same_after_forget_scoped']], $services);

        $this->assertSame([
            'bind' => [false, false],
            'singleton' => [true, true],
            'scoped' => [true, false],
            'instance' => [true, true],
        ], $shared);
    }

    public function test_facadeは最初に解決したインスタンスを使い続ける(): void
    {
        $data = $this->getJson('/api/lab/facade')->assertOk()->json();

        $this->assertCount(1, array_unique($data['singleton']));
        $this->assertSame($data['bind']['facade_first'], $data['bind']['facade_second']);
        $this->assertCount(3, array_unique($data['bind']));
        $this->assertTrue($data['laravel_config']['same_instance_as_di']);
    }

    public function test_diとfacadeはどちらも差し替えられる(): void
    {
        $this->mock(Greeter::class)->shouldReceive('greet')->once()->andReturn('差し替えた応答');
        $this->getJson('/api/lab/binding')->assertJsonPath('result', '差し替えた応答');

        SingletonServiceFacade::shouldReceive('ping')->once()->andReturn('pong');
        $this->assertSame('pong', SingletonServiceFacade::ping());
    }

    public function test_本番環境では実験機能を登録しない(): void
    {
        foreach (['local' => true, 'testing' => true, 'staging' => false, 'production' => false] as $env => $registered) {
            $app = new Application($this->app->basePath());
            $app->instance('config', $this->app['config']);
            $app->detectEnvironment(fn () => $env);

            (new AppServiceProvider($app))->register();

            $this->assertSame($registered, $app->getProvider(LabServiceProvider::class) !== null, $env);
        }
    }
}
