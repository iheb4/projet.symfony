<?php

namespace App\Controller\Admin;

use App\Entity\Equipe;
use App\Entity\Message;
use App\Entity\Projet;
use App\Entity\Review;
use App\Entity\User;
use App\Enum\StatutProjet;
use App\Enum\TypeSubvention;
use App\Form\EquipeType;
use App\Repository\EquipeRepository;
use App\Repository\ProjetRepository;
use App\Repository\ReglementRepository;
use App\Repository\ReviewRepository;
use App\Repository\SubventionRepository;
use App\Repository\UserRepository;
use App\Service\ProjetWorkflow;
use App\Service\RegleMetierException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class AdminController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    #[Route('', name: 'app_admin', methods: ['GET'])]
    public function index(ProjetRepository $projets, UserRepository $users, EquipeRepository $equipes, SubventionRepository $subventions): Response
    {
        $tous = $projets->findAllComplets();

        $don = 0.0;
        $credit = 0.0;
        $rembourse = 0.0;
        foreach ($subventions->findAllComplets() as $subvention) {
            if (!$subvention->isPayee()) {
                continue;
            }
            if (TypeSubvention::CREDIT === $subvention->getTypeSubvention()) {
                $credit += (float) $subvention->getMontant();
                $rembourse += $subvention->getMontantRembourse();
            } else {
                $don += (float) $subvention->getMontant();
            }
        }

        $parStatut = [];
        foreach (StatutProjet::cases() as $statut) {
            $parStatut[] = [
                'statut' => $statut,
                'nombre' => \count(array_filter($tous, static fn (Projet $p) => $p->getStatus() === $statut)),
            ];
        }

        $financement = [];
        foreach ($tous as $projet) {
            if ($projet->isApprouved()) {
                $financement[] = [
                    'projet' => $projet,
                    'don' => $projet->getMontantDon(),
                    'credit' => $projet->getMontantCredit(),
                    'objectif' => (float) $projet->getMontant(),
                ];
            }
        }
        usort($financement, static fn ($a, $b) => $b['objectif'] <=> $a['objectif']);

        return $this->render('admin/index.html.twig', [
            'nbUtilisateurs' => $users->count([]),
            'nbEquipes' => $equipes->count([]),
            'nbProjets' => \count($tous),
            'don' => $don,
            'credit' => $credit,
            'rembourse' => $rembourse,
            'parStatut' => $parStatut,
            'financement' => $financement,
            'enAttente' => array_values(array_filter($tous, static fn (Projet $p) => StatutProjet::EN_ATTENTE === $p->getStatus())),
        ]);
    }

    /* ---------------------------- Utilisateurs --------------------------- */

    #[Route('/utilisateurs', name: 'app_admin_utilisateurs', methods: ['GET'])]
    public function utilisateurs(UserRepository $users, EquipeRepository $equipes): Response
    {
        return $this->render('admin/utilisateurs.html.twig', [
            'utilisateurs' => $users->findAllAvecEquipe(),
            'equipes' => $equipes->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/utilisateurs/{id}/equipe', name: 'app_admin_utilisateur_equipe', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsCsrfTokenValid('action')]
    public function changerEquipe(User $utilisateur, #[CurrentUser] User $admin, Request $request, EquipeRepository $equipes): Response
    {
        $equipe = $equipes->find($request->request->getInt('equipe'));

        if ($utilisateur === $admin) {
            $this->addFlash('error', 'Vous ne pouvez pas changer votre propre équipe.');
        } elseif (null === $equipe) {
            $this->addFlash('error', 'Équipe introuvable.');
        } else {
            $utilisateur->setEquipe($equipe);
            $this->em->flush();
            $this->addFlash('success', sprintf('%s fait maintenant partie de « %s ».', $utilisateur->getNomComplet(), $equipe->getNom()));
        }

        return $this->redirectToRoute('app_admin_utilisateurs');
    }

    /** Ferme les sessions d'un compte et annule ses jetons. */
    #[Route('/utilisateurs/{id}/sessions', name: 'app_admin_utilisateur_sessions', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsCsrfTokenValid('action')]
    public function fermerSessions(User $utilisateur): Response
    {
        $utilisateur->revoquerSessions();
        $this->em->flush();
        $this->addFlash('success', sprintf('%s devra se reconnecter.', $utilisateur->getNomComplet()));

        return $this->redirectToRoute('app_admin_utilisateurs');
    }

    /** Oblige tout le monde à se reconnecter, administrateur compris. */
    #[Route('/sessions/fermer', name: 'app_admin_sessions_fermer', methods: ['POST'])]
    #[IsCsrfTokenValid('action')]
    public function fermerToutesLesSessions(): Response
    {
        foreach ($this->em->getRepository(User::class)->findAll() as $utilisateur) {
            $utilisateur->revoquerSessions();
        }
        $this->em->flush();

        return $this->redirectToRoute('app_admin_utilisateurs');
    }

    #[Route('/utilisateurs/{id}/supprimer', name: 'app_admin_utilisateur_supprimer', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsCsrfTokenValid('action')]
    public function supprimerUtilisateur(User $utilisateur, #[CurrentUser] User $admin): Response
    {
        if ($utilisateur === $admin) {
            $this->addFlash('error', 'Vous ne pouvez pas supprimer votre propre compte.');
        } elseif (!$utilisateur->getProjets()->isEmpty() || !$utilisateur->getSubventions()->isEmpty()
            || $this->em->getRepository(Review::class)->count(['auteur' => $utilisateur]) > 0) {
            $this->addFlash('error', 'Ce compte a des projets, des subventions ou des avis : il ne peut pas être supprimé.');
        } else {
            $messages = $this->em->getRepository(Message::class);
            foreach ([...$messages->findBy(['expediteur' => $utilisateur]), ...$messages->findBy(['destinataire' => $utilisateur])] as $message) {
                $this->em->remove($message);
            }
            $this->em->remove($utilisateur);
            $this->em->flush();
            $this->addFlash('success', 'Compte supprimé.');
        }

        return $this->redirectToRoute('app_admin_utilisateurs');
    }

    /* ------------------------------- Équipes ------------------------------ */

    #[Route('/equipes', name: 'app_admin_equipes', methods: ['GET', 'POST'])]
    public function equipes(Request $request, EquipeRepository $equipes): Response
    {
        $equipe = new Equipe();
        $form = $this->createForm(EquipeType::class, $equipe, ['choisir_type' => true]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($equipe);
            $this->em->flush();
            $this->addFlash('success', sprintf('Équipe « %s » créée.', $equipe->getNom()));

            return $this->redirectToRoute('app_admin_equipes');
        }

        $liste = $equipes->findBy([], ['nom' => 'ASC']);
        $admin = $this->getUser();
        $raisons = [];
        foreach ($liste as $e) {
            $raisons[$e->getId()] = $admin instanceof User ? $this->raisonNonSupprimable($e, $admin) : null;
        }

        return $this->render('admin/equipes.html.twig', [
            'equipes' => $liste,
            'raisons' => $raisons,
            'form' => $form,
        ]);
    }

    #[Route('/equipes/{id}/modifier', name: 'app_admin_equipe_modifier', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function modifierEquipe(Equipe $equipe, Request $request, #[CurrentUser] User $admin, EquipeRepository $equipes): Response
    {
        $form = $this->createForm(EquipeType::class, $equipe);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();
            $this->addFlash('success', 'Équipe mise à jour.');

            return $this->redirectToRoute('app_admin_equipes');
        }

        return $this->render('admin/equipe_modifier.html.twig', [
            'equipe' => $equipe,
            'form' => $form,
            'raison' => $this->raisonNonSupprimable($equipe, $admin),
            'destinations' => $this->destinations($equipe, $equipes),
        ]);
    }

    #[Route('/equipes/{id}/supprimer', name: 'app_admin_equipe_supprimer', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsCsrfTokenValid('action')]
    public function supprimerEquipe(Equipe $equipe, Request $request, #[CurrentUser] User $admin, EquipeRepository $equipes): Response
    {
        $raison = $this->raisonNonSupprimable($equipe, $admin);
        if (null !== $raison) {
            $this->addFlash('error', $raison);

            return $this->redirectToRoute('app_admin_equipe_modifier', ['id' => $equipe->getId()]);
        }

        $membres = $equipe->getMembres()->toArray();
        $destination = null;
        if ([] !== $membres) {
            $destination = $equipes->find($request->request->getInt('destination'));
            if (null === $destination || !in_array($destination, $this->destinations($equipe, $equipes), true)) {
                $this->addFlash('error', 'Choisissez l’équipe qui accueillera ses membres.');

                return $this->redirectToRoute('app_admin_equipe_modifier', ['id' => $equipe->getId()]);
            }
            foreach ($membres as $membre) {
                $membre->setEquipe($destination);
            }
        }

        $nom = $equipe->getNom();
        $this->em->remove($equipe);
        $this->em->flush();
        $this->addFlash('success', null === $destination
            ? sprintf('Équipe « %s » supprimée.', $nom)
            : sprintf('Équipe « %s » supprimée. %d membre(s) déplacé(s) vers « %s ».', $nom, count($membres), $destination->getNom()));

        return $this->redirectToRoute('app_admin_equipes');
    }

    /** Pourquoi une équipe ne peut pas être supprimée (null : elle peut l'être). */
    private function raisonNonSupprimable(Equipe $equipe, User $admin): ?string
    {
        if (EquipeRepository::COMMUNAUTE === $equipe->getNom()) {
            return 'Cette équipe accueille les nouveaux donneurs : elle ne peut pas être supprimée.';
        }
        if ($equipe->getMembres()->contains($admin)) {
            return 'Vous faites partie de cette équipe : elle ne peut pas être supprimée.';
        }
        if (!$equipe->getProjets()->isEmpty() || !$equipe->getProjetsApprouves()->isEmpty() || !$equipe->getReglements()->isEmpty()) {
            return 'Cette équipe a des projets ou des règlements : elle ne peut pas être supprimée.';
        }

        return null;
    }

    /**
     * Équipes du même type qui peuvent accueillir les membres (leur rôle ne change pas).
     *
     * @return list<Equipe>
     */
    private function destinations(Equipe $equipe, EquipeRepository $equipes): array
    {
        return array_values(array_filter(
            $equipes->requeteParType((string) $equipe->getTypeEquipe()?->getCode())->getQuery()->getResult(),
            static fn (Equipe $e) => $e !== $equipe,
        ));
    }

    /* ------------------------------- Projets ------------------------------ */

    #[Route('/projets', name: 'app_admin_projets', methods: ['GET'])]
    public function projets(ProjetRepository $projets): Response
    {
        return $this->render('admin/projets.html.twig', ['projets' => $projets->findAllComplets()]);
    }

    #[Route('/projets/{id}/cloturer', name: 'app_admin_projet_cloturer', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsCsrfTokenValid('action')]
    public function cloturer(Projet $projet, ProjetWorkflow $workflow): Response
    {
        try {
            $workflow->cloturer($projet);
            $this->addFlash('success', 'Projet clôturé.');
        } catch (RegleMetierException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_admin_projets');
    }

    #[Route('/projets/{id}/supprimer', name: 'app_admin_projet_supprimer', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsCsrfTokenValid('action')]
    public function supprimerProjet(Projet $projet): Response
    {
        if ([] !== $projet->getSubventionsPayees()) {
            $this->addFlash('error', 'Ce projet a reçu de l’argent : clôturez-le au lieu de le supprimer.');
        } else {
            foreach ($projet->getSubventions() as $subvention) {
                $this->em->remove($subvention);
            }
            $this->em->remove($projet);
            $this->em->flush();
            $this->addFlash('success', 'Projet supprimé.');
        }

        return $this->redirectToRoute('app_admin_projets');
    }

    /* ------------------------------ Finances ------------------------------ */

    #[Route('/finances', name: 'app_admin_finances', methods: ['GET'])]
    public function finances(SubventionRepository $subventions, ReglementRepository $reglements): Response
    {
        return $this->render('admin/finances.html.twig', [
            'subventions' => $subventions->findAllComplets(),
            'reglements' => $reglements->findRecents(),
        ]);
    }

    /* -------------------------------- Avis -------------------------------- */

    #[Route('/avis', name: 'app_admin_avis', methods: ['GET'])]
    public function avis(ReviewRepository $reviews): Response
    {
        return $this->render('admin/avis.html.twig', ['avis' => $reviews->findAllRecents()]);
    }

    #[Route('/avis/{id}/visibilite', name: 'app_admin_avis_visibilite', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsCsrfTokenValid('action')]
    public function visibiliteAvis(Review $avis): Response
    {
        $avis->setVisible(!$avis->isVisible());
        $this->em->flush();
        $this->addFlash('success', $avis->isVisible() ? 'Avis de nouveau visible.' : 'Avis masqué.');

        return $this->redirectToRoute('app_admin_avis');
    }
}
