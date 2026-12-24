<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * ページネーションを確認できる件数を、毎回同じ内容で作る。
     */
    public function run(): void
    {
        if (Product::query()->exists()) {
            return;
        }

        Product::factory()
            ->count(30)
            ->sequence(fn (Sequence $sequence): array => [
                'name' => sprintf('学習用商品 %02d', $sequence->index + 1),
                'description' => null,
                'price' => ($sequence->index + 1) * 100,
            ])
            ->create();
    }
}
