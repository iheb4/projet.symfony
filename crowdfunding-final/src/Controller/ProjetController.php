<?php

namespace App\Controller;

use App\Entity\Projet;
use App\Entity\Review;
use App\Entity\User;
use App\Form\ProjetType;
use App\Form\ReviewType;
use App\Form\SubventionType;
use App\Repository\ProjetRepository;
use App\Security\Voter\ProjetVoter;
use App\Service\Financement;
use App\Service\ProjetWorkflow;
use App\Service\RegleMetierException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/projets')]
class ProjetController extends AbstractController
{
    public const FILTRES = [
        'tous' => 'Tous',
        'ouverts' => 'Collecte en cours',
        'finances' => 'Objectif atteint',
        'termines' => 'Terminés',
    ];

    public function __construct(
        private readonly EntityManagerInterface $em,
        #[Autowire('%kernel.project_dir%/public/uploads/projets')] private readonly string $dossierPhotos,
    ) {
    }

    #[Route('', name: 'app_projets', methods: ['GET'])]
    public function index(Request $request, ProjetRepository $projets): Response
    {
        $recherche = trim((string) $request->query->get('q', ''));
        $filtre = (string) $request->query->get('filtre', 'tous');
        if (!isset(self::FILTRES[$filtre])) {
            $filtre = 'tous';
        }

        return $this->render('projet/index.html.twig', [
            'projets' => $projets->findPublics($recherche, $filtre),
            'recherche' => $recherche,
            'filtre' => $filtre,
            'filtres' => self::FILTRES,
        ]);
    }

    #[Route('/{id}', name: 'app_projet_show', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function show(Projet $projet, Request $request, Financement $financement): Response
    {
        $this->denyAccessUnlessGranted(ProjetVoter::VOIR, $projet);
        $user = $this->getUser();

        $formSubvention = null;
        if ($projet->isOuvertAuFinancement() && $this->isGranted('ROLE_DONNEUR')) {
            $formSubvention = $this->createForm(SubventionType::class);
            $formSubvention->handleRequest($request);
            if ($formSubvention->isSubmitted() && $formSubvention->isValid()) {
                try {
                    $subvention = $financement->subventionner(
                        $user,
                        $projet,
                        (float) $formSubvention->get('montant')->getData(),
                        $formSubvention->get('typeSubvention')->getData(),
                    );

                    return $this->redirectToRoute('app_paiement', ['id' => $subvention->getId()]);
                } catch (RegleMetierException $e) {
                    $formSubvention->get('montant')->addError(new FormError($e->getMessage()));
                }
            }
        }

        $formAvis = null;
        if ($this->isGranted(ProjetVoter::AVIS, $projet)) {
            $avis = new Review($projet, $user);
            $formAvis = $this->createForm(ReviewType::class, $avis);
            $formAvis->handleRequest($request);
            if ($formAvis->isSubmitted() && $formAvis->isValid()) {
                $this->em->persist($avis);
                $this->em->flush();
                $this->addFlash('success', 'Merci, votre avis est publié.');

                return $this->redirectToRoute('app_projet_show', ['id' => $projet->getId()]);
            }
        }

        $avisVisibles = $projet->getReviews()->filter(
            fn (Review $r): bool => $r->isVisible() || $this->isGranted('ROLE_ADMIN')
        )->toArray();

        $status = 200;
        foreach ([$formSubvention, $formAvis] as $form) {
            if ($form?->isSubmitted() && !$form->isValid()) {
                $status = 422;
            }
        }

        return $this->render('projet/show.html.twig', [
            'projet' => $projet,
            'formSubvention' => $formSubvention?->createView(),
            'formAvis' => $formAvis?->createView(),
            'avis' => $avisVisibles,
        ], new Response(null, $status));
    }

    #[Route('/nouveau', name: 'app_projet_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_DEV')]
    public function nouveau(#[CurrentUser] User $user, Request $request, ProjetWorkflow $workflow): Response
    {
        $projet = (new Projet())->setCreateur($user)->setEquipe($user->getEquipe());

        return $this->editer($projet, $request, $workflow, true);
    }

    #[Route('/{id}/modifier', name: 'app_projet_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function modifier(Projet $projet, Request $request, ProjetWorkflow $workflow): Response
    {
        $this->denyAccessUnlessGranted(ProjetVoter::MODIFIER, $projet);

        return $this->editer($projet, $request, $workflow, false);
    }

    private function editer(Projet $projet, Request $request, ProjetWorkflow $workflow, bool $nouveau): Response
    {
        $form = $this->createForm(ProjetType::class, $projet);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->enregistrerPhoto($form, $projet);
            $this->em->persist($projet);
            $this->em->flush();

            if ('soumettre' === $request->request->get('action')) {
                $workflow->soumettre($projet);
                $this->addFlash('success', 'Projet envoyé au jury. Vous serez informé de sa décision.');
            } else {
                $this->addFlash('success', 'Brouillon enregistré.');
            }

            return $this->redirectToRoute('app_projet_show', ['id' => $projet->getId()]);
        }

        return $this->render('projet/form.html.twig', [
            'form' => $form,
            'projet' => $projet,
            'nouveau' => $nouveau,
        ]);
    }

    #[Route('/{id}/soumettre', name: 'app_projet_submit', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsCsrfTokenValid('action')]
    public function soumettre(Projet $projet, ProjetWorkflow $workflow): Response
    {
        $this->denyAccessUnlessGranted(ProjetVoter::MODIFIER, $projet);
        $workflow->soumettre($projet);
        $this->addFlash('success', 'Projet envoyé au jury.');

        return $this->redirectToRoute('app_projet_show', ['id' => $projet->getId()]);
    }

    #[Route('/{id}/supprimer', name: 'app_projet_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsCsrfTokenValid('action')]
    public function supprimer(Projet $projet): Response
    {
        $this->denyAccessUnlessGranted(ProjetVoter::SUPPRIMER, $projet);
        $this->supprimerPhoto($projet->getImage());
        $this->em->remove($projet);
        $this->em->flush();
        $this->addFlash('success', 'Brouillon supprimé.');

        return $this->redirectToRoute('app_dashboard');
    }

    private function enregistrerPhoto(FormInterface $form, Projet $projet): void
    {
        $fichier = $form->get('photo')->getData();
        if (!$fichier instanceof UploadedFile) {
            return;
        }

        $nom = bin2hex(random_bytes(8)).'.'.($fichier->guessExtension() ?? 'jpg');
        $fichier->move($this->dossierPhotos, $nom);
        $this->supprimerPhoto($projet->getImage());
        $projet->setImage($nom);
    }

    /** Supprime une photo envoyée par une équipe (jamais les illustrations fournies). */
    private function supprimerPhoto(?string $image): void
    {
        if (null !== $image && !str_contains($image, '/') && is_file($this->dossierPhotos.'/'.$image)) {
            unlink($this->dossierPhotos.'/'.$image);
        }
    }
}
