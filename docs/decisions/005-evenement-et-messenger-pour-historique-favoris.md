# 005. お気に入りの記録は、イベントで知らせて、Messenger で非同期に保存する

- 日付：2026-12-21
- 状態：採用
- 判断した人：ユーザー（イベントにすること、Listener の失敗をあとでやり直したいという考えはユーザー。Messenger での実現方法は Claude が案内した）
- DWWM 版との関係：新規（DWWM 版にはイベントも非同期処理もなかった）
- 関連する決定：002（ActivityLog で履歴を記録する）
- 関連する Issue：#78（Épic 13）、#79（13.1）、#80（13.2）、#81（13.3）、#82（13.4）

## 背景

Épic 12 で、閲覧の記録（`recipe_viewed`）を MongoDB に残せるようにした（002）。
次に、お気に入りの登録（`favorite_created`）も記録したい。お気に入りを登録するのは `FavoriteService` なので、いちばん簡単なのは、`FavoriteService` の中から記録係（`ActivityLogService`）を直接呼ぶことだった。

## 検討した選択肢

### 1. どうやって記録係に知らせるか

| 選択肢 | 長所 | 短所 |
|---|---|---|
| A：`FavoriteService` から `ActivityLogService::log()` を直接呼ぶ | 書くコードが少ない | `FavoriteService` が記録のことまで知ることになる（SRP に反する）。記録以外の仕事（♥ カウンターなど）を足すたびに、`FavoriteService` を書きかえる必要がある |
| B：`FavoriteService` は `FavoriteCreatedEvent`（封筒）を出すだけにし、`ActivityLogListener` が受け取って記録する | `FavoriteService` は記録を知らない。新しい仕事は Listener を足すだけでよい（OCP） | ファイルが増え、流れを追うのに少し慣れがいる |

### 2. いつ記録するか

| 選択肢 | 長所 | 短所 |
|---|---|---|
| C：同期（Listener がその場で `log()` を呼ぶ） | しくみが単純。すぐに確かめられる | MongoDB の保存が終わるまで、ユーザーが待つ。MongoDB が止まっていると、記録がなくなる（エラーを書くだけ） |
| D：非同期（Symfony Messenger。Listener はメッセージを列に入れるだけで、worker があとで記録する） | ユーザーを待たせない。失敗しても自動でやり直し、だめなら失敗の箱に残る | worker を動かしつづける必要がある。設定とテストの準備が少し増える |

列（メッセージを置く場所）は、RabbitMQ や Redis ではなく、今ある MySQL のテーブル（Doctrine transport、`messenger_messages`）にした。

## 決定

B と D を採用する。進め方は、**先に同期（C）で完成させ、そのあと非同期（D）にする**。

```
FavoriteService（♡ を保存）
  → FavoriteCreatedEvent
  → ActivityLogListener（LogFavoriteCreated(userId, recipeId, personCount) を dispatch するだけ）
  → [messenger_messages テーブル]
  → worker → LogFavoriteCreatedHandler → ActivityLogService::log() → MongoDB
```

![同期と非同期の流れ、テストの変わり方](images/005-messenger-avant-apres.png)

- やり直し：3回まで、待つ時間を毎回2倍にする（1秒・2秒・4秒）。それでもだめなら `failed`（失敗の箱）に残す
- Handler では例外をつかまえない（つかまえると Messenger が「成功」と思い、やり直さないため）
- テストの環境（`when@test`）では、列を `sync://` にして、その場で処理する
- 閲覧の記録（`recipe_viewed`）は今のまま（API から直接記録する）。動きが変わらず、形をそろえるだけになるため
- 買い物リストのメール（`SendEmailMessage`）の routing は止めて、同期のままにした

## 理由

- **イベントにした理由（SRP・OCP）**：`FavoriteService` は「お気に入りが作られた」と知らせるだけにして、記録の仕事を Listener に分けた。おたがいの中身を知らなくても流れがつながり、変更に強い。実際に、Messenger に変えたときも、このあとの ♥ カウンター（Listener 2）を足すときも、`FavoriteService` は1行も変えなくてよい。
- **先に同期で作った理由**：まず、イベントがきちんと届いて記録されることを確かめたかった。一度に全部作らず、1段ずつ確かめると、問題が起きたときに原因がわかりやすい。また、「同期 → 非同期」の前と後をくらべて説明できる。
- **非同期にした理由**：ユーザーを待たせずに、すぐ「登録しました」を返したい。そして、MongoDB が止まっていても、記録がなくならないようにしたい（Event/Listener を作ったときに考えた「失敗したら、時間をおいてもう一度登録する」という改善）。
- **MySQL の列にした理由**：新しいサーバー（Docker のコンテナ）を増やさずに、今あるサービスで実現できる。Washoku のメッセージの量なら十分。量が増えたら、DSN を1行変えるだけで RabbitMQ に移れる。

## 確認

- 単体テスト：Listener（バスを Mock にして、`dispatch()` と注文票の中身を確認）、Handler（`log()` が正しく呼ばれる／失敗したら例外が外に出る）
- 機能テスト（13.3）：john で ♡ を3人分で登録すると、MongoDB に `favorite_created` が1件でき、`details` が `{recipeId, personCount: 3}` になる
- 機能テストが本当に見張っているかの確認：`when@test` の `sync://` を止めると、このテストだけが赤になり、もどすと緑になった（2026-12-21）
- 全体：39件すべて緑（非退行）
- ブラウザ：worker（`messenger:consume async -vv`）を動かし、♡ を押すと、worker のログに受け取り・処理・完了が出て、MongoDB に `favorite_created` が入った（2026-12-20、スクリーンショットあり）

## 影響

- 本番では、worker を動かしつづける必要がある。止まったら自動で再起動する仕組み（Supervisor や PaaS のプロセス）を、1月の CD のときに用意する。デプロイ先を選ぶときに、worker を動かせるかを確かめる。
- ♥ カウンター（Mercure）は、`FavoriteCreatedEvent` に Listener を足すだけで作れる。
- routing の1行を消せば同期にもどせるので、問題が起きたときのリスクは小さい。

## CDA の能力との対応

CP3（コンポーネントの開発：イベント・メッセージ）、CP6（アーキテクチャの設計：疎結合・非同期処理）、CP9（テスト計画：単体・機能・非退行）
