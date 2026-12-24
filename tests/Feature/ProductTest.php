<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_一覧は新しい順にページ分割される(): void
    {
        $products = Product::factory()->count(5)->create();

        $this->getJson('/api/products?per_page=2&page=2')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$products[2]->id, $products[1]->id])
            ->assertJsonPath('meta.total', 5)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonPath('links.next', url('/api/products?per_page=2&page=3'));
    }

    public function test_一覧の件数の指定を検証する(): void
    {
        $this->getJson('/api/products?per_page=101')->assertUnprocessable()->assertJsonValidationErrors('per_page');
    }

    public function test_1件を取得できる(): void
    {
        $product = Product::factory()->create(['price' => 1200]);

        $this->getJson("/api/products/{$product->id}")
            ->assertOk()
            ->assertExactJson(['data' => [
                'id' => $product->id,
                'name' => $product->name,
                'description' => $product->description,
                'price' => 1200,
                'created_at' => $product->created_at->toJSON(),
                'updated_at' => $product->updated_at->toJSON(),
            ]]);
    }

    public function test_登録すると201を返す(): void
    {
        $this->postJson('/api/products', ['name' => 'コーヒー豆', 'description' => '', 'price' => 1500, 'id' => 999])
            ->assertCreated()
            ->assertJsonPath('data.name', 'コーヒー豆')
            // 空文字列は、ConvertEmptyStringsToNullがnullに変える。
            ->assertJsonPath('data.description', null);

        // ルールにない項目(id)は無視される。
        $this->assertDatabaseMissing('products', ['id' => 999]);
        $this->assertDatabaseHas('products', ['name' => 'コーヒー豆', 'price' => 1500]);
    }

    #[DataProvider('invalidProducts')]
    public function test_不正な値では登録できない(array $input, array $errors): void
    {
        $this->postJson('/api/products', $input)->assertUnprocessable()->assertJsonValidationErrors($errors);

        $this->assertDatabaseCount('products', 0);
    }

    public static function invalidProducts(): array
    {
        return [
            '必須項目がない' => [[], ['name', 'price']],
            '空白だけの名前' => [['name' => '   ', 'price' => 100], ['name']],
            '長すぎる名前' => [['name' => str_repeat('あ', 101), 'price' => 100], ['name']],
            '負の価格' => [['name' => 'A', 'price' => -1], ['price']],
            '小数の価格' => [['name' => 'A', 'price' => 1.5], ['price']],
            '大きすぎる価格' => [['name' => 'A', 'price' => 10000000], ['price']],
        ];
    }

    public function test_送った項目だけを更新する(): void
    {
        $product = Product::factory()->create(['name' => '変更前', 'price' => 100]);

        $this->patchJson("/api/products/{$product->id}", ['price' => 200])
            ->assertOk()
            ->assertJsonPath('data.name', '変更前')
            ->assertJsonPath('data.price', 200);

        $this->patchJson("/api/products/{$product->id}", ['name' => null])->assertUnprocessable();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => '変更前', 'price' => 200]);
    }

    public function test_削除すると204を返す(): void
    {
        $product = Product::factory()->create();

        $this->deleteJson("/api/products/{$product->id}")->assertNoContent();
        $this->getJson("/api/products/{$product->id}")->assertNotFound();
    }

    public function test_存在しない商品では内部のクラス名を出さずに404を返す(): void
    {
        $this->getJson('/api/products/999')
            ->assertNotFound()
            ->assertExactJson(['message' => '対象のデータが見つかりません。']);
    }

    public function test_数値で始まる文字列を_idとして扱わない(): void
    {
        $product = Product::factory()->create();

        $this->getJson("/api/products/{$product->id}abc")->assertNotFound();
    }

    public function test_検証より先に対象の存在を確認する(): void
    {
        // 本文も不正だが、Route Model Bindingが先に実行されるため422ではなく404になる。
        $this->patchJson('/api/products/999', ['price' => -1])->assertNotFound();
    }
}
