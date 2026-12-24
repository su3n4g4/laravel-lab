## Phase 2 HTTPリクエスト処理

商品CRUDを実装してください。

GET /api/products
GET /api/products/{product}
POST /api/products
PATCH /api/products/{product}
DELETE /api/products/{product}

以下を利用してください。

- Routing
- Route Group
- Controller
- Request
- Form Request
- Validation
- Middleware
- Route Model Binding
- API Resource
- Pagination
- JSON Response
- Exception Handling

以下のHTTPステータスを確認できるようにしてください。

- 200
- 201
- 204
- 401
- 403
- 404
- 422
- 429
- 500

異常系を意図的に発生させる処理は
実験専用ルートに限定してください。

認証実装前の更新系APIはローカル環境のみに限定し、
Phase 4で適切な認証・認可を適用してください。
