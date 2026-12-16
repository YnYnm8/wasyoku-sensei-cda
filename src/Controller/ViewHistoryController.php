<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\RecipeRepository;
use App\Service\ActivityLogService;
use Doctrine\ORM\EntityManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class ViewHistoryController extends AbstractController
{
    #[Route('/api/history', name: 'api_history_create', methods: ['POST'])]
    public function create(
        Request $request,
        RecipeRepository $recipeRepository,
        ActivityLogService $activityLogService,
    ): JsonResponse {
        // 1. 送られてきた JSON を、PHP の配列に変える
        $data = json_decode($request->getContent(), true);
        $recipeId = $data['recipeId'] ?? null;

        // 2. recipeId がない、または数字でない → 400（③のテスト）
        if (!is_int($recipeId)) {
            return $this->json(['error' => 'recipeId est obligatoire.'], 400);
        }

        // 3. そのレシピがあるか探す。なければ 400（④のテスト）
        $recipe = $recipeRepository->find($recipeId);
        if (!$recipe) {
            return $this->json(['error' => 'Recette introuvable.'], 400);
        }

        // 4. ログインしている人を取り出す
        /** @var User $user */
        $user = $this->getUser();

        // 5. 記録を保存する（②のテスト）：仕事は Service に任せる
        $activityLogService->log('recipe_viewed', $user->getId(), ['recipeId' => $recipe->getId()]);  // ③

        // 6. 成功 → 201
        return $this->json(['status' => 'created'], 201);
    }

    #[Route('/api/history', name: 'api_history_show', methods: ['GET'])]
    public function historyReference(ActivityLogService $activityLogService, RecipeRepository $recipeRepository,): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();

        // 1. 記録係に、この人の最近の閲覧を探してもらう（新しい順、20件まで）
        $logs = $activityLogService->findRecentRecipeViews($user->getId());

        // 3. 記録を、JSON にしたい形に1つずつ直す（0個なら [] のまま）
        $history = [];
        foreach ($logs as $log) {
            $recipe = $recipeRepository->find($log->getDetails()['recipeId']);
            // 写真：レシピのメディアの、最初の1つ（なければ false）
            $photo = $recipe->getMedia()->first();
            $history[] = [
                'recipeId' => $log->getDetails()['recipeId'],
                'name'     => $recipe->getName(),
                'photo'    => $photo ? $photo->getUrl() : null,
                'viewedAt' => $log->getOccurredAt()->format(\DATE_ATOM),
               
            ];
        }

        // 成功 → 200（中身が空でも 200）
        return $this->json($history, 200);
    }
}
