# 基幹システム(C#) ⇔ Web(PHP) 連携仕様

## 想定構成

実案件では、以下のような役割分担になる。

- **基幹システム（C#、ホールコンピュータ）**: 各台の実際の計数（アウト・セーフ・売上玉）を営業中リアルタイムに収集する。
- **Web側（このLaravelアプリ、PHP）**: 基幹システムが**営業終了後にバッチ出力したファイル**を取り込み、成績集計・貯玉/ポイント管理などの画面を提供する。

Web側は基幹システムのDBに直接アクセスしない。両者の境界は「基幹システムが出力するJSONファイル」というファイルベースの契約（インターフェース）のみで、Web側はそのファイルを取り込むことでしかデータを得られない。

このリポジトリには実際のC#システムは存在しないため、以下の2つでその境界を模擬する。

1. 基幹システムが出力する想定のJSONのサンプル: `storage/app/mock/hallcom_sample.json`
2. それを取り込むコマンド: `php artisan hall:import {file}`

## データフロー

```
基幹システム(C#, ホールコンピュータ)
        │  営業終了後にバッチ出力
        ▼
   JSONファイル（本ドキュメントのスキーマに準拠）
        │
        │  php artisan hall:import {file}
        ▼
   daily_results テーブルへupsert（Web側）
```

## JSONスキーマ（version 1.0）

### トップレベル

| フィールド | 型 | 必須 | 説明 |
|---|---|---|---|
| `export_version` | string | ○ | スキーマバージョン。現在は `"1.0"` |
| `store_code` | string | ○ | 出力元の店舗コード。現バージョンのWeb側では店舗マスタとの突合は行わず、必須項目・型のみ検証する |
| `business_date` | string (`YYYY-MM-DD`) | ○ | 対象営業日 |
| `exported_at` | string (ISO 8601) | ○ | 基幹側がこのファイルを出力した日時 |
| `machines` | array | ○ | 台別計数データの配列 |

### `machines[]` の各要素

| フィールド | 型 | 必須 | 説明 |
|---|---|---|---|
| `machine_no` | integer | ○ | 台番号。Web側 `machines` テーブルの `number` と突合する |
| `out` | integer (0以上) | ○ | アウト玉数 |
| `safe` | integer (0以上) | ○ | セーフ玉数 |
| `sales_balls` | integer (0以上) | ○ | 売上玉数 |

### サンプル

`storage/app/mock/hallcom_sample.json`

```json
{
  "export_version": "1.0",
  "store_code": "S001",
  "business_date": "2026-08-18",
  "exported_at": "2026-08-19T02:15:00+09:00",
  "machines": [
    {"machine_no": 101, "out": 42350, "safe": 40120, "sales_balls": 38900}
  ]
}
```

## 取込処理の仕様（`App\Services\HallImport\HallImportService`）

- コマンド: `php artisan hall:import {file}`
- **envelopeレベルの検証**（`export_version` / `store_code` / `business_date` / `exported_at` / `machines` の必須・型）に失敗した場合、取込全体を中止する（ファイル自体が壊れている・別スキーマである等の致命的なケース）。
- **machine行レベルの検証**（`machine_no` / `out` / `safe` / `sales_balls` の必須・型、および `machine_no` がマスタに存在するか）は、1行ごとに独立して行う。不正な行や未知の `machine_no` は**エラーとして記録し、処理を継続する**（実運用では台の入替により、基幹側の出力にまだマスタ反映前の台番号が混じることがあるため）。
- 有効な行は `business_date` + `machine_no`（内部的には `machine_id`）で一意に判定し、既存データがあれば更新、なければ新規作成する（upsert）。
- 既存データと値が完全に一致する場合は書き込みを行わず「スキップ」として扱う。
- 処理結果は **取込件数・スキップ件数・エラー件数** としてコンソールに出力する。

## Web画面からのシミュレーション

`/results` 画面に「基幹システムからデータ取込（シミュレーション）」ボタンを設置している。押下すると、当日分のランダムな計数データ（登録済みの全台 + 常に1件の未登録 `machine_no`）を `App\Services\HallImport\FakeHallComExportGenerator` が生成し、`HallImportService`（`hall:import` コマンドと同じ取込ロジック）に通す。

これはあくまでデモ用のシミュレーションであり、**実案件では基幹システム(C#)が出力した実ファイルを `php artisan hall:import` で取り込む想定**である。画面上にもその旨を明記している。
