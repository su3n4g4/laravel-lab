## Phase 3 データ永続化・トランザクション

以下のテーブルを作成してください。

### users

- id
- name
- email
- password
- role
- timestamps

### products

- id
- name
- description
- price
- timestamps

### inventories

- id
- product_id
- quantity
- timestamps

### orders

- id
- user_id
- status
- total_price
- expires_at
- timestamps

### order_items

- id
- order_id
- product_id
- quantity
- unit_price
- timestamps

適切な外部キー、インデックス、一意制約、
データ型を設定してください。

金額は円単位の整数としてください。

以下のAPIを実装してください。

POST /api/orders
GET /api/orders
GET /api/orders/{order}
POST /api/orders/{order}/pay
POST /api/orders/{order}/cancel

注文の状態は以下とします。

- pending
- paid
- cancelled

注文作成時に在庫を引き当て、
キャンセル時に在庫を復元してください。

決済は状態変更のみのモックとします。

以下の機能を検証してください。

- Migration
- Seeder
- Factory
- Eloquent
- Query Builder
- Raw SQL
- Relationship
- Eager Loading
- N+1問題
- Cast
- Enum
- Scope
- Transaction
- Rollback
- lockForUpdate
- SQLログ

同じデータ取得をEloquent、Query Builder、
Raw SQLで比較できる実験を用意してください。

同時注文、二重キャンセル、決済と期限切れの競合を
実際のMySQLを利用して検証してください。
