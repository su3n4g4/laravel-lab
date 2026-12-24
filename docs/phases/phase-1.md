## Phase 1 Laravelの実行基盤

以下の仕組みを調査・検証してください。

- public/index.php
- bootstrap/app.php
- Application
- Bootstrapper
- Configuration
- Service Container
- Service Provider
- register
- boot
- Dependency Injection
- Reflection
- Interface Binding
- bind
- singleton
- scoped
- instance
- Facade
- Middleware
- Exception Handling

以下の実験用APIを用意してください。

GET /api/lab/config
GET /api/lab/di
GET /api/lab/binding
GET /api/lab/lifetime
GET /api/lab/facade
GET /api/lab/middleware
GET /api/lab/exception

以下を比較できるようにしてください。

- 具体クラスの自動解決
- Interfaceの明示的なBinding
- コンストラクタインジェクション
- メソッドインジェクション
- 多段階の依存関係
- bindとsingletonとscoped
- FacadeとDI
- config cacheの有無
- Middlewareの前処理と後処理

インスタンスの生成時には実験用UUIDを付与し、
同一リクエスト内で複数回解決した結果を比較してください。

別リクエストとの比較もできるようにしてください。

起動処理の調査は実際のLaravel本体のコードを参照し、
ファイルパス、クラス名、メソッド名を記録してください。
