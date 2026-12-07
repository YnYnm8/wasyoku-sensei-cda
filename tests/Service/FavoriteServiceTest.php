<?php

namespace App\Tests\Service;

use App\Entity\Favorite;
use App\Entity\Recipe;
use App\Entity\User;
use App\Repository\FavoriteRepository;
use App\Service\FavoriteService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;   
class FavoriteServiceTest extends TestCase
{
    // Unit test 1: add() saves a new favorite when the recipe is not in favorites yet
    public function testAddCreatesFavoriteWhenNotAlreadyInFavorites(): void
    {
        // ① Arrange(準備)
        $user = new User();
        $recipe = new Recipe();

        // Stub：Repository は「まだお気に入りではない」（null）と答える
        $favoriteRepository = $this->createStub(FavoriteRepository::class);
        $favoriteRepository->method('findOneBy')->willReturn(null);

        // Mock：persist() と flush() が1回ずつ呼ばれることを確かめる
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())
            ->method('persist')
            ->with($this->isInstanceOf(Favorite::class));
        $entityManager->expects($this->once())
            ->method('flush');

        // 偽物の道具を渡して、本物の FavoriteService を作る（DI）
        $service = new FavoriteService($favoriteRepository, $entityManager);

        // ② Act(実行)
        $result = $service->add($user, $recipe, 3);

        // ③ Assert(検証)
        $this->assertTrue($result);
    }
       // Unit test 2: add() does nothing when the recipe is already in favorites
    public function testAddDoesNothingWhenAlreadyInFavorites(): void
    {
        // ① Arrange(準備)
        $user = new User();
        $recipe = new Recipe();

        // Stub：Repository は「もうお気に入りにある」（Favorite が見つかった）と答える
        $favoriteRepository = $this->createStub(FavoriteRepository::class);
        $favoriteRepository->method('findOneBy')->willReturn(new Favorite());

        // Mock：persist() と flush() が「一度も」呼ばれないことを確かめる
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('persist');
        $entityManager->expects($this->never())->method('flush');

        $service = new FavoriteService($favoriteRepository, $entityManager);

        // ② Act(実行)
        $result = $service->add($user, $recipe, 3);

        // ③ Assert(検証)
        $this->assertFalse($result);
    }

         // Unit test 3: remove() deletes the favorite when it exists
    public function testRemoveDeletesFavoriteWhenItExists(): void
    {
        // ① Arrange(準備)
        $user = new User();
        $recipe = new Recipe();

        // Stub：Repository は「お気に入りにある」（Favorite が見つかった）と答える
        $favoriteRepository = $this->createStub(FavoriteRepository::class);
        $favoriteRepository->method('findOneBy')->willReturn(new Favorite());

        // Mock：remove() と flush() が1回ずつ呼ばれることを確かめる
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('remove');
        $entityManager->expects($this->once())->method('flush');

        $service = new FavoriteService($favoriteRepository, $entityManager);

        // ② Act(実行)：お気に入りから外す
        $result = $service->remove($user, $recipe);

        // ③ Assert(検証)：削除したので true が返るはず
        $this->assertTrue($result);
    }

    // Unit test 4: remove() does nothing when the recipe is not in favorites
    public function testRemoveDoesNothingWhenNotInFavorites(): void
    {
        // ① Arrange(準備)
        $user = new User();
        $recipe = new Recipe();

        // Stub：Repository は「お気に入りにない」（null）と答える
        $favoriteRepository = $this->createStub(FavoriteRepository::class);
        $favoriteRepository->method('findOneBy')->willReturn(null);

        // Mock：remove() と flush() が「一度も」呼ばれないことを確かめる
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('remove');
        $entityManager->expects($this->never())->method('flush');

        $service = new FavoriteService($favoriteRepository, $entityManager);

        // ② Act(実行)：お気に入りにないレシピを外そうとする
        $result = $service->remove($user, $recipe);

        // ③ Assert(検証)：何もしなかったので false が返るはず
        $this->assertFalse($result);
    }
        // DataProvider: numbers of people that are NOT allowed
   
        // DataProvider: numbers of people that are NOT allowed
    public static function invalidPersonCountProvider(): array
    {
        return [
            'zero person'     => [0],
            'negative number' => [-5],
            'more than ten'   => [11],
        ];
    }

    // Unit test 5: add() refuses a number of people outside 1 to 10
    #[DataProvider('invalidPersonCountProvider')]
    public function testAddRefusesInvalidPersonCount(int $personCount): void
    {
        // ① Arrange(準備)
        $user = new User();
        $recipe = new Recipe();

        // Stub：まだお気に入りではない
        $favoriteRepository = $this->createStub(FavoriteRepository::class);
        $favoriteRepository->method('findOneBy')->willReturn(null);

        // Mock：正しくない人数なので、保存は一度も呼ばれないはず
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('persist');

        $service = new FavoriteService($favoriteRepository, $entityManager);

        // ③ Assert(検証)：例外が出るはず（例外のテストでは、実行の前に書く）
        $this->expectException(\InvalidArgumentException::class);

        // ② Act(実行)
        $service->add($user, $recipe, $personCount);
    }

        // DataProvider: numbers of people that are NOT allowed    // DataProvider: numbers of people that ARE allowed (the limits 1 and 10)
    public static function validPersonCountProvider(): array
    {
        return [
            'one person' => [1],
            'ten people' => [10],
        ];
    }

    // Unit test 6: add() accepts a number of people between 1 and 10
    #[DataProvider('validPersonCountProvider')]
    public function testAddAcceptsValidPersonCount(int $personCount): void
    {
        // ① Arrange(準備)
        $user = new User();
        $recipe = new Recipe();

        // Stub：まだお気に入りではない
        $favoriteRepository = $this->createStub(FavoriteRepository::class);
        $favoriteRepository->method('findOneBy')->willReturn(null);

        // Mock：正しい人数なので、persist() と flush() が1回ずつ呼ばれるはず
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('persist');
        $entityManager->expects($this->once())->method('flush');

        $service = new FavoriteService($favoriteRepository, $entityManager);

        // ② Act(実行)
        $result = $service->add($user, $recipe, $personCount);

        // ③ Assert(検証)：保存されたので true が返るはず
        $this->assertTrue($result);
    }

    // Unit test 7: add() returns false when the database refuses a duplicate (concurrent requests)
    public function testAddReturnsFalseWhenDatabaseRefusesDuplicate(): void
    {
        // ① Arrange(準備)
        $user = new User();
        $recipe = new Recipe();

        // Stub：findOneBy() は「まだない」と答える（同時に来た2つのリクエストの、2つ目の状況）
        $favoriteRepository = $this->createStub(FavoriteRepository::class);
        $favoriteRepository->method('findOneBy')->willReturn(null);

        // Mock：flush() が呼ばれたら、データベースが重複を止めた（例外）というふりをさせる
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())
            ->method('flush')
            ->willThrowException($this->createStub(UniqueConstraintViolationException::class));

        $service = new FavoriteService($favoriteRepository, $entityManager);

        // ② Act(実行)
        $result = $service->add($user, $recipe, 3);

        // ③ Assert(検証)：エラーにせず、ふつうの重複と同じく false が返るはず
        $this->assertFalse($result);
    }

}
