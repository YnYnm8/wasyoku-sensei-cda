# 学習記録 2026-12-08：GitHub Actions でテストを自動実行する（CI）

- 出典：CDA の授業（ChatGPT で整理）／原本：
  - formation-cda/cours/23-deploiement/01-automatisation-ci-cd-kubernetes-et-infrastructure-as-code/001-introduction-aux-concepts-de-deploiement
  - formation-cda/cours/23-deploiement/01-automatisation-ci-cd-kubernetes-et-infrastructure-as-code/003-introduction-aux-outils-ci-cd
  - formation-cda/cours/23-deploiement/02-pipelines-ci-cd-securite-et-tests-automatises/007-introduction-aux-tests-automatises-dans-ci-cd
- 関連する CDA の能力：CP9（テスト計画）、CP11（DevOps）
- 関連する Issue：#52（Épic 11）、#53（11.1）

## 要点

- **CI**：コードを変えるたびに、自動でビルドとテストを行い、問題をすぐに見つける仕組み。テストは CI の中で行う作業の1つ。
- **CD**：テストが通ったアプリを、自動で利用できる環境まで届ける仕組み（Delivery＝最後は人が押す／Deployment＝本番まで自動）。
- **パイプラインの段階**：トリガー → ビルド → テスト → 品質チェック → 成果物 → デプロイ → 監視
- **workflow** は、リポジトリの `.github/workflows/` に YAML で書く。コードと一緒に Git で管理される。
- **runner**：GitHub が貸してくれるコンピューター（仮想マシン）。job ごとにまっさらな状態で作られ、終わると消される。だから、コード・PHP・ライブラリ・DB の準備を毎回すべて書く必要がある。
- **runner と Docker のコンテナの違い**：runner はコンピューター1台。`services:` の MySQL は、その上で動く Docker のコンテナ。
- **job は別々のコンピューター**で動く。だから MySQL は別の job ではなく、テストと同じ job の `services:` に置く。

## Washoku の `tests.yml` の各部分の意味

| 部分 | 意味 |
|---|---|
| `on: push (dev, main)` / `pull_request` / `workflow_dispatch` | dev と main への push、すべてのプルリクエスト、手で動かすボタン |
| `permissions: contents: read` | コードを読む権限だけを渡す（最小権限の原則） |
| `runs-on: ubuntu-latest` | Ubuntu の最新版の runner を借りる |
| `services: mysql`（`image: mysql:8.0`） | 機能テストのための MySQL。PC の `compose.yaml` の `database:` と同じ役目。バージョンも PC とそろえる |
| `MYSQL_ROOT_PASSWORD: root` | テスト専用の使い捨ての値。runner ごと消える・外からつながらない・テストのデータしかないので、ファイルに書いてよい。本番のパスワードは GitHub Secrets を使う（1月） |
| `ports: 3306:3306` | runner から MySQL に入る入口 |
| `options: --health-cmd ...` | MySQL の準備ができるまで待つ（`compose.yaml` の `healthcheck:` と同じ） |
| `env: APP_ENV` / `DATABASE_URL` | Symfony に「テスト環境で動く」「MySQL はここ」と教える。DB 名 `app` に、テストでは `_test` が付いて `app_test` になる |
| `actions/checkout` | リポジトリのコードを runner にコピーする |
| `shivammathur/setup-php` | 「作った人 / 部品の名前 @ バージョン」。PHP 8.4、拡張機能、Composer を準備する |
| `extensions: mongodb, pdo_mysql` | mongodb は `composer install` のため（`doctrine/mongodb-odm` が必要とする）。pdo_mysql は MySQL とのやりとりのため |
| `--no-interaction` | 「本当に実行しますか？」と聞かれて止まるのを防ぐ（runner には答える人がいない） |
| `--env=test` | Symfony の環境の名前（MySQL のバージョンではない） |
| `doctrine:fixtures:load` | テスト用のデータ（`john@example.com` など）を入れる |

## 実際に起きたこと（CI が見つけた問題）

1. PC では 20個のテストが緑だった。
2. CI では **14個が成功、6個がエラー**（`loginUser(): ... null given`）。
3. 原因：runner はまっさらで、マイグレーションでテーブルはできたが、fixture を実行していなかった。PC の `app_test` には前に入れたデータが残っていたので、気づかなかった。
4. `Load the test data`（`doctrine:fixtures:load`）の step を足して、**`OK (20 tests, 52 assertions)`**。
5. 赤のプルリクエスト（#55）がそのままマージされてしまった → Issue 11.2（CI を必須にする）が必要な理由。

## 理解の段階

| 項目 | 授業で学んだ | 理論として理解 | まだ不明 | プロジェクトで使った（証拠） |
|---|---|---|---|---|
| CI と CD の違い | ✓ | ✓ | | |
| workflow の構成（on / jobs / steps） | ✓ | ✓ | | `.github/workflows/tests.yml` |
| runner | ✓ | ✓（約5割） | 細かい仕組み | `tests.yml` の `runs-on` |
| `services:` で MySQL を動かす | | ✓ | | `tests.yml` の `services` |
| `uses` と `run` の違い | | ✓ | | `tests.yml` の steps |
| CI の中でのテスト用データの準備 | | ✓ | | `tests.yml` の `Load the test data` |
| CD（自動デプロイ） | ✓ | ✓ | 実際の作り方 | 未実装（1月） |

## 自分のまちがいから学んだこと

- つづりの打ち間違い（`dispach`、`useus`、`fixtures:fixture`）→ 見本からコピーし、コマンドは `php bin/console list doctrine` で確かめる
- YAML の記号とスペース（`- name:` のスペース、`mysql:8.0`）と字下げ → VS Code に YAML の拡張機能を入れる
- `compose.yaml` の `${MYSQL_VERSION:-8.0}` を workflow にコピーした → 書き方はファイルの種類によって違う
- `--env=` にバージョンを入れた → 書く前に「この値は何を意味しているか」を考える

## Washoku Sensei との関係

- すでにあるもの：`security.yml`（composer audit）、`tests.yml`（PHPUnit + MySQL、2026-12-08）
- これから：11.2 ブランチの保護と README のバッジ（12月）、PHPStan の step、CD（1月）

## 次に確認すること

- ブランチの保護のルール（11.2）
- `actions/checkout` を新しい版にする（Node.js 20 の警告。Dependabot のプルリクエストあり）
