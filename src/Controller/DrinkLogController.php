<?php

namespace App\Controller;

use App\Entity\DrinkLog;
use App\Entity\User;
use App\Form\DrinkLogType;
use App\Repository\StoreBubbleTeaRepository;
use App\Repository\StoreRepository;
use App\Service\PhotoSubmission;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// user have the role ROLE_USER to access this controller
#[IsGranted('ROLE_USER')]
final class DrinkLogController extends AbstractController
{
    #[Route('/diary/log/suggestions', name: 'app_diary_log_suggestions', methods: ['GET'])]
    public function suggestions(Request $request, StoreRepository $stores, StoreBubbleTeaRepository $menu): JsonResponse
    {
        $query = trim($request->query->getString('q'));
        $type = $request->query->getString('type');

        if ('store' === $type) {
            return $this->json($stores->searchForDiary($query));
        }

        $storeId = $request->query->getInt('store');
        if ('drink' !== $type || $storeId < 1) {
            return $this->json([]);
        }

        return $this->json($menu->searchAvailableForDiary($query, $storeId));
    }

    #[Route('/diary/log', name: 'app_diary_log', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        StoreRepository $stores,
        StoreBubbleTeaRepository $menu,
        PhotoSubmission $submission,
        #[CurrentUser] User $user,
        #[MapQueryParameter] ?int $drink = null,
        #[MapQueryParameter] ?int $menuItem = null,
    ): Response {
        $items = $menu->findAvailableForDiary($drink);
        $selectedItem = null !== $drink && 1 === count($items) ? $items[0] : null;
        if (null !== $menuItem) {
            $selectedItem = null;
            foreach ($items as $item) {
                if ($item->getId() === $menuItem) {
                    $selectedItem = $item;
                    break;
                }
            }
            if (null === $selectedItem) {
                throw $this->createNotFoundException('This drink is not available on the selected menu.');
            }
        }
        $log = new DrinkLog();
        $form = $this->createForm(DrinkLogType::class, $log, [
            'stores' => $stores->findBy(['inactivated_at' => null], ['name' => 'ASC']),
            'menu_items' => $items,
            'selected_item' => $selectedItem,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $item = $form->get('menuItem')->getData();
            if ($item->getStoreId()->getId() !== $form->get('store')->getData()->getId()) {
                $form->get('menuItem')->addError(new FormError('Choose a drink from the selected store.'));
            } else {
                $now = new \DateTimeImmutable();

                $log->setUser($user)
                    ->setMenuItem($item)
                    ->setConsumedAt($now)
                    ->setCreatedAt($now);
                $submission->save($log, $form->get('photo')->getData());

                return $this->redirectToRoute('app_diary');
            }
        }

        return $this->render('diary/log.html.twig', ['form' => $form, 'restrictedDrink' => null !== $drink]);
    }
}
