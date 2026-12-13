<?php

namespace App\Controller;

use App\Entity\BubbleTea;
use App\Entity\Store;
use App\Entity\StoreBubbleTea;
use App\Entity\User;
use App\Entity\Report;
use App\Enum\ReportStatus;
use App\Form\ReportType;
use App\Form\StoreMenuItemType;
use App\Repository\BubbleTeaRepository;
use App\Repository\DrinkLogRepository;
use App\Repository\StoreRepository;
use App\Repository\StoreBubbleTeaRepository;
use App\Service\DrinkDetails;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\ReportRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class ExploreController extends AbstractController
{
    #[Route('/explore/suggestions', name: 'app_explore_suggestions', methods: ['GET'])]
    public function suggestions(Request $request, StoreRepository $stores, BubbleTeaRepository $drinks, #[CurrentUser] User $user): JsonResponse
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

        foreach ($drinks->searchForExplore($query, $user) as $drink) {
            $results[] = [
                'label' => $drink['label'],
                'type' => 'Bubble tea',
                'url' => $this->generateUrl('app_explore_drink', ['id' => $drink['id']]),
            ];
        }

        return $this->json($results);
    }

    #[Route('/explore/drink-suggestions', name: 'app_explore_drink_suggestions', methods: ['GET'])]
    public function drinkSuggestions(Request $request, BubbleTeaRepository $drinks, #[CurrentUser] User $user): JsonResponse
    {
        $query = trim($request->query->getString('q'));

        if ('' === $query) {
            return $this->json([]);
        }

        return $this->json($drinks->searchForExplore($query, $user));
    }

    #[Route('/explore/{tab}', name: 'app_explore', requirements: ['tab' => 'stores|drinks'], defaults: ['tab' => 'stores'], methods: ['GET'])]
    public function index(string $tab, StoreRepository $stores, BubbleTeaRepository $drinks, #[CurrentUser] User $user): Response
    {
        $active = ['inactivated_at' => null];

        return $this->render('explore/index.html.twig', [
            'tab' => $tab,
            'stores' => 'stores' === $tab ? $stores->findBy($active, ['name' => 'ASC']) : [],
            'drinks' => 'drinks' === $tab ? $drinks->findForExplore($user) : [],
            'storeCount' => $stores->count($active),
            'drinkCount' => 'drinks' === $tab ? $drinks->countForExplore($user) : $drinks->count($active),

        ]);
    }

    #[Route('/explore/drinks/{id}', name: 'app_explore_drink', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function drink(
        Request $request,
        BubbleTea $drink,
        DrinkDetails $details,
        StoreBubbleTeaRepository $menu,
        #[CurrentUser] User $user,
        #[MapQueryParameter] ?int $menuItem = null,
    ): Response
    {
        if ($drink->getInactivatedAt() instanceof \DateTimeImmutable) {
            throw $this->createNotFoundException();
        }

        $referer = $request->headers->get('referer', '');
        $refererHost = parse_url($referer, PHP_URL_HOST);
        $refererPath = parse_url($referer, PHP_URL_PATH);
        $storeBackUrl = null;
        $selectedMenuItemId = null;
        if (null !== $menuItem) {
            $item = $menu->find($menuItem);
            if (null === $item || $item->getBubbleTea()?->getId() !== $drink->getId()
                || null === $item->getStoreId() || null !== $item->getStoreId()->getInactivatedAt()) {
                throw $this->createNotFoundException();
            }
            $selectedMenuItemId = $item->getId();
            $storeBackUrl = $this->generateUrl('app_explore_store', ['id' => $item->getStoreId()->getId()]);
        }

        if (
            null === $storeBackUrl
            && (!is_string($refererHost) || $refererHost === $request->getHost())
            && is_string($refererPath)
            && preg_match('#^/explore/stores/(\d+)/?$#', $refererPath, $matches)
        ) {
            $storeBackUrl = $this->generateUrl('app_explore_store', ['id' => $matches[1]]);
        }

        return $this->render('explore/drink.html.twig', [
            'drink' => $drink,
            'details' => $details->forDrink($drink, $user->getId()),
            'storeBackUrl' => $storeBackUrl,
            'selectedMenuItemId' => $selectedMenuItemId,
            'reportForm' => $this->createForm(ReportType::class, new Report())->createView(),
        ]);
    }

    #[Route('/explore/stores/{id}', name: 'app_explore_store', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function store(Store $store, DrinkLogRepository $logs): Response
    {
        if ($store->getInactivatedAt() instanceof \DateTimeImmutable) {
            throw $this->createNotFoundException();
        }

        return $this->render('explore/store.html.twig', [
            'store' => $store,
            'ratings' => $logs->getAverageRatings($store->getId()),
            'reportForm' => $this->createForm(ReportType::class, new Report())->createView(),
            'form' => $this->createForm(
                StoreMenuItemType::class,
                new StoreBubbleTea()->setStoreId($store)->setIsAvailable(true),
                ['include_availability' => false],
            ),
        ]);
    }

    #[Route('/explore/drinks/{id}/report', name: 'app_explore_drink_report', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function reportDrink(Request $request, BubbleTea $drink, ReportRepository $reports, EntityManagerInterface $em): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('You must be logged in to report a drink.');
        }

        if ($reports->existsForAuthorAndBubbleTea($user, $drink)) {
            $this->addFlash('warning', 'You have already reported this drink.');
        } else {
            $this->submitReport($request, $em, new Report()->setAuthor($user)->setBubbleTea($drink));
        }

        return $this->redirectToRoute('app_explore_drink', ['id' => $drink->getId()]);
    }

    #[Route('/explore/stores/{id}/report', name: 'app_explore_store_report', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function reportStore(Request $request, Store $store, ReportRepository $reports, EntityManagerInterface $em): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('You must be logged in to report a store.');
        }

        if ($reports->existsForAuthorAndStore($user, $store)) {
            $this->addFlash('warning', 'You have already reported this store.');
        } else {
            $this->submitReport($request, $em, new Report()->setAuthor($user)->setStore($store));
        }

        return $this->redirectToRoute('app_explore_store', ['id' => $store->getId()]);
    }

    private function submitReport(Request $request, EntityManagerInterface $em, Report $report): void
    {
        $report->setCreatedAt(new \DateTimeImmutable())->setStatus(ReportStatus::Pending);

        $form = $this->createForm(ReportType::class, $report);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid() && $report->hasExactlyOneTarget()) {
            $em->persist($report);
            $em->flush();
            $this->addFlash('report_success', 'Thank you. Your report has been sent for review.');

            return;
        }

        $this->addFlash('warning', 'Your report could not be sent. Please choose a reason.');
    }
}
