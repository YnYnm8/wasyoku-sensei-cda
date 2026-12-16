<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/history')]                      // ① ページの住所
#[IsGranted('ROLE_USER')]              // ログインしている人だけ
final class HistoryController extends AbstractController
{
    #[Route('', name: 'app_history_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('history/index.html.twig');  // ② 表示する Twig のファイル
    }
}