<?php

namespace App\Controller;

use App\Entity\User;
use App\Enum\StatutProjet;
use App\Repository\ProjetRepository;
use App\Repository\SubventionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class DashboardController extends AbstractController
{
    #[Route('/tableau-de-bord', name: 'app_dashboard', methods: ['GET'])]
    public function index(#[CurrentUser] User $user, ProjetRepository $projets, SubventionRepository $subventions): Response
    {
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_admin');
        }
        if ($this->isGranted('ROLE_JURY')) {
            return $this->redirectToRoute('app_jury');
        }

        if ($this->isGranted('ROLE_DEV')) {
            $mesProjets = $projets->findByEquipe($user->getEquipe());
            $credits = $subventions->findCreditsARembourser($user->getEquipe());

            return $this->render('dashboard/developpeur.html.twig', [
                'projets' => $mesProjets,
                'collecte' => array_sum(array_map(static fn ($p) => $p->getMontantCollecte(), $mesProjets)),
                'aRembourser' => array_sum(array_map(static fn ($s) => $s->getResteARembourser(), $credits)),
                'brouillons' => \count(array_filter($mesProjets, static fn ($p) => StatutProjet::BROUILLON === $p->getStatus())),
            ]);
        }

        $mesSubventions = $subventions->findByUser($user);
        $ouverts = $projets->findPublics('', 'ouverts');

        return $this->render('dashboard/donneur.html.twig', [
            'subventions' => $mesSubventions,
            'enAttente' => array_values(array_filter($mesSubventions, static fn ($s) => !$s->isPayee())),
            'donne' => array_sum(array_map(static fn ($s) => $s->isPayee() && !$s->isCredit() ? (float) $s->getMontant() : 0, $mesSubventions)),
            'prete' => array_sum(array_map(static fn ($s) => $s->isPayee() && $s->isCredit() ? (float) $s->getMontant() : 0, $mesSubventions)),
            'aRecevoir' => array_sum(array_map(static fn ($s) => $s->getResteARembourser(), $mesSubventions)),
            'projets' => \array_slice($ouverts, 0, 3),
        ]);
    }
}
