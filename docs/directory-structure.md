# ディレクトリ構成（予定）

Laravel の標準構成をベースに、業務ロジックを FW 非依存に保つ層を追加する。

```
hall-analytics-demo/
├── app/
│   ├── Http/
│   │   ├── Controllers/     # リクエスト受付・レスポンス返却のみ。ロジックは持たない
│   │   └── Requests/        # バリデーション（Laravel FormRequest）
│   ├── Models/              # Eloquent モデル。DB マッピングのみ
│   ├── Services/            # 業務ロジック層。Laravel に依存しない純粋な PHP クラス
│   │   ├── Analytics/       # 台別成績の集計・計算（差玉・粗利・出玉率など）
│   │   └── Member/          # 貯玉・ポイント・再プレイの処理
│   └── Imports/             # 基幹システム（C# モック）からの JSON 取込処理
├── database/
│   ├── migrations/          # テーブル定義
│   └── seeders/             # 開発用ダミーデータ
├── docs/                    # 設計ドキュメント（このディレクトリ）
├── tests/
│   ├── Unit/                # Services 層のユニットテスト
│   └── Feature/             # API エンドポイントの結合テスト
├── Dockerfile               # Render デプロイ用
├── render.yaml              # Render インフラ定義（調査中）
└── README.md
```

## 層の責務と依存ルール

```
Controller
    ↓ 呼び出す
Service          ← フレームワーク非依存。移植時にここだけ持ち出せる
    ↓ 呼び出す
Model（Eloquent）
    ↓
DB（PostgreSQL）
```

**Service 層の制約:**
- `Illuminate\` 名前空間の import を禁止（Facade・Eloquent・Request など）
- 入出力は PHP の primitive 型または自前の値オブジェクトのみ
- この制約を守ることで、将来のフレームワーク移行時に Service をそのまま再利用できる

## 未決定事項

- `render.yaml` の具体的な記述（調査中）
- ローカル開発での DB 接続方法（Homebrew PostgreSQL vs Render DB 直接接続）
- 認証・セッション管理をどこまで実装するか
