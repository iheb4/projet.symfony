<?php

namespace App\Controller;

use App\Enum\StatutProjet;
use App\Repository\ProjetRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(ProjetRepository $projets): Response
    {
        $publics = $projets->findPublics();

        $ouverts = array_values(array_filter($publics, static fn ($p) => $p->isOuvertAuFinancement()));
        usort($ouverts, static fn ($a, $b) => $b->getPourcentage() <=> $a->getPourcentage());

        $collecte = 0.0;
        $donneurs = [];
        foreach ($publics as $projet) {
            $collecte += $projet->getMontantCollecte();
            foreach ($projet->getSubventionsPayees() as $subvention) {
                $donneurs[$subvention->getUser()->getId()] = true;
            }
        }

        return $this->render('home/index.html.twig', [
            'projets' => \array_slice($ouverts, 0, 3),
            'stats' => [
                'collecte' => $collecte,
                'donneurs' => \count($donneurs),
                'projets' => \count($publics),
                'finances' => \count(array_filter($publics, static fn ($p) => StatutProjet::FINANCE === $p->getStatus())),
            ],
        ]);
    }
}
