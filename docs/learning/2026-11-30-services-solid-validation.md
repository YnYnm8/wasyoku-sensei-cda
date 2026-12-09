# 学習記録 2026-11-30：Symfony の Service、SOLID（SRP・DIP）、入力の検証、例外

- 出典：CDA の授業（ChatGPT で整理した授業メモ）。原本：
  - `formation-cda/cours/25-symfony-avance/03-symfony-base-symfo-revision-concept-de-base/`（003 contrôleurs、005 services）
  - `formation-cda/cours/12-introduction-programmation/05-bases-de-la-conception-orientee-objet/`（002 SOLID）
  - `formation-cda/cours/21-php-avance/03-php-oriente-objet-php-et-securite-filtrage-gestion-des-erreu/`（005 sécurisation des entrées）
  - `formation-cda/cours/21-php-avance/02-php-oriente-objet-filtres-erreurs-et-exceptions/`（例外）
- 関連する CDA の能力：CP3（業務コンポーネント）、CP6（アーキテクチャ）、CP8（データアクセス、検証、同時アクセス）
- 前回の記録：`docs/learning/2026-11-26-analyse-favoritecontroller.md`

## 要点

### Controller と Service の役割

| Controller | Service |
|---|---|
| HTTP リクエストを受け取る | 業務ロジック（logique métier）を管理する |
| CSRF トークンを確かめる | お気に入り登録のルールを使う |
| ログインユーザーを取得する | 重複登録を確かめる |
| 必要な情報を Service に渡す | Favorite を作り、プロパティを設定する |
| 結果に応じてフラッシュメッセージやリダイレクトを返す | データベースに保存する |

Service を作ると、Web の Controller だけでなく、将来の API の Controller からも同じ業務処理を使える。ただし、Service を作るだけでは登録できる場所は増えない。入口ごとに Service を呼ぶ実装が必要。

### 依存性の注入（DI）

- クラスが必要とするオブジェクトを、外から受け取る仕組み。
- `new Favorite()` は Entity のインスタンスを作る処理で、DI ではない。
- `FavoriteService $favoriteService` を引数に書くと、Symfony の Service Container が渡してくれる。これが DI。

### SRP（単一責任の原則）

- 「1つのクラスに1つのメソッド」という意味ではない。
- 「1つのクラスが、変わる理由を1つだけ持つ」（une seule raison de changer）。
- 人数の検証、重複の確認、Favorite の作成、保存は、すべて「お気に入りを登録する」という1つの業務に属するので、FavoriteService にまとめても SRP に反しない。

### DIP（依存性逆転の原則）とインターフェース

- 具体的なクラスではなく、インターフェース（契約、contrat）に依存する。
- 実装を変えても、使う側のコードへの影響が小さくなる（結合度を下げる、保守性・拡張性が上がる）。
- 用語：couplage、réduire le couplage、maintenabilité、évolutivité

### 入力の検証

- `$request->request->getInt()` は**型の変換**（conversion de type）で、値が業務上正しいことは保証しない。
- **検証**（validation）は、値がルールを満たすかを確かめること。目的はデータの整合性（intégrité des données）。

### 例外

- 重複登録を、必ず例外にする必要はない。すでに登録されていれば何もしない（冪等性、idempotence）設計もある。
- どう扱うかは、アプリケーションの仕様に合わせて決める。

## ユーザー自身の説明（授業メモより）

- Controller は HTTP リクエストを受け取り、必要な情報を Service に渡す。Service はお気に入り登録という業務処理を担当する。Service を使うことで、Web 画面だけでなく API など別の入口からも同じ処理を利用できる。
- 1つの Service に複数の処理があっても、それらが1つの業務目的に属していれば SRP に反するわけではない。
- インターフェースを使うことで、具体的な実装方法に依存せずに機能を利用できる。将来メール送信の仕組みを変えるときも、FavoriteService 側の変更を最小限にできる。
- 整数として値を取得できても、その値が正しいとは限らない。人数が 1〜10 人という業務ルールを守るために、別に検証が必要になる。

## ユーザーが決めたこと

- **人数の範囲は 1〜10 人**（2026-11-30）。理由（ユーザーの言葉）：「実際 20 人も 30 人も不要」。
  - #29 の修正では `ShoppingListController` に 1〜20 と書いたので、10 にそろえる必要がある（下の「設計案」を参照）。

## コードとの照らし合わせ（2026-11-30 時点の `dev`）

| 確認したこと | 結果 |
|---|---|
| `src/Repository/FavoriteRepository.php` | 自分で書いたメソッドはない。Controller は親クラス（`ServiceEntityRepository`）から受け継いだ `findBy()`・`findOneBy()` を使っている |
| `src/Entity/Favorite.php` | `person` は `int`、初期値 1。検証のルール（`#[Assert\...]`）はない。`(user, recipe)` の UNIQUE 制約もない |
| `src/Service/` | まだない |
| 人数の上限 | `ShoppingListController` L.237・L.263 に `max(1, min($count, 20))`。授業メモで決めた 10 と合っていない |
| インターフェースの使用（DIP の実例） | `EntityManagerInterface`（`FavoriteController`、`CondimentController`）、`MailerInterface`（`ShoppingListController`）。すでにインターフェースに依存している |

## 授業メモの「確認してほしいこと」への回答（設計案。まだ実装していない）

