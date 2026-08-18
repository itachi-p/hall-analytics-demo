# hall-analytics-demo 構築手順書

**目的**：株式会社スリーエース（遊技場向けWebシステム開発 / 基幹C# + Web PHP）の面談・職場見学に向けた、動作するデモアプリの作成と公開。
**期限**：本日夕方までにネット上で動作＋GitHub公開。
**構成**：Laravel + PostgreSQL(Neon) + Render(Docker) + GitHub Actions

---

## 0. 進め方のルール

- 作業は Warp 上の Claude Code セッション内で完結させる。タブは切り替えない。
- コマンドを自分で打つときは `!` を先頭に付ける（Claude Code のセッションを抜けずに bash 実行できる）。
- 各フェーズの終わりに必ずコミットする。コミットを飛ばさない。
- 詰まったらエラー全文をそのまま Claude Code に貼る。要約しない。

### 所要時間の目安

| フェーズ | 内容 | 目安 |
|---|---|---|
| 1 | 環境準備・プロジェクト作成・Neon接続 | 40分 |
| 2 | ドメインモデル（マイグレーション・モデル・計算ロジック） | 50分 |
| 3 | 画面（成績一覧・会員/再プレイ） | 60分 |
| 4 | C#基幹システム連携のモック | 30分 |
| 5 | テスト + GitHub Actions | 50分 |
| 6 | Render デプロイ | 40分 |
| 7 | README（面談で見せる本体） | 30分 |

余裕がなければ **3 を最小限にして 5 を削らない**。テストは今回の差別化要素。

---

## フェーズ1：環境準備とプロジェクト作成

### 1-1. PHP / Composer

Warp の Claude Code セッションで：

```
!php -v
!composer -V
```

どちらかが無ければ：

```
!brew install php composer
```

### 1-2. Neon でデータベース作成

ブラウザで https://neon.tech にGitHubアカウントでサインアップ。

1. New Project → 名前 `hall-analytics` → リージョン **Asia Pacific (Singapore)** または近いもの
2. 作成後の Connection String 画面で、**必ず "Direct connection"（プーラー無し）を選ぶ**
   - `-pooler` が入ったホスト名のURLは使わない。マイグレーションが不安定になる
3. `postgresql://user:pass@ep-xxxx.ap-southeast-1.aws.neon.tech/neondb?sslmode=require` の形式をコピーして手元に控える

### 1-3. プロジェクト作成

```
!cd ~/work && composer create-project laravel/laravel hall-analytics-demo
!cd ~/work/hall-analytics-demo
```

ここで Claude Code をいったん終了し、**プロジェクトディレクトリで起動し直す**：

```
!cd ~/work/hall-analytics-demo && claude
```

### 1-4. Claude Code への最初の指示

> このプロジェクトは Neon(PostgreSQL) を使う。.env を以下のように書き換えて。
> DB_CONNECTION=pgsql、DATABASE_URL に私が渡す接続文字列を設定する形にして、DB_HOST〜DB_PASSWORD の個別行は削除。
> それから .env.example も同様に整えて、DATABASE_URL の行はプレースホルダにして。
> .gitignore に .env が入っていることを確認して。

接続文字列は自分で `.env` に貼る（Claudeに渡さなくてよい）。確認：

```
!php artisan migrate:status
```

接続できていればテーブル一覧（または「マイグレーション未実行」の旨）が出る。エラーなら全文を貼る。

### コミット1

```
!git add -A && git commit -m "chore: initialize Laravel project with Neon (PostgreSQL) connection"
```

### 実績との差分

Neonのプロジェクト作成時、Cloudflareの検証で一時的に詰まった。最終的にDirect connection（プーラー無し）の接続文字列に切り替えて解決した。

---

## フェーズ2：ドメインモデル ✅ 完了

### 2-1. Claude Code への指示（そのまま貼る）

