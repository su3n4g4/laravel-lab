# Service ContainerとDependency Injection

事実の根拠を **[コード]**(Laravel 13.49.0のソースで確認)、**[実行]**(実行して確認)、**[補足]**(推測・一般知識)で区別する。
Laravel本体のパスは `vendor/laravel/framework/src/Illuminate/` からの相対。

## 1. 目的

オブジェクトを誰が、いつ、何回生成するかを説明できるようにする。

## 2. 解決する課題

クラスが依存先を自分で `new` すると、差し替えやテストが難しく、共有の範囲も散らばる。生成をコンテナに集めるとこれを避けられる。

## 3. 全体構成における位置づけ

Application自身がコンテナ。Controller、Middleware、Provider、Facadeは、どれもコンテナから解決される。

## 4. 構成要素

| 登録方法 | 生成されるとき | 共有される範囲 |
| --- | --- | --- |
| 登録なし(具体クラス) | 解決のたび | 共有しない |
| `bind` | 解決のたび | 共有しない |
| `singleton` | 最初の解決 | Applicationが存在する間 |
| `scoped` | 最初の解決 | `forgetScopedInstances()` まで |
| `instance` | 登録前に自分で生成 | Applicationが存在する間 |

- **コンストラクタインジェクション:** クラスの生成時に依存を渡す
- **メソッドインジェクション:** Controllerのアクション、Providerの `boot`、`app()->call()` の対象で、呼び出しのときに依存を渡す

## 5. 依存関係

実験用の `LevelOne → LevelTwo → LevelThree` はどれも登録していない。コンテナが型をたどり、末端から順に生成する **[実行]**

## 6. 処理フロー

```mermaid
flowchart TD
    A[make] --> B{instancesに<br/>保持しているか}
    B -- はい --> C[保持しているものを返す]
    B -- いいえ --> D{bindingsに<br/>登録があるか}
    D -- Closure --> E[Closureを実行]
    D -- 具体クラス --> F
    D -- なし --> F[Reflectionでコンストラクタを調べる]
    F --> G{newできるか}
    G -- いいえ --> H[BindingResolutionException]
    G -- はい --> I[引数の型ごとにmakeを再帰的に呼ぶ]
    I --> J[new]
    E --> K{共有する登録か}
    J --> K
    K -- はい --> L[instancesに保存して返す]
    K -- いいえ --> M[そのまま返す]
```

型だけでは決まらない `string` などの引数は、既定値か明示的な指定がなければ解決に失敗する **[実行]**

## 7. データの保持場所と生存期間

共有されるインスタンスは、コンテナの `$instances` 配列(PHPプロセスのメモリ)にある。HTTPではApplicationごと破棄されるため、singletonもリクエストをまたがない **[実行]**

**scopedとsingletonの差は、通常のHTTPリクエストでは現れない。** Laravel本体で `forgetScopedInstances()` を呼ぶのは `Queue/QueueServiceProvider.php` だけだった **[コード]**
差が出るのは、1つのApplicationで複数のJobを処理するWorkerになる(Phase 8で検証)。

## 8. 関連する設定ファイル

- `config/lab.php`: `Greeter` の実装の選択(`LAB_GREETER`)

## 9. アプリケーション側の実装

- `app/Lab/Providers/LabServiceProvider.php`: 各方法での登録
- `app/Lab/Lifetime/`、`app/Lab/Di/`、`app/Lab/Contracts/`、`app/Lab/Greeters/`
- `app/Lab/Concerns/HasInstanceId.php`: 生成時にUUIDを付ける

## 10. Laravel本体の関連実装

| 処理 | ファイル | クラス::メソッド |
| --- | --- | --- |
| 解決と共有 | `Container/Container.php` | `Container::resolve()`、`isShared()` |
| 生成 | `Container/Container.php` | `build()`、`reflectBuildable()` |
| 依存の解決 | `Container/Container.php` | `resolveDependencies()`、`resolveClass()` |
| scopedの破棄 | `Container/Container.php` | `forgetScopedInstances()` |
| `call()` の引数解決 | `Container/BoundMethod.php` | `BoundMethod::call()`、`addDependencyForCallParameter()` |
| Controllerの生成 | `Routing/Route.php` | `Route::getController()` |
| アクションの引数解決 | `Routing/ControllerDispatcher.php`、`Routing/ResolvesRouteDependencies.php` | `dispatch()`、`resolveMethodDependencies()` |

Reflectionの結果は静的プロパティ `$buildReflectionCache` に残り、同じクラスを何度も調べ直さない **[コード]**

## 11. 実験手順

- [依存の解決](experiments/dependency-resolution.md)
- [インスタンスの生存期間](experiments/container-lifetime.md)

## 12. 異常時の挙動

- 登録のないInterface: `Target [...] is not instantiable.` **[実行]**
- 型から決まらない引数: `Unresolvable dependency resolving ...` **[実行]**
- どちらも `BindingResolutionException`。捕まえなければ500になる **[実行]**

## 13. 設計判断とトレードオフ

| 選択 | 向く場合 | 注意点 |
| --- | --- | --- |
| 登録しない | 実装が1つで、組み立てが単純 | 実装を差し替えにくい |
| Interfaceをbind | 実装を切り替える、外部サービスを隠す | 実装が1つだけなら、読む手間が増える |
| singleton | 生成が重い、接続を共有する | Workerでは状態がJobをまたいで残る |
| scoped | リクエストやJobごとの状態を持つ | HTTPだけでは誤りに気付きにくい |
