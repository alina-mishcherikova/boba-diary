<?php

namespace App\Controller;

use App\Entity\BubbleTea;
use App\Entity\Store;
use App\Entity\StoreBubbleTea;
use App\Entity\User;
use App\Form\StoreMenuItemType;
use App\Repository\BubbleTeaRepository;
use App\Repository\DrinkLogRepository;
use App\Repository\StoreRepository;
use App\Service\DrinkDetails;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class ExploreController extends AbstractController
{
    #[Route('/explore/suggestions', name: 'app_explore_suggestions', methods: ['GET'])]
    public function suggestions(Request $request, StoreRepository $stores, BubbleTeaRepository $drinks): JsonResponse
    {
        $query = trim($request->query->getString('q'));
        $results = [];

        foreach ($stores->searchForDiary($query) as $store) {
            $results[] = [
                'label' => $store['label'],
                'type' => 'Store',
                'url' => $this->generateUrl('app_explore_store', ['id' => $store['id']]),
            ];
        }

        foreach ($drinks->searchForExplore($query) as $drink) {
            $results[] = [
                'label' => $drink['label'],
                'type' => 'Bubble tea',
                'url' => $this->generateUrl('app_explore_drink', ['id' => $drink['id']]),
            ];
        }

        return $this->json($results);
    }

    #[Route('/explore/drink-suggestions', name: 'app_explore_drink_suggestions', methods: ['GET'])]
    public function drinkSuggestions(Request $request, BubbleTeaRepository $drinks): JsonResponse
    {
        $query = trim($request->query->getString('q'));

        if ('' === $query) {
            return $this->json([]);
        }

        return $this->json($drinks->searchForExplore($query));
    }

    #[Route('/explore/{tab}', name: 'app_explore', defaults: ['tab' => 'stores'], requirements: ['tab' => 'stores|drinks'], methods: ['GET'])]
    public function index(string $tab, StoreRepository $stores, BubbleTeaRepository $drinks, DrinkLogRepository $logs): Response
    {
        $active = ['inactivated_at' => null];

        return $this->render('explore/index.html.twig', [
            'tab' => $tab,
            'stores' => 'stores' === $tab ? $stores->findBy($active, ['name' => 'ASC']) : [],
            'drinks' => 'drinks' === $tab ? $drinks->findBy($active, ['name' => 'ASC']) : [],
            'storeCount' => $stores->count($active),
            'drinkCount' => $drinks->count($active),

        ]);
    }

    #[Route('/explore/drinks/{id}', name: 'app_explore_drink', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function drink(Request $request, BubbleTea $drink, DrinkDetails $details, #[CurrentUser] User $user): Response
    {
        if (null !== $drink->getInactivatedAt()) {
            throw $this->createNotFoundException();
        }

        $referer = $request->headers->get('referer', '');
        $refererHost = parse_url($referer, PHP_URL_HOST);
        $refererPath = parse_url($referer, PHP_URL_PATH);
        $storeBackUrl = null;

        if (
            (!is_string($refererHost) || $refererHost === $request->getHost())
            && is_string($refererPath)
            && preg_match('#^/explore/stores/(\d+)/?$#', $refererPath, $matches)
        ) {
            $storeBackUrl = $this->generateUrl('app_explore_store', ['id' => $matches[1]]);
        }

        return $this->render('explore/drink.html.twig', [
            'drink' => $drink,
            'details' => $details->forDrink($drink, $user->getId()),
            'storeBackUrl' => $storeBackUrl,
        ]);
    }

    #[Route('/explore/stores/{id}', name: 'app_explore_store', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function store(Store $store, DrinkLogRepository $logs): Response
    {
        if (null !== $store->getInactivatedAt()) {
            throw $this->createNotFoundException();
        }

        return $this->render('explore/store.html.twig', [
            'store' => $store,
            'ratings' => $logs->getAverageRatings($store->getId()),
            'form' => $this->createForm(
                StoreMenuItemType::class,
                (new StoreBubbleTea())->setStoreId($store)->setIsAvailable(true),
                ['include_availability' => false],
            ),
        ]);
    }
}
