<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\BubbleTeaRepository;
use App\Repository\DrinkLogRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class ProfileController extends AbstractController
{
    #[Route('/profile', name: 'app_profile', methods: ['GET'])]
    public function index(
        #[CurrentUser] User $user,
        DrinkLogRepository $drinkLogs,
        BubbleTeaRepository $drinks,
        #[MapQueryParameter(options: ['min_range' => 1])] int $addedPage = 1,
    ): Response
    {
        $userId = $user->getId();
        $criteria = ['created_by' => $user];
        $addedTotal = $drinks->count($criteria);
        $addedPages = max(1, (int) ceil($addedTotal / 5));
        $addedPage = min($addedPage, $addedPages);

        return $this->render('profile/index.html.twig', [
            'bubbleTeas' => $drinks->findBy($criteria, ['created_at' => 'DESC', 'id' => 'DESC'], 5, ($addedPage - 1) * 5),
            'addedTotal' => $addedTotal,
            'addedPage' => $addedPage,
            'addedPages' => $addedPages,
            'recentEntries' => $drinkLogs->findEntriesForUser($userId, limit: 4),
            'stats' => $drinkLogs->getProfileStats($userId),
        ]);
    }
}
