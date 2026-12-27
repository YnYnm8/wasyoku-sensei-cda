# 006. ♥ の数のリアルタイム表示は、2つ目の Listener と Mercure（SSE）で行う

- 日付：2026-12-27
- 状態：採用
- 判断した人：講師の提案（2026-12-09）をユーザーが採用。Mercure にすることはユーザーが決め、Jean-Luc さんが確認（2026-12-16）。SpyHub でのテスト方法は Claude が案内した
- DWWM 版との関係：新規（DWWM 版にはリアルタイムの表示がなかった）
- 関連する決定：005（お気に入りのイベント）
- 関連する Issue：#89（Épic 14）、#90（14.1）、#91（14.2）、#92（14.3）、#93（14.4）、#94（14.5）

## 背景

レシピのページに、お気に入りの数（♥）を表示した（14.1）。だれかがお気に入りに追加したとき、同じページを開いているほかの人の画面でも、**ページを更新せずに**数が変わるようにしたい。

ふつうの Web は「ブラウザが聞いて、サーバーが答える」だけなので、サーバーのほうから「数が変わった」と知らせるしくみが必要になる。

## 検討した選択肢

### 1. どうやってブラウザに知らせるか

| 選択肢 | しくみ | 長所 | 短所 |
|---|---|---|---|
| A：ポーリング | ブラウザが数秒ごとに聞きに行く | 作るのが簡単 | 変わっていなくても聞きに行くので、サーバーの負担が大きい。すぐには変わらない |
| B：WebSocket | ブラウザとサーバーが両方向で話す | チャットなど、ユーザーからも送るときに便利 | 今回はサーバーから知らせるだけでよい。Symfony では別のサーバーが必要になる |
| C：Mercure（SSE） | サーバーから一方向で知らせる | 一方向で十分。FrankenPHP に入っているので、サーバーを増やさない。Symfony の仲間でそろえられる | ブラウザから送ることはできない（今回は不要） |

### 2. どこで Mercure に送るか

| 選択肢 | 長所 | 短所 |
|---|---|---|
| D：`FavoriteService` の中で送る | ファイルが少ない | `FavoriteService` がリアルタイムの表示まで知ることになる（SRP に反する）。変更のたびに書きかえが必要 |
| E：005 の `FavoriteCreatedEvent` を受け取る**2つ目の Listener**（`FavoriteCounterListener`）を足す | `FavoriteService` を変えずに機能を足せる（OCP） | 流れを追うのに少し慣れがいる |

### 3. 何を送るか

| 選択肢 | 長所 | 短所 |
|---|---|---|
| F：「+1」を送る | 数えなくてよい | 通信が一度切れると、画面の数がずれたまま直らない |
| G：その時点の**合計の数**を送る | 毎回正しい数になる。ずれても次の知らせで直る | 毎回 MySQL で数える |

## 決定

C・E・G を採用する。

```
FavoriteService（♡ を保存）
  → FavoriteCreatedEvent
  ├→ ActivityLogListener（005：Messenger で記録）
  └→ FavoriteCounterListener（合計を数えて Mercure に publish）
       → Mercure のハブ（FrankenPHP）
       → /recipes/{id}/favorites を聞いているブラウザ（EventSource）が数を書きかえる
```

- チャンネル（topic）：`/recipes/{id}/favorites`。そのレシピのページを開いている人だけに届く
- Listener は `HubInterface`（約束）に頼り、本物の `Hub` には頼らない（DIP）
- ハブが止まっていても、お気に入りの登録は失敗させない。Listener は例外をつかまえて、エラーを記録するだけ

## 理由

- **Mercure にした理由**：♥ の数は、サーバーから知らせるだけでよく、ブラウザから送る必要はない。ポーリングのようにサーバーに何度も聞きに行かず、WebSocket のように別のサーバーも増やさずに済む。
- **2つ目の Listener にした理由（OCP・SRP）**：`FavoriteService` は「お気に入りが作られた」と知らせるだけで、だれが受け取るかを知らない。実際に、Épic 14 で `FavoriteService` は1行も変えていない。
- **合計を送る理由**：通信が切れた人やあとから開いた人がいても、次の知らせで正しい数になる。
- **`HubInterface` に頼る理由（DIP）**：テストで偽物（Mock、SpyHub）に置きかえられる。将来ほかのしくみに変えても、Listener は変えなくてよい。

## テスト

| テスト | 種類 | 防ぐリスク |
|---|---|---|
| `testListenerPublishesFavoriteCount` | 単体（Stub＋Mock） | 正しいチャンネルに、正しい数が送られない |
| `testListenerLogsErrorWhenHubFails` | 単体 | ハブが止まったとき、お気に入りの登録まで失敗する |
| `testRecipePageShowsFavoriteCount` | 機能 | ページを開いたときの数が出ない |
| `testAddingFavoritePublishesFavoriteCount` | 機能（SpyHub） | 実際の流れ（ブラウザ → Controller → Service → Event → Listener）で、正しい封筒が1通送られない |

機能テストでは、本物のハブを動かせないので、`when@test` で `SpyHub`（届いた封筒を書きとめる偽物）に置きかえた。Symfony がテストのときにハブの前に置く `TraceableHub` があるため、書きとめる場所は `static`（クラス全体で1つ）にした。

## 影響と今後

- 今は**追加したときだけ**知らせる。お気に入りを外したときは、ページを開き直すまで数が変わらない。外したときにも同じイベントのしくみで足せる
- 本番で使うには、デプロイ先で Mercure（FrankenPHP）が動くことが必要（1月のデプロイ先選びで確かめる）

## CDA の能力との対応

- CP2（画面：EventSource で数を書きかえる）、CP3（Listener）、CP6（イベントを使った構成、OCP・DIP）、CP9（単体・機能テスト）
