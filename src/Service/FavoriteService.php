<?php

namespace App\Service;

use App\Entity\Favorite;
use App\Entity\Recipe;
use App\Entity\User;
use App\Repository\FavoriteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use App\Event\FavoriteCreatedEvent;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Business logic for favorites: add or remove a recipe for a user.
 */
class FavoriteService
{
    // DI: Symfony が、この2つを自動で渡してくれる
    public function __construct(
        private readonly FavoriteRepository $favoriteRepository,      // 読む（探す）
        private readonly EntityManagerInterface $entityManager,       // 書く（保存・削除）
        private readonly EventDispatcherInterface $eventDispatcher,   // 知らせる（イベントを届ける）

    ) {}

    /**
     * Adds a recipe to the user's favorites.
     * Returns true if the favorite was created, false if it already existed.
     */
    public function add(User $user, Recipe $recipe, int $personCount): bool
    {
        // 人数のルールを確かめる（1〜10 人）。外れていれば、何も保存せずに例外を出す
        if ($personCount < Favorite::MIN_PERSONS || $personCount > Favorite::MAX_PERSONS) {
            throw new \InvalidArgumentException(sprintf(
                'Le nombre de personnes doit être compris entre %d et %d.',
                Favorite::MIN_PERSONS,
                Favorite::MAX_PERSONS
            ));
        }
        // すでにお気に入りなら、何もしない（二重登録を防ぐ）
        $existing = $this->favoriteRepository->findOneBy(['user' => $user, 'recipe' => $recipe]);
        if ($existing) {
            return false;
        }

        $favorite = new Favorite();
        $favorite->setUser($user);
        $favorite->setRecipe($recipe);
        $favorite->setPerson($personCount);

        try {
            $this->entityManager->persist($favorite);
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException $exception) {
            // 同時に来たリクエストで、データベースが重複を断った → ふつうの重複と同じく false を返す
            return false;
        }
        // 保存できたときだけ、「お気に入りが登録された」と知らせる
        $this->eventDispatcher->dispatch(new FavoriteCreatedEvent($user, $recipe, $personCount));   
        return true;
    }
    /**
     * Removes a recipe from the user's favorites.
     * Returns true if the favorite was removed, false if it did not exist.
     */
    public function remove(User $user, Recipe $recipe): bool
    {
        // お気に入りに入っていなければ、何もしない
        $existing = $this->favoriteRepository->findOneBy(['user' => $user, 'recipe' => $recipe]);
        if (!$existing) {
            return false;
        }

        $this->entityManager->remove($existing);
        $this->entityManager->flush();

        return true;
    }
}
