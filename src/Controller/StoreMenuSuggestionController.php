<?php

namespace App\Controller;

use App\Entity\Report;
use App\Entity\Store;
use App\Entity\StoreBubbleTea;
use App\Form\ReportType;
use App\Form\StoreMenuItemType;
use App\Repository\DrinkLogRepository;
use App\Repository\StoreBubbleTeaRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class StoreMenuSuggestionController extends AbstractController
{
    #[Route('/explore/stores/{id}/menu', name: 'app_explore_store_add_drink', requirements: ['id' => '\\d+'], methods: ['GET', 'POST'])]
    public function add(
        Store $store,
        Request $request,
        StoreBubbleTeaRepository $items,
        DrinkLogRepository $logs,
        EntityManagerInterface $entityManager,
    ): Response {
        if ($store->getInactivatedAt() instanceof \DateTimeImmutable) {
            throw $this->createNotFoundException();
        }

        $item = new StoreBubbleTea()->setStoreId($store)->setIsAvailable(true);
        $form = $this->createForm(StoreMenuItemType::class, $item, ['include_availability' => false]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && !$store->getCurrency() instanceof \App\Entity\Currency) {
            $form->addError(new FormError('This store has no currency set, so a menu item cannot be added yet.'));
        }

        if ($form->isSubmitted() && $form->isValid()) {
            if (null !== $items->findOneBy(['store_id' => $store, 'bubbleTea' => $item->getBubbleTea()])) {
                $form->get('bubbleTea')->addError(new FormError('This drink is already on this menu.'));
            } else {
                $item->setCreatedAt(new \DateTimeImmutable());
                $entityManager->persist($item);
                $entityManager->flush();
                $this->addFlash('success', 'Drink added to the store menu.');

                return $this->redirectToRoute('app_explore_store', ['id' => $store->getId()]);
            }
        }

        return $this->render('explore/store.html.twig', [
            'store' => $store,
            'ratings' => $logs->getAverageRatings($store->getId()),
            'reportForm' => $this->createForm(ReportType::class, new Report())->createView(),
            'form' => $form,
        ]);
    }
}