> パチンコ・パチスロホール向けの「成績管理」と「ポイント管理」のデモを作る。
> まずデータベースとドメインロジックだけを実装して。画面はまだ作らない。
>
> ## テーブル
> - `machines`: 台番号(unique), 機種名, 島番号, 貸玉単価(円/玉, デフォルト4.0)
> - `daily_results`: 営業日, machine_id, out_balls(アウト), safe_balls(セーフ), sales_balls(売上玉)。営業日+machine_idでunique
> - `stores`: 店舗名, 再プレイ手数料率(デフォルト0.0), 1日あたり再プレイ上限(デフォルト2500)
> - `members`: 会員番号(unique), 氏名, store_id
> - `ball_savings`: member_id, store_id, 残高。member_id+store_idでunique
> - `point_transactions`: member_id, 種別(earn/redeem), 数量, 事由, 発生日時
>
> ## 計算ロジック（DailyResult モデルのアクセサ、または専用のサービスクラスに置くこと。Bladeで計算しない）
> ホール業界の計数管理の定義に厳密に従う：
> - 差玉 = out_balls - safe_balls （**プラスが店側の黒字**。一般的な感覚と符号が逆なので、コード内にコメントで明記すること）
> - 出玉率(%) = safe_balls / out_balls * 100 （**100を超えるとその台は店側から見て赤字**）
> - 稼働はアウト(out_balls)で代替評価する
> - 台売上(円) = sales_balls * 貸玉単価
>
> out_balls が0の場合、出玉率はゼロ除算になる。null を返す設計にして、その旨をコメントに残すこと。
>
> ## 貯玉とポイントのスコープの違い（重要）
> - **貯玉(ball_savings)は店舗スコープ**。貯めた店舗でしか引き出せない。だから store_id を持つ
> - **ポイント(point_transactions)は法人スコープ**。系列店舗横断で利用できる。だから store_id を持たない
> この非対称は業界の実際の運用に由来する。モデルのdocコメントに書いておくこと。
>
> ## 再プレイのサービスクラス `App\Services\ReplayService`
> `replay(Member $member, Store $store, int $requestedBalls): ReplayResult`
> バリデーション（すべて専用の例外クラスを投げる）：
> 1. 会員の所属店舗と引き出し先店舗が一致しない → 拒否（他店舗の貯玉は使えない）
> 2. 要求玉数 > 当該店舗の貯玉残高 → 拒否
> 3. 要求玉数 > 店舗の1日あたり再プレイ上限 → 拒否
> 4. 当日の再プレイ累計 + 要求玉数 > 上限 → 拒否
> 手数料：手数料率を控除した玉数を払い出す。控除は切り捨て。貯玉残高からは要求玉数の全額を引く。
> トランザクションで囲むこと。
>
> ## シーダー
> - 店舗1件（手数料率0.05, 上限2500）
> - 台60台（4島 × 15台、機種名は「Pデモ海物語」「Sデモジャグラー」等の架空名）
> - daily_results は直近14日分。出玉率が85〜115%の範囲に収まる現実的な乱数で
> - 会員30名、貯玉残高とポイント履歴も適当に
>
> マイグレーションとシーダーを実行して、tinker で ReplayService の正常系が動くところまで確認して。

### 2-2. 自分で確認すること

```
!php artisan migrate:fresh --seed
!php artisan tinker
```

tinker 内で：
```php
App\Models\DailyResult::first()->payout_rate;  // 出玉率が出るか
```

### コミット2

```
!git add -A && git commit -m "feat: add hall analytics domain model with ball-count metrics and replay rules"
```

---

## フェーズ3：画面 ✅ 完了

### 3-1. Claude Code への指示

> 次に画面を作る。Blade + Tailwind(CDNでよい)。認証なし。日本語UI。
>
> ## 画面1: `/results` 台別日次成績一覧
> - 営業日を選択（デフォルト最新日）
> - 表: 台番号 / 島 / 機種名 / アウト / セーフ / 差玉 / 出玉率 / 台売上
> - **出玉率が100%を超える行は赤系の背景**（店側から見て赤字であることを視覚化）
> - 差玉でソート可能、島番号でフィルタ可能
> - 表の上に当日サマリ: 総アウト、総差玉、全体出玉率、稼働台数
>
> ## 画面2: `/machines` 機種別集計
> - 機種ごとに: 台数、平均アウト（＝稼働指標）、平均出玉率、合計差玉
> - 直近14日の集計
>
> ## 画面3: `/members` 会員一覧
> - 会員番号 / 氏名 / 所属店舗 / **貯玉残高** / **ポイント残高** を分けて表示
> - 貯玉とポイントが別物であることが一目で分かるようにカラムを分離
>
> ## 画面4: `/replay` 再プレイ登録
> - 会員選択、店舗選択、玉数入力
> - 送信すると ReplayService を呼ぶ
> - 成功時: 控除後の払出玉数と手数料額を表示
> - 失敗時: どのルールに抵触したかを日本語で明示（「他店舗の貯玉は使用できません」等）
> - フォームの下に、適用されるルール（手数料率・上限）を常時表示しておく
>
> ## ナビゲーション
> 全画面共通のヘッダーで4画面に行き来できるように。
>
> コントローラは薄く保つこと。集計クエリはモデルのスコープかクエリオブジェクトに寄せる。

