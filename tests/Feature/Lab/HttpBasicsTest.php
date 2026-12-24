<?php

namespace Tests\Feature\Lab;

use Illuminate\Support\Facades\Exceptions;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class HttpBasicsTest extends TestCase
{
    public function test_全providerのregisterが終わってからbootが始まる(): void
    {
        $timeline = $this->getJson('/api/lab/config')->assertOk()->json('provider_timeline');

        $this->assertSame(['register', 'register', 'boot', 'boot'], array_column($timeline, 'method'));
        $this->assertSame([false], array_values(array_unique(array_column($timeline, 'app_booted'))));
    }

    public function test_middlewareは外側から入り内側から戻る(): void
    {
        $this->getJson('/api/lab/middleware')->assertOk()->assertJsonPath('steps', [
            'outer: 前処理', 'inner: 前処理', 'controller', 'inner: 後処理', 'outer: 後処理',
        ]);
    }

    public function test_middlewareで中断するとcontrollerに到達しない(): void
    {
        $this->getJson('/api/lab/middleware?stop=1')->assertForbidden()->assertJsonPath('steps', [
            'outer: 前処理', 'inner: 前処理', 'inner: 中断', 'outer: 後処理',
        ]);
    }

    #[DataProvider('exceptions')]
    public function test_例外の種類で応答と記録が変わる(string $type, int $status, int $reported): void
    {
        Exceptions::fake();

        $this->getJson("/api/lab/exception?type=$type")->assertStatus($status);

        Exceptions::assertReportedCount($reported);
    }

    public static function exceptions(): array
    {
        return [
            '捕捉されない例外' => ['unhandled', 500, 1],
            'HTTP例外は記録されない' => ['http', 404, 0],
            '自分で応答を作る例外' => ['self-rendering', 409, 1],
            '解決の失敗' => ['binding', 500, 1],
            'reportして継続' => ['reported', 200, 1],
        ];
    }

    public function test_debugが無効なら例外の詳細を返さない(): void
    {
        Exceptions::fake([RuntimeException::class]);
        config(['app.debug' => false]);

        $this->getJson('/api/lab/exception?type=unhandled')
            ->assertInternalServerError()
            ->assertExactJson(['message' => 'Server Error']);
    }
}
