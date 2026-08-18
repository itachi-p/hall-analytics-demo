# Renderへのデプロイ手順

このリポジトリの `Dockerfile` を使って [Render](https://render.com/) にデプロイする手順。

## 前提

- このリポジトリがGitHubにpushされていること
- 接続先のPostgreSQL（Render PostgresでもNeon等の外部Postgresでも可）が用意されていること

## 1. Web Serviceを作成する

Renderダッシュボードで **New → Web Service** を選択し、このリポジトリを連携する。

- **Environment**: `Docker`（`Dockerfile` が自動検出される）
- **Region / Instance Type**: 任意
- ポートは追加設定不要。Renderは起動したコンテナに `$PORT` 環境変数でリッスンすべきポートを渡してくる。`docker/start.sh` がコンテナ起動時にApacheの `Listen` と `VirtualHost` をその値へ書き換えるため、Render側で特別な設定は不要。

## 2. 環境変数を設定する

このイメージには `.env` を含めていない（`.dockerignore` で除外）。すべての設定はRenderの環境変数機能から注入する。

### 必須

| 変数名 | 値の例 | 説明 |
|---|---|---|
| `APP_KEY` | `base64:xxxxxxxx...` | ローカルで `php artisan key:generate --show` を実行して得た値をそのまま貼り付ける。**コンテナ内で生成しないこと**（デプロイのたびに変わると、既存セッションや暗号化済みデータが壊れる） |
| `APP_ENV` | `production` | |
| `APP_DEBUG` | `false` | 本番でスタックトレースを画面に露出させない |
| `APP_URL` | `https://<サービス名>.onrender.com` | |
| `DB_CONNECTION` | `pgsql` | `config/database.php` の既定値は `sqlite` なので、明示的に設定しないとDBに接続できない |
| `DATABASE_URL` | `postgres://user:password@host:5432/dbname?sslmode=require` | Postgresの接続文字列。**Dockerfileにはハードコードしていない** — `config/database.php` は `DB_URL` が未設定なら `DATABASE_URL` にフォールバックするようにしてある |

### 任意（推奨）

| 変数名 | 値の例 | 説明 |
|---|---|---|
| `LOG_CHANNEL` | `stderr` | コンテナの標準エラー出力にログを流し、Renderのログビューアで見られるようにする |

`SESSION_DRIVER` / `CACHE_STORE` / `QUEUE_CONNECTION` はいずれも未設定時のデフォルトが `database` なので、明示的な設定は不要（このアプリのマイグレーションに `sessions` / `cache` / `jobs` テーブルが含まれている）。

## 3. Postgresの用意

- **Render Postgresを使う場合**: Renderダッシュボードで新規Postgresを作成し、その `Internal Database URL`（同一Render内部からの接続なら）または `External Database URL` を上記 `DATABASE_URL` に設定する。
- **既存の外部Postgres（Neon等）を使う場合**: その接続文字列をそのまま `DATABASE_URL` に設定する。`sslmode=require` を含めること。

## 4. デプロイ

環境変数を設定した状態でデプロイすると、`Dockerfile` がビルドされ、コンテナ起動時に `docker/start.sh` が以下を順に実行する。

1. `$PORT` に合わせてApacheの `Listen` と `VirtualHost` を書き換える
2. `php artisan migrate --force` でマイグレーションを適用する
3. `apache2-foreground` でApacheを起動する

## 5. 動作確認

- `https://<サービス名>.onrender.com/results` にアクセスし、200が返ることを確認する。
- 初回はデータが空なので「表示できるデータがありません」等の空状態表示になる。

  マイグレーションはコンテナ起動時（`docker/start.sh`）に自動実行されるが、デモ用データの投入（`db:seed`）は自動化していない。**Renderの無料インスタンスはShellアクセスに対応していない**ため、Render上のコンテナ内で直接コマンドを叩くことはできない。そのため、シーディングはローカル環境から本番の`DATABASE_URL`（Neon等）へ直接接続して実行する。

  ```
  DATABASE_URL="<本番のPostgres接続文字列>" php artisan db:seed --force
  ```

  ローカルの `.env` を一時的に本番DBへ向けて実行してもよいが、誤って本番データを上書きしないよう、実行前に接続先を必ず確認すること。

## この構成についての補足

- **`php:8.3-apache` 単体（PHP-FPM + nginx分離構成にしない）**: プロセスが1つで完結し、障害点が減る。
- **Node/npmのビルドステージを含めていない**: このアプリの画面（`/results` `/machines` `/members` `/replay`）はすべてTailwind CDNで完結しており、Viteでビルドしたアセットに依存する画面が存在しないため（`@vite` を使う `resources/views/welcome.blade.php` はどのルートからも参照されない未使用ファイル）。将来Viteアセットが必要になった場合は、`FROM node:20 AS assets` のビルドステージを追加し、`public/build` だけを最終ステージにCOPYする構成にする。
- **`DATABASE_URL` をDockerfileにハードコードしていない**: 接続文字列はすべてRenderの環境変数機能で実行時に注入する前提。イメージ自体には秘密情報を含めず、同じイメージを別環境（別DB）にもそのまま使い回せるようにしている。
