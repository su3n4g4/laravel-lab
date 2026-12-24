# 実験: 依存の解決

機能ID: DI-01〜DI-04、FACADE-01

## 実験目的

コンテナが依存を見つけて渡す方法と、FacadeとDIの違いを確認する。

## 前提条件

`make up` が成功している。

## 実行前に予測すること

- どこにも登録していないクラスを、コンテナは生成できるか。Interfaceはどうか
- コンストラクタとメソッドで同じ型を受け取ると、同じインスタンスになるか
- `bind` で登録したサービスを、Facade経由で2回使うとどうなるか

## 実行方法

```bash
curl -s http://localhost:8080/api/lab/di      | python3 -m json.tool --no-ensure-ascii
curl -s http://localhost:8080/api/lab/binding | python3 -m json.tool --no-ensure-ascii
curl -s http://localhost:8080/api/lab/facade  | python3 -m json.tool --no-ensure-ascii
```

## 確認するログ

`docker compose logs --tail=20 app`。`/api/lab/di` では、LevelThree、LevelTwo、LevelOneの順に生成される。

## 確認するDB・Redisのデータ

なし。

## 期待結果

- `di`: 登録がなくても3段階の依存が解決される。コンストラクタとメソッドでは別のインスタンスになる
- `di`: `string $apiKey` を持つクラスは解決できない
- `binding`: `Greeter` は `JapaneseGreeter` になる。登録のないInterfaceは例外になる
- `facade`: singletonでは3つのUUIDが一致する。bindではFacadeの2回だけが一致する

## 条件を変更した場合の挙動

`.env` に `LAB_GREETER=en` を書くと、Controllerを変えずに `EnglishGreeter` に切り替わる(行がなければ追加する)。

## 元の状態への戻し方

`.env` の `LAB_GREETER` を `ja` に戻す。

## 考察用の質問

1. `BindingController` は、どの実装が使われるかを知っているか。それはなぜ利点になるか
2. 具体クラスを直接受け取る場合とInterfaceを受け取る場合を、どう使い分けるか
3. FacadeとDIで、テストの差し替え方法はどう違うか(`tests/Feature/Lab/ContainerTest.php`)
