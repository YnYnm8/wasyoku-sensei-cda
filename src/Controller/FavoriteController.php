<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\FavoriteRepository;
use App\Entity\Recipe;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\User;
use App\Service\FavoriteService;
// （上の use に、この2行を足す。EntityManagerInterface と Favorite の use は、使わなくなるので消してよい）

#[Route('/favorite')]
#[IsGranted('ROLE_USER')]
final class FavoriteController extends AbstractController
{
    /**
     * Lists the current user's favorite recipes.
     */
    #[Route('', name: 'app_favorite_index', methods: ['GET'])]
    public function index(FavoriteRepository $favoriteRepository): Response
    {
        $favorites = $favoriteRepository->findBy(['user' => $this->getUser()]);

        return $this->render('favorite/index.html.twig', [
            'favorites' => $favorites,
            'totalCount' => count($favorites),
        ]);
    }



    /**
     * Adds a recipe to the current user's favorites.
     */
    #[Route('/{id}/add', name: 'app_favorite_add', methods: ['POST'])]
    public function addFavorite(Recipe $recipe, FavoriteService $favoriteService, Request $request): Response
    {
        // 1. CSRF トークンを確かめる（HTTP の仕事なので Controller に残す）
        if (!$this->isCsrfTokenValid('add_favorite' . $recipe->getId(), $request->getPayload()->getString('_token'))) {
            return $this->redirectToRoute('app_recipe_index');
        }

        /** @var User $user */
        $user = $this->getUser();
        $personCount = $request->request->getInt('person_count', 1);

        // 2. お気に入りのルールは Service に任せる
        try {
            $created = $favoriteService->add($user, $recipe, $personCount);
        } catch (\InvalidArgumentException $exception) {
            // ルールに合わなかった（人数が 1〜10 の外）→ メッセージを出して、レシピのページに戻す
            $this->addFlash('error', $exception->getMessage());

            return $this->redirectToRoute('app_recipe_show', ['id' => $recipe->getId()]);
        }

        // 3. 新しく作ったときだけ、ポップアップの情報を用意する（画面の仕事）
        if ($created) {
            $mainPhoto = $recipe->getMedia()->filter(fn($m) => $m->getStepOrder() === null)->first();

            $this->addFlash('favori_added', [
                'id' => $recipe->getId(),
                'name' => $recipe->getName(),
                'personCount' => $personCount,
                'photoUrl' => $mainPhoto ? $mainPhoto->getUrl() : null,
            ]);
        }

        return $this->redirectToRoute('app_recipe_index');
    }

    /**
     * Removes a recipe from the current user's favorites.
     */
    #[Route('/{id}/remove', name: 'app_favorite_remove', methods: ['POST'])]
    public function removeFavorite(Recipe $recipe, FavoriteService $favoriteService, Request $request): Response
    {
        // 1. CSRF トークンを確かめる
        if (!$this->isCsrfTokenValid('delete_favorite' . $recipe->getId(), $request->getPayload()->getString('_token'))) {
            return $this->redirectToRoute('app_recipe_index');
        }

        /** @var User $user */
        $user = $this->getUser();

        // 2. お気に入りから外すのは Service に任せる
        $favoriteService->remove($user, $recipe);

        return $this->redirectToRoute('app_recipe_index');
    }
}