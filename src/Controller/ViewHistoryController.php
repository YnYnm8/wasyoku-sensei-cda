<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\RecipeRepository;
use App\Service\ActivityLogService;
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
            return $this->json(['error' => 'recipeId est obligatoire.'],400);   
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
        return $this->json(['status' => 'created'],201);                        
    }
}