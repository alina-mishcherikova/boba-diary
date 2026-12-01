<?php

namespace App\Controller;

use App\Entity\Store;
use App\Entity\User;
use App\Form\StoreType;
use App\Service\PhotoSubmission;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class StoreController extends AbstractController
{
    #[Route('/store', name: 'app_store', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function newStore(Request $request, PhotoSubmission $submission, #[CurrentUser] User $user): Response
    {
        $store = new Store();

        $form = $this->createForm(StoreType::class, $store);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $store->setCreatedAt(new \DateTimeImmutable());
            $store->setCreatedBy($user);

            $submission->save($store, $form->get('photo')->getData());
            $this->addFlash('success', 'Store added to the catalog.');

            return $this->redirectToRoute('app_explore');
        }

        return $this->render('location/form.html.twig', [
            'form' => $form,
        ]);
    }
}
