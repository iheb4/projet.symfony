<?php

namespace App\Controller;

use App\Entity\Subvention;
use App\Entity\User;
use App\Form\PaiementType;
use App\Repository\SubventionRepository;
use App\Service\Financement;
use App\Service\Money;
use App\Service\RegleMetierException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/subventions')]
#[IsGranted('ROLE_DONNEUR')]
class SubventionController extends AbstractController
{
    #[Route('', name: 'app_subventions', methods: ['GET'])]
    public function index(#[CurrentUser] User $user, SubventionRepository $subventions): Response
    {
        return $this->render('subvention/index.html.twig', [
            'subventions' => $subventions->findByUser($user),
        ]);
    }

    #[Route('/{id}/paiement', name: 'app_paiement', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function paiement(Subvention $subvention, #[CurrentUser] User $user, Request $request, Financement $financement): Response
    {
        $this->verifierProprietaire($subvention, $user);
        if ($subvention->isPayee()) {
            return $this->redirectToRoute('app_subventions');
        }

        $form = $this->createForm(PaiementType::class);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $paiement = $financement->payer($subvention, $form->get('methode')->getData());
                $this->addFlash('success', sprintf(
                    'Paiement de %s confirmé (référence %s). Merci pour votre soutien !',
                    Money::format($paiement->getMontant()),
                    $paiement->getReference(),
                ));

                return $this->redirectToRoute('app_projet_show', ['id' => $subvention->getProjet()->getId()]);
            } catch (RegleMetierException $e) {
                $this->addFlash('error', $e->getMessage());

                return $this->redirectToRoute('app_subventions');
            }
        }

        return $this->render('subvention/paiement.html.twig', [
            'subvention' => $subvention,
            'projet' => $subvention->getProjet(),
            'form' => $form,
        ]);
    }

    #[Route('/{id}/annuler', name: 'app_subvention_cancel', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsCsrfTokenValid('action')]
    public function annuler(Subvention $subvention, #[CurrentUser] User $user, Financement $financement): Response
    {
        $this->verifierProprietaire($subvention, $user);
        try {
            $financement->annuler($subvention);
            $this->addFlash('success', 'Engagement annulé.');
        } catch (RegleMetierException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_subventions');
    }

    private function verifierProprietaire(Subvention $subvention, User $user): void
    {
        if ($subvention->getUser() !== $user) {
            throw $this->createNotFoundException();
        }
    }
}
