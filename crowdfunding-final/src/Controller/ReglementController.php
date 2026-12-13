<?php

namespace App\Controller;

use App\Entity\Subvention;
use App\Entity\User;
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

#[Route('/remboursements')]
#[IsGranted('ROLE_DEV')]
class ReglementController extends AbstractController
{
    #[Route('', name: 'app_reglements', methods: ['GET'])]
    public function index(#[CurrentUser] User $user, SubventionRepository $subventions): Response
    {
        $credits = $subventions->findCreditsARembourser($user->getEquipe());

        $historique = [];
        foreach ($credits as $credit) {
            foreach ($credit->getReglements() as $reglement) {
                $historique[] = $reglement;
            }
        }
        usort($historique, static fn ($a, $b) => $b->getDateReglement() <=> $a->getDateReglement());

        return $this->render('reglement/index.html.twig', [
            'credits' => $credits,
            'historique' => $historique,
            'total' => array_sum(array_map(static fn ($s) => (float) $s->getMontant(), $credits)),
            'rembourse' => array_sum(array_map(static fn ($s) => $s->getMontantRembourse(), $credits)),
            'reste' => array_sum(array_map(static fn ($s) => $s->getResteARembourser(), $credits)),
        ]);
    }

    #[Route('/{id}', name: 'app_reglement_new', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsCsrfTokenValid('action')]
    public function rembourser(Subvention $subvention, #[CurrentUser] User $user, Request $request, Financement $financement): Response
    {
        $saisie = str_replace(',', '.', trim((string) $request->request->get('montant', '')));

        if (!is_numeric($saisie)) {
            $this->addFlash('error', 'Saisissez un montant en chiffres.');

            return $this->redirectToRoute('app_reglements');
        }

        try {
            $reglement = $financement->rembourser($subvention, $user, (float) $saisie);
            $this->addFlash('success', sprintf(
                'Règlement de %s enregistré (référence %s).',
                Money::format($reglement->getMontantReg()),
                $reglement->getReference(),
            ));
        } catch (RegleMetierException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_reglements');
    }
}
