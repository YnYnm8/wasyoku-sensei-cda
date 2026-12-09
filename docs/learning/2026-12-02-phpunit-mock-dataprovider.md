# 学習記録 2026-12-02：PHPUnit の基本、Mock と Stub、DataProvider

- 出典：CDA の授業（ChatGPT で整理した授業メモ）。関係する章：
  - `formation-cda/cours/22-framework-back-end/05-back-end-avance-utilisation-et-optimisation/`（005 automatisation des tests backend）
  - `formation-cda/cours/25-symfony-avance/04-symfony-base-symfo-revision-fonctionnalites-complementaires/`（004 tests fonctionnels）
- 関連する CDA の能力：CP3（業務コンポーネントのテスト）、CP9（テスト計画）
- 前回の記録：`docs/learning/2026-11-30-services-solid-validation.md`

## 要点

### テストの種類

| 種類 | 確かめること | Washoku の例 |
|---|---|---|
| Test unitaire（ユニット） | 1つのクラスやメソッド。ほかのクラスやデータベースから切り離す | FavoriteService（これから） |
| Test fonctionnel（機能） | HTTP リクエストを通して、機能全体を確かめる（`WebTestCase`） | `tests/Controller/FavoriteControllerTest.php`（6つ） |
| Test d'intégration（統合） | 複数の部品がつながって正しく動くか（例：Repository と Doctrine と MySQL） | まだない |
| Test de non-régression（非退行） | 変更したあと、前は動いていたところが壊れていないか | 機能テストを、FavoriteService への移行の前後で実行した |

### PHPUnit の基本

- `extends TestCase`、AAA（Arrange・Act・Assert）
- `assertSame()`（型も含めて比較）、`assertEquals()`、`assertTrue()`／`assertFalse()`、`assertNull()`、`assertCount()`、`expectException()`

### 授業での練習：PriceCalculator

- ルール：価格は 0 以上、数量は 1 以上。正しければ価格×数量、正しくなければ `InvalidArgumentException`。
- 5つのテストが成功した。
- **わざと条件を変える実験**：`$quantity < 1` を `$quantity < 0` に変えると、数量 0 のテストが失敗した。→ テストは、あとでコードを変えたときに壊れたところを見つけてくれる（非退行）。

### DI・DIP・インターフェース

- コンストラクタで依存オブジェクトを受け取る（コンストラクタインジェクション）。
- インターフェースに依存すると、テストのときに偽物に置き換えられる。

### Mock と Stub（どちらも Test Double）

| | 目的 | 例 |
|---|---|---|
| **Stub** | テスト対象に、決まった値を返す | `willReturn(false)` |
| **Mock** | メソッドが呼ばれたか、何回呼ばれたかを確かめる | `expects($this->once())`、`expects($this->never())`、`expects($this->exactly(2))` |

どちらも `createMock()` で作れる。違いは「作り方」ではなく、**テストで何を確かめたいか**。

### 授業での練習：FavoriteService（練習用）

- `FavoriteRepositoryInterface` に依存し、重複していれば例外、そうでなければ `save()`。
- Repository を Mock にして、`save()` が1回呼ばれること、重複のときは呼ばれず例外が出ることを確かめた（`OK (2 tests, 3 assertions)`）。
- ユーザー自身の気づき：**Mock を使っても、MySQL に正しく保存できることまでは証明できない。それは統合テストで確かめる。**

### DataProvider（新しく学んだこと）

- 1つのテストメソッドに、複数のテストデータを渡す仕組み。
- PHPUnit 13：`use PHPUnit\Framework\Attributes\DataProvider;`、テストに `#[DataProvider('名前')]`、データは `public static function 名前(): array`。
- 長所：テストデータを1か所にまとめられる、同じ処理を複数の入力で確かめられる、ケースを足しやすい、重複が減る。

## ユーザー自身の説明（授業メモより）

- テストは、コードが動くことだけでなく、決められた業務ルールどおりに動くかを確かめるもの。
- テストを書くことで、あとからコードを変えたときに、前は正しく動いていた部分が壊れていないか確かめられる。
- Mock を使えば、データベースに接続しなくても、Service の処理や Repository とのやり取りを確かめられる。
- DI で依存オブジェクトを外から渡すことで、テストのときに Mock に置き換えられる。
- DataProvider を使うと、同じテスト処理に複数のデータを渡して確かめられる。

