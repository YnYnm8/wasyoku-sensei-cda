# 学習記録 2026-12-13：API の通信方式とリアルタイム通信

- 出典：CDA の授業（ChatGPT で整理）／原本：
  - formation-cda/cours/13-architecture-applicative/01-architecture-applicative-les-bases/（005 SOA）
  - formation-cda/cours/13-architecture-applicative/02-conception-et-optimisation/（001 API et architecture RESTful）
  - formation-cda/cours/19-sql-et-nosql-avance/02-bases-de-donnees-et-infrastructure-performance-securite-et-i/006-developpement-d-un-backend-pour-une-application-iot（MQTT）
- 関連する CDA の能力：CP6（ソフトウェアアーキテクチャの定義）
- 関連する Issue：♥ カウンター（12月後半、Event/Listener のあと）

## 要点

| 技術 | 通信の仕組み | 主な用途 |
|---|---|---|
| REST | リクエスト・レスポンス（GET 取得、POST 作成、PUT 全体更新、PATCH 部分更新、DELETE 削除） | Web API |
| GraphQL | クライアントが必要なデータ項目を指定（Query、Mutation、Subscription） | 複雑なデータの取得 |
| gRPC | `.proto` で定義、Protocol Buffers（バイナリ）、HTTP/2 | サービス間の通信 |
| MQTT | Broker を介した Publish / Subscribe | IoT、軽いメッセージの配信 |
| WebSocket | 接続を保ったままの双方向通信 | Web アプリのリアルタイム更新、チャット |
| Mercure（SSE） | Hub を介した一方向（サーバー → ブラウザ）の配信、HTTP の上で動く | 通知、カウンター |

- **Polling** は通信方式ではなく、一定間隔で問い合わせる方法。変化がなくても問い合わせるので、利用者が増えるとサーバーと DB の負荷が大きくなる。

## 自分の言葉での説明

- REST は、クライアントがサーバーに頼んで情報を受け取る。MQTT は、Publisher が Broker に送り、Broker が Subscriber に配る。Publisher と Subscriber はお互いを知らなくてよい。
- **MQTT と DI の共通点**：仕組みは違うが、直接の相手や具体的な実装に依存しないことで、**疎結合**につながる。MQTT は Broker を介し、DI は依存するものを外から注入する。
- WebSocket はクライアントとサーバーの双方向通信。MQTT は Broker を介した Pub/Sub で、複数の購読者への配信と、送る側・受ける側の独立性が特徴。

## Washoku Sensei との関係（リポジトリで確認、2026-12-14）

### ♥ カウンター（お気に入りの数をリアルタイムで更新）の技術の選び方

| 確認したこと | 結果 |
|---|---|
| WebSocket を使う構成 | PHP はリクエストごとに終わる仕組みなので、WebSocket のサーバー（Ratchet、Node.js など）を**別のコンテナ**として用意し、Symfony から更新を知らせる必要がある |
| Symfony の選択肢 | Mercure（公式の部品、FrankenPHP に内蔵）、WebSocket のサーバー（Ratchet、Swoole、外部サービス）、Polling |
| Mercure と WebSocket の違い | Mercure は一方向・HTTP の上・自動で再接続・Hub が配信。WebSocket は双方向・専用のプロトコル・自分でサーバーを用意 |
| 追加のインフラと保守 | Mercure：新しいコンテナは不要。Caddyfile でハブを有効にし、`symfony/mercure-bundle` と JWT の秘密の鍵を設定。WebSocket：新しいコンテナ、サーバーのコード、再起動、認証など、守るものが増える |
| 今の規模で入れる価値 | ある（小さく作る場合）。1〜2日で作れ、リアルタイム通信と Polling の違い、Pub/Sub、OCP（Listener を足すだけ）を実物で示せる。チャットなどに広げる価値は、試験の範囲ではない |

- 現在のリポジトリ：Caddyfile はまだない（FrankenPHP の既定の設定で動いている）。`symfony/ux-turbo` と `symfony/stimulus-bundle` は入っている。Mercure の部品はまだない。
- 「いいね」は新しく作らず、今ある**お気に入りの数**を使う（MySQL）。

### 結論

カウンターは一方向で十分で、Mercure は FrankenPHP に入っていてサーバーを増やさずに済むので、**Mercure を選ぶ**（2026-12-09 の方針と同じ）。Mercure の仕組みは MQTT と同じ Pub/Sub（Symfony＝Publisher、Hub＝Broker、ブラウザ＝Subscriber）。

> Pour un compteur, la communication est à sens unique : du serveur vers le navigateur. Mercure suffit, et il est déjà intégré à FrankenPHP. WebSocket demanderait un serveur supplémentaire, utile seulement pour une communication dans les deux sens, comme un chat. Mercure fonctionne sur le même principe que MQTT : publication et abonnement via un intermédiaire.

## 理解の段階

| 項目 | 授業で学んだ | 理論として理解 | まだ不明 | プロジェクトで使った（証拠） |
|---|---|---|---|---|
| REST と GraphQL の違い | ✓ | ✓ | | `/api/history`（REST、Épic 12） |
| gRPC の基本 | ✓ | ✓ | | |
| MQTT（Publisher / Broker / Subscriber） | ✓ | ✓ | | |
| MQTT と DI の共通点（疎結合） | ✓ | ✓ | | |
| MQTT と WebSocket の違い | ✓ | ✓ | | |
| Polling による負荷 | ✓ | ✓ | | |
| Mercure（SSE） | | ✓ | 設定の細部 | 未実装（12月後半） |
| 実際のプロジェクトでの技術の選び方 | | | 練習が必要 | アーキテクチャの比較表（1月） |

## 次に確認すること

- ♥ カウンターを作る前に、講師に Mercure でよいかを確認する
- 1月のアーキテクチャの比較表に、この表（REST、GraphQL、gRPC、MQTT、WebSocket、Mercure）を使う
