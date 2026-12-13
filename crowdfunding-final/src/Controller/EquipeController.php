<?php

namespace App\Controller;

use App\Entity\TypeEquipe;
use App\Entity\User;
use App\Form\EquipeType;
use App\Repository\ProjetRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class EquipeController extends AbstractController
{
    #[Route('/equipe', name: 'app_equipe', methods: ['GET', 'POST'])]
    public function show(#[CurrentUser] User $user, Request $request, ProjetRepository $projets, EntityManagerInterface $em): Response
    {
        $equipe = $user->getEquipe();
        $estDev = $equipe->estDeType(TypeEquipe::DEV);

        $form = null;
        $status = 200;
        if ($estDev) {
            $form = $this->createForm(EquipeType::class, $equipe);
            $form->handleRequest($request);
            if ($form->isSubmitted() && $form->isValid()) {
                $em->flush();
                $this->addFlash('success', 'Équipe mise à jour.');

                return $this->redirectToRoute('app_equipe');
            }
            if ($form->isSubmitted()) {
                $status = 422;
            }
        }

        $vue = $form?->createView();
        if (422 === $status) {
            $em->refresh($equipe);
        }

        return $this->render('equipe/show.html.twig', [
            'equipe' => $equipe,
            'membres' => $equipe->getMembres(),
            'projets' => $estDev ? $projets->findByEquipe($equipe) : [],
            'form' => $vue,
        ], new Response(null, $status));
    }
}