### 1. HTTP の処理と業務ロジックの分類

`docs/learning/2026-11-26-analyse-favoritecontroller.md` で分類済み。授業メモの「目標とする構造」と一致している。

### 2. FavoriteRepository の責任

今は親クラスから受け継いだ検索だけで足りる。読みやすさのために `findOneByUserAndRecipe(User $user, Recipe $recipe)` を作ってもよいが、必須ではない。

### 3. FavoriteRepository と EntityManagerInterface のどちらを注入するか

**両方を注入する**（Claude の提案）。役割が違うため。

| | 役割 | 使うメソッド |
|---|---|---|
| FavoriteRepository | データベースから探す（読む） | `findOneBy()`：重複の確認 |
| EntityManagerInterface | データベースに書く | `persist()`・`flush()`・`remove()` |

`EntityManagerInterface` はインターフェースなので、FavoriteService は Doctrine の具体的なクラスではなく契約に依存する（DIP の実例）。

### 4. 人数の検証をどこに置くか

**ルールは Entity に、検証は Service で行う**（Claude の提案）。

- `Favorite` に定数 `MIN_PERSONS = 1`・`MAX_PERSONS = 10` と `#[Assert\Range(min: self::MIN_PERSONS, max: self::MAX_PERSONS)]` を置く。
- FavoriteService が保存の前に `ValidatorInterface::validate()` で確かめる。
- 理由：Web からでも API からでも、同じルールが必ず使われる。定数にすれば、`ShoppingListController` でも `Favorite::MAX_PERSONS` を使えて、数字のずれがなくなる。

### 5. 重複登録は通常の処理か、例外か

今の仕様：すでに登録されていれば何もしない（`if (!$existing && ...)`）。画面では、登録済みのレシピに追加ボタンが出ないので、重複は二重クリックか書き換えたリクエストでしか起きない。

提案（Claude）：

| 状況 | 扱い | 理由 |
|---|---|---|
| すでにお気に入り | 通常の処理（何もしない、冪等性）。Service は「新しく作ったか」を返し、Controller は作ったときだけポップアップを出す | 普通に使っていても起こりうる |
| 人数が 1〜10 の外 | 例外 | 普通の画面からは起きない（書き換えられたときだけ） |

区別の考え方：「普通に使っていても起きること → 通常の処理、普通は起きないはずのこと → 例外」。

追加の安全策：データベースに `UNIQUE(user_id, recipe_id)` を追加する（意思決定ログ 9 の計画）。二重クリックで2つのリクエストが同時に「まだない」と判断しても、重複を防げる。REAC CP8 の「同時アクセスの衝突（conflits d'accès）」の例になる。

### 6. 既存の機能を壊さない移行手順

1回に1つだけ変える。

| 段階 | すること | 動きは変わるか |
|---|---|---|
| 0 | 今の動きを確認表（jeu d'essai）に書く：登録・解除・二重登録・人数 | ― |
| 1 | FavoriteService を作り、Controller の処理をそのまま移す。単体テストを書く | 変わらない |
| 2 | Controller から FavoriteService を呼ぶ。確認表で同じ動きか確かめる | 変わらない |
| 3 | 人数の検証（1〜10）を追加する。テストも追加する | 変わる |
| 4 | `ShoppingListController` の 20 を `Favorite::MAX_PERSONS` に変え、＋ボタンも 10 で止める | 変わる |
| 5 | UNIQUE 制約を追加する（先に、すでに重複がないか確かめる） | 変わる |

これらの段階は、GitHub の Épic 10 の Issue にする。

## 理解の段階

| 項目 | 授業で学んだ | 理論として理解 | まだ不明 | プロジェクトで使った（証拠） |
|---|---|---|---|---|
| Controller と Service の役割分担 | ✓ | ✓ | | 未実装 |
| DI と `new` の違い | ✓ | ✓ | | Controller の引数で DI を使っている（`FavoriteController::addFavorite()` L.40〜45） |
| SRP | ✓ | ✓ | | 未実装 |
| インターフェースと DIP | ✓ | ✓ | 自分のインターフェースを作る場面 | `EntityManagerInterface`、`MailerInterface` を使っている（自分で作ったものではない） |
| 型の変換と検証の違い | ✓ | ✓ | | #29 で `(int)` と `max/min` を使った（`ShoppingListController` L.236〜237） |
| Symfony Validator（`Assert\Range`） | ✓ | | 実際の書き方、エラーの返し方 | 未実装 |
| 例外と通常の業務エラーの区別 | ✓ | ✓（考え方） | 実際のコード | 未実装 |
| Repository と EntityManager の違い | | ✓（今回の回答で） | | `FavoriteController` で両方を使っている |

## まだ不明（ChatGPT に持っていく質問）

1. Symfony Validator で検証して失敗したとき、Service から Controller にどう伝えるか（例外を投げる／エラーの一覧を返す）。それぞれの長所と短所は？
2. 自分で例外クラス（例：`InvalidPersonCountException`）を作るとき、どのクラスを継承するのがよいか？
3. Washoku で、自分でインターフェースを作る意味がある場面はあるか？（例：将来の `ActivityLoggerInterface`）
4. `UniqueConstraintViolationException` を Service の中で受け止める書き方は？

## 次に確認すること

- GitHub の Épic 10 と Issue を作る（Milestone：12月14日まで）。
- 段階0の確認表から始める。
