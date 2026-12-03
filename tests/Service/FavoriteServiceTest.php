<?php

namespace App\Tests\Service;

use App\Entity\Favorite;
use App\Entity\Recipe;
use App\Entity\User;
use App\Repository\FavoriteRepository;
use App\Service\FavoriteService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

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
}
