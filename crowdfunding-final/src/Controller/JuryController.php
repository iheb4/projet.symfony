<?php

namespace App\Controller;

use App\Entity\Projet;
use App\Entity\User;
use App\Enum\StatutProjet;
use App\Form\EvaluationType;
use App\Repository\ProjetRepository;
use App\Security\Voter\ProjetVoter;
use App\Service\ProjetWorkflow;
use App\Service\RegleMetierException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/jury')]
#[IsGranted('ROLE_JURY')]
class JuryController extends AbstractController
{
    #[Route('', name: 'app_jury', methods: ['GET'])]
    public function index(#[CurrentUser] User $user, ProjetRepository $projets): Response
    {
        $traites = array_values(array_filter(
            $projets->findAllComplets(),
            static fn (Projet $p): bool => $p->getJury() === $user->getEquipe() && StatutProjet::EN_ATTENTE !== $p->getStatus(),
        ));

        return $this->render('jury/index.html.twig', [
            'enAttente' => $projets->findByStatut(StatutProjet::EN_ATTENTE),
            'traites' => $traites,
        ]);
    }

    #[Route('/{id}', name: 'app_jury_evaluer', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function evaluer(Projet $projet, #[CurrentUser] User $user, Request $request, ProjetWorkflow $workflow): Response
    {
        if (!$this->isGranted(ProjetVoter::EVALUER, $projet)) {
            $this->addFlash('info', 'Ce projet n’est plus en attente d’évaluation.');

            return $this->redirectToRoute('app_jury');
        }

        $form = $this->createForm(EvaluationType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $note = (int) $form->get('note')->getData();
            $commentaire = trim((string) $form->get('commentaire')->getData());
            try {
                if ($form->get('approuver')->isClicked()) {
                    $workflow->approuver($projet, $user, $note, $commentaire);
                    $this->addFlash('success', sprintf('« %s » est approuvé : la collecte est ouverte.', $projet->getTitre()));
                } else {
                    $workflow->refuser($projet, $user, $note, $commentaire);
                    $this->addFlash('success', sprintf('« %s » est refusé. L’équipe peut le corriger et le renvoyer.', $projet->getTitre()));
                }
            } catch (RegleMetierException $e) {
                $this->addFlash('error', $e->getMessage());
            }

            return $this->redirectToRoute('app_jury');
        }

        return $this->render('jury/evaluer.html.twig', ['projet' => $projet, 'form' => $form]);
    }
}