### 3-2. 動作確認

```
!php artisan serve
```
ブラウザで http://localhost:8000/results

### コミット3

```
!git add -A && git commit -m "feat: implement statistics dashboard and member replay screens"
```

### 実績との差分

当初案通り4画面（/results, /machines, /members, /replay）をすべて実装した（手順書には「余裕がなければ画面を最小限にする」という想定もあったが、削減の必要はなかった）。

---

## フェーズ4：C#基幹システム連携のモック ✅ 完了

これは「基幹(C#)とWeb(PHP)の境界を理解している」ことを示すための部分。C#は書かない。

### 4-1. Claude Code への指示

> 実案件では基幹システム(C#)がホールコンピュータから計数データを収集し、Web側(PHP)がそれを表示する構成になる。
> その境界を再現するモックを作る。
>
> ## 1. データ受け渡しの契約を明示する
> `storage/app/mock/hallcom_sample.json` を作る。基幹システムが吐く想定のJSON:
> ```json
> {
>   "export_version": "1.0",
>   "store_code": "S001",
>   "business_date": "2026-08-18",
>   "exported_at": "2026-08-19T02:15:00+09:00",
>   "machines": [
>     {"machine_no": 101, "out": 42350, "safe": 40120, "sales_balls": 38900}
>   ]
> }
> ```
> このスキーマを `docs/basic-system-interface.md` に仕様として文書化すること。
> 「基幹側(C#)が営業終了後にバッチ出力し、Web側(PHP)が取り込む」想定であることも書く。
>
> ## 2. 取込コマンド `php artisan hall:import {file}`
> - JSONを読み、バリデーション（必須項目、型、machine_noの存在確認）
> - 既存の同一営業日データがあれば更新、なければ作成（upsert）
> - 取込件数・スキップ件数・エラー件数をコンソールに出力
> - 未知の machine_no はエラーとして記録し、処理は続行する（実運用では台の入替がある）
>
> ## 3. 画面からのシミュレーション
> `/results` に「基幹システムからデータ取込（シミュレーション）」ボタンを設置。
> 押すと、当日分のランダムな計数データを生成して同じ取込処理を通す。
> 処理結果（件数・エラー）を画面に表示する。
> **ボタンの脇に「実案件では基幹システム(C#)が出力したファイルを取り込む想定」と注記を表示すること。**
> デモであることを隠さない。

### コミット4

```
!git add -A && git commit -m "feat: add mock data import pipeline simulating C# core system integration"
```

---

## フェーズ5：テスト（今回の最重要パート） ✅ 完了

「ちゃんとしたテスト」に必要な要素は次の5つ。これを満たす形で書かせる。

1. **テストピラミッド** — 計算ロジックはUnitテスト、画面はFeatureテストで薄く
2. **境界値分析** — 仕様の境界ちょうどと、その前後を突く
3. **同値分割** — 同じ振る舞いをするグループごとに代表値を1つ
4. **正常系と異常系の分離** — 例外が正しく投げられることも仕様
5. **テスト名が仕様書になっている** — 読めば何を保証しているか分かる

**この案件では境界値分析がドメインと直結する**：出玉率100%は「店側の黒字と赤字が反転する点」なので、境界値そのものがビジネス上の意味を持つ。面談で説明しやすい。

### 5-1. Claude Code への指示

> テストを書く。PHPUnit（Laravel標準）。テストは実行速度のため SQLite in-memory を使う設定にして（phpunit.xml で DB_CONNECTION=sqlite, DB_DATABASE=:memory:）。本番はPostgres、テストはin-memoryという構成にする。
> Postgres固有のSQLは書かず、Eloquent/クエリビルダで移植性を保つこと。
>
> ## Unitテスト: 計数ロジック `tests/Unit/BallMetricsTest.php`
> **境界値分析**を明示的に行う。テストメソッド名はそのまま仕様書になるように日本語で書く（`/** @test */` を使う）。
> - 出玉率がちょうど100%のとき（アウト=セーフ）→ 差玉0、収支の境界であること
> - 出玉率が99.9%（店側黒字側の境界直下）
> - 出玉率が100.1%（店側赤字側の境界直上）
> - アウトが0のとき出玉率はnull（ゼロ除算しない）
> - 差玉がプラス＝店側黒字であることをテストで固定する（符号の取り違えを防ぐ回帰テスト）
>
> ## Unitテスト: 再プレイ `tests/Unit/ReplayServiceTest.php`
> **同値分割 + 境界値**で、各バリデーションを1つずつ独立に検証する：
> - 上限ちょうど(2500)は成功 / 上限+1(2501)は失敗 ← 境界値
> - 残高ちょうどは成功 / 残高+1は失敗 ← 境界値
> - 他店舗の貯玉 → 専用の例外が投げられる
> - 当日の累計が上限に達している状態でさらに要求 → 失敗
> - 手数料5%で1000玉要求 → 950玉払出、貯玉は1000減る（控除対象の取り違えを防ぐ）
> - 手数料の端数は切り捨て（1001玉×5% の検証）
>
> ## Featureテスト: 画面 `tests/Feature/`
> - 各画面が200を返す
> - `/replay` に不正な玉数をPOSTするとエラーメッセージが表示される
> - `hall:import` コマンドが不正なJSONを受けたとき異常終了せずエラー件数を返す
>
> ## 各テストの書き方
> AAA（Arrange-Act-Assert）の3ブロックをコメントで区切ること。
> 各テストは1つのことだけを検証する。
>
> 最後に `php artisan test` が全緑になるまで直すこと。

### 5-2. GitHub Actions

> `.github/workflows/tests.yml` を作って、push時に `php artisan test` が走るようにして。
> PHP 8.3、composer install、テストは SQLite in-memory。
> READMEに貼れるバッジのMarkdownも出力して。

### コミット5

```
!git add -A && git commit -m "test: add boundary-value tests for ball metrics and replay rules with CI"
```

### 実績との差分

`/** @test */` アノテーションはPHPUnit 12では認識されず（実機で `No tests found` になることを確認）、同等の `#[Test]` 属性に変更した。

---

## フェーズ6：Render デプロイ ✅ 完了

### 6-1. GitHub に push

```
!gh repo create hall-analytics-demo --public --source=. --push
```
（`gh` が無ければ `!brew install gh && gh auth login`）

Actions が走って緑になることを確認。

### 6-2. Dockerfile を書かせる

**注意：Macに Docker をインストールする必要はない。ビルドはRender側で走る。**

> Render にデプロイするための Dockerfile を作る。以下の制約を厳守：
>
> - ベースは `php:8.3-apache`（**PHP-FPM + nginx の構成にはしないこと**。プロセス管理が増えて壊れやすくなる）
> - 必要な拡張: pdo_pgsql, pgsql, zip, intl
> - `a2enmod rewrite` を有効化
> - DocumentRoot を `/var/www/html/public` に変更し、AllowOverride All を設定
> - Composer を導入して `composer install --no-dev --optimize-autoloader`
> - Node が必要なら build ステージでアセットをビルドしてから捨てる（マルチステージ）
> - **Render は環境変数 `$PORT` でポートを指定してくる**。起動スクリプトで Apache の Listen ポートと VirtualHost を `$PORT` に書き換えてから起動すること
> - 起動時に `php artisan migrate --force` を実行してから Apache を起動
> - storage と bootstrap/cache のパーミッションを設定
> - `.dockerignore` も作って、.env / node_modules / vendor / .git を除外
>
> あわせて `docs/deploy-render.md` に手順を書いて。

### 6-3. Render 側の設定

https://render.com にGitHubでサインアップ。

1. New → Web Service → 対象リポジトリを選択
2. **Language / Runtime を明示的に `Docker` にする**（自動検出に任せると Node と誤判定される）
3. Instance Type → **Free**
4. Environment Variables に以下を設定：

| キー | 値 |
|---|---|
| `APP_KEY` | `!php artisan key:generate --show` の出力（`base64:` から全部） |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `DATABASE_URL` | Neon の **Direct connection** URL（`-pooler` 無し、`?sslmode=require` 付き） |
| `DB_CONNECTION` | `pgsql` |
| `APP_URL` | デプロイ後に払い出されるURL |
| `LOG_CHANNEL` | `stderr` |

5. Create Web Service

### 6-4. 初回シーディング

デプロイ成功後、Render の Shell タブから：
```
php artisan db:seed --force
```

### 6-5. 詰まったときのチェックリスト

| 症状 | 原因 | 対処 |
|---|---|---|
| ビルドが Node として走る | Runtime が自動検出になっている | 設定で Docker に変更 |
| `no such file: Dockerfile` | Dockerfileがルートに無い / commitされていない | `git status` 確認 |
| DB接続エラー | Neonのプーラー接続を使っている | `-pooler` 無しの直結URLに変更 |
| SSLエラー | `sslmode=require` が付いていない | URL末尾に追加 |
| 起動するが502 | Apacheが$PORTを見ていない | 起動スクリプトのポート書き換えを確認 |
| マイグレーションが途中で止まる | プーラー経由 | 同上、直結URLへ |
| 初回アクセスが30秒待たされる | 無料枠は15分無通信でスリープする | 仕様。面談前に一度アクセスして起こしておく |

**エラーが出たら Render のビルドログ／ランタイムログを全文コピーして Claude Code に貼る。**

### コミット6

```
!git add -A && git commit -m "build: add Dockerfile and Render deployment configuration"
```

### 実績との差分

RenderにDockerfileをpushし忘れた状態で初回デプロイを試み、失敗した。また、Neonの無料枠がプロジェクト1つ分しかなく、ローカル開発環境とRender本番環境が同一のDBを共有する構成になっていることが判明した。Render無料プランはShellアクセスに対応していないため、シーディングはローカル環境から本番DBへ接続して行う運用とした。

---

## フェーズ7：README（面談で最初に見られる場所） ✅ 完了

### Claude Code への指示

> README.md を書く。読み手は派遣先の開発責任者。以下の構成で：
>
> 1. **これは何か** — 遊技場向けWebシステムのドメイン理解のために作成した学習用デモである旨を最初に明記する。実務システムのふりをしない
> 2. **公開URL** と CIバッジ
> 3. **技術構成** — Laravel / PostgreSQL(Neon) / Render(Docker) / GitHub Actions
> 4. **ドメイン知識の整理** — アウト・セーフ・差玉・出玉率・稼働・貸玉単価の定義表。**差玉プラス＝店側黒字、出玉率100%超＝店側赤字という符号の反転**を明示的に説明する
> 5. **貯玉とポイントのスコープの違い** — 貯玉は店舗スコープ、ポイントは法人スコープ。なぜそうなるかの業務上の理由も
> 6. **基幹システム(C#)との境界** — 本デモではJSONモックで代替していることを明記し、想定インターフェースを示す
> 7. **テスト方針** — 境界値分析を適用した箇所と、なぜそこが境界なのか（出玉率100%＝収支の反転点）
> 8. **未実装 / 割り切った点** — 認証、権限、貯玉の時効、景品交換、複数店舗運用など。**できていないことを正直に列挙する**
> 9. **作成期間** — 1日
>
> 誇張しない。学習用デモとして正確に書く。

### コミット7

```
!git add -A && git commit -m "docs: add README with domain notes and testing rationale"
!git push
```

### 実績との差分

docs/deploy-render.mdの「RenderのShellでdb:seedを実行する」という記述が、Render無料プランの制約と矛盾していたため修正した。docs/domain-knowledge.mdとdocs/technical-decisions.mdには実装と食い違う記述（corporation_id/stored_ballsのテーブル名等）が一部残存しているが、今回は注記のみで未修正のまま残している。

---

## 面談で使う話の骨子（README に書いた内容がそのまま使える）

聞かれたら答える。聞かれていないのに全部話さない。

- **なぜ作ったか** — 遊技場ドメインが未経験なので、実際に動くものを作りながら業務理解を進めた
- **一番苦労した点** — 差玉と出玉率の符号。店側視点と客側視点で逆になるため、回帰テストで固定した
- **テストの考え方** — 出玉率100%が収支の反転点なので、そこを境界値として99.9/100.0/100.1 を突いている
- **C#部分** — 実装していない。基幹が出力する想定のJSONスキーマを定義し、取込側だけをPHPで実装した
- **できていないこと** — README の「割り切った点」をそのまま言う

---

## 今日やらないこと（明示的に切り捨てる）

- Skills の自作（フェーズ7まで終わってから）
- Cowork
- 家計簿自動化
- Claude in Chrome
- Max へのアップグレード検討