## 授業の練習と、Washoku の FavoriteService の違い

| | 授業の練習 | Washoku（ブランチ `39-102-...`） |
|---|---|---|
| 重複したとき | 例外を出す | **`false` を返す**（2026-11-30 の判断：二重クリックは普通に起こることなので、例外にしない） |
| Repository | 自分で作ったインターフェース | Symfony の `FavoriteRepository`（具体的なクラスだが、`createMock()` で偽物にできる） |
| 保存 | `save()` | `EntityManagerInterface` の `persist()`・`flush()`、削除は `remove()`・`flush()` |
| テストでの確かめ方 | `expectException()` | `assertFalse()` と `expects($this->never())` |

## 授業メモの「確認してほしいこと」への回答（2026-12-02 時点）

1. **お気に入りの構成**：`FavoriteController`（HTTP）→ `FavoriteService`（ルール）→ `FavoriteRepository`（読む）・`EntityManagerInterface`（書く）→ `Favorite`。
2. **ユニットテストを書ける状態か**：書ける。FavoriteService は依存オブジェクトをコンストラクタで受け取っている（DI）。
3. **インターフェースと DI**：`EntityManagerInterface` はインターフェース。`FavoriteRepository` は具体的なクラスだが、`final` ではないので Mock にできる。
4. **PHPUnit の準備**：済んでいる（PHPUnit 13、`phpunit.dist.xml`、テスト用データベース `app_test`）。ユニットテストはデータベースを使わないので、追加の設定はいらない。
5. **最初にテストを書くところ**：`FavoriteService::add()` と `remove()`（Issue 10.2 の残り）。

## Washoku Sensei との関係（これからの予定）

### Issue 10.2：FavoriteService のユニットテスト（`tests/Service/FavoriteServiceTest.php`）

| テスト | Stub（準備） | Mock・アサーション（確かめること） |
|---|---|---|
| まだお気に入りでなければ、保存する | `findOneBy()` → `null` | `persist()`・`flush()` が1回、`true` |
| すでにお気に入りなら、保存しない | `findOneBy()` → Favorite | `persist()` が呼ばれない、`false` |
| お気に入りなら、削除する | `findOneBy()` → Favorite | `remove()` が1回、`true` |
| お気に入りでなければ、何もしない | `findOneBy()` → `null` | `remove()` が呼ばれない、`false` |

### Issue 10.3：人数の検証に DataProvider を使う

- 正しい人数：1、5、10 → 保存される
- 正しくない人数：0、-5、11 → 保存されない
- 2つの DataProvider（正しい値・正しくない値）にまとめれば、テストメソッドは2つで済む。

### 統合テスト（あとで検討）

Mock では「MySQL に本当に保存できるか」はわからない。機能テスト（`FavoriteControllerTest`）が、いまはその役割の一部を担っている。Repository に自分のメソッドを作ったら、統合テスト（`KernelTestCase`）を検討する。

## 理解の段階

| 項目 | 授業で学んだ | 理論として理解 | まだ不明 | プロジェクトで使った（証拠） |
|---|---|---|---|---|
| テストの種類（ユニット・機能・統合・非退行） | ✓ | ✓ | | 機能テスト：`tests/Controller/FavoriteControllerTest.php` |
| AAA、基本のアサーション | ✓ | ✓ | | `FavoriteControllerTest` |
| Mock と Stub | ✓ | ✓ | | 未実装（10.2 で使う） |
| DI・DIP・インターフェース | ✓ | ✓ | 自分でインターフェースを作る場面 | FavoriteService のコンストラクタ（ブランチ `39-102-...`） |
| DataProvider | ✓ | ✓ | | 未実装（10.3 で使う） |
| 統合テスト | ✓ | | Washoku でどこに書くか | 未実装 |

## まだ不明（ChatGPT に持っていく質問）

1. 具体的なクラス（`FavoriteRepository`）を Mock にするのと、インターフェースを作って Mock にするのは、どう違うか？ どちらがよいか？
2. `expects($this->once())->method('persist')->with($this->isInstanceOf(Favorite::class))` の `with()` は、何を確かめているか？
3. Symfony で統合テスト（`KernelTestCase`）を書くのは、どんなとき？
