## Phase 4 認証・認可

Laravel Sanctumを導入してください。

以下の2方式を比較できるようにしてください。

1. CookieとRedisを利用したセッション認証
2. SanctumのPersonal Access Token認証

API

POST /api/register
POST /api/auth/session/login
POST /api/auth/session/logout
POST /api/auth/token/login
POST /api/auth/token/logout
GET /api/me

セッション認証ではCSRF保護を有効にしてください。

curlのCookie jarを利用して、
CSRF Cookie取得、ログイン、認証済みアクセス、
ログアウトまで確認できるようにしてください。

トークン認証ではAuthorizationヘッダーを利用し、
Cookie認証とは独立して検証してください。

以下を調査してください。

- Guard
- User Provider
- Auth Manager
- Authentication Middleware
- Hash
- Cookie
- Session
- CSRF
- CORS
- Token発行と失効
- Session生成と破棄
- Rate Limiting

### 認可

以下のユーザーをSeederで作成してください。

- 管理者
- 一般ユーザーA
- 一般ユーザーB

商品閲覧は公開してください。

商品登録・更新・削除は管理者みに許可してください。

注文の閲覧・操作は本人と管理者に限定してください。

一般ユーザーは自分の注文のみ一覧取得可能としてください。

ユーザー登録APIから管理者権限を指定できないようにしてください。

以下を利用してください。

- Gate
- Policy
- Authorization Middleware

未認証の401と権限不足の403を比較してください。
