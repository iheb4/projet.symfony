<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\MotDePasseType;
use App\Form\ProfilType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class ProfilController extends AbstractController
{
    /** Ferme toutes les sessions et annule tous les jetons du compte, y compris ici. */
    #[Route('/profil/deconnecter-tout', name: 'app_profil_deconnecter', methods: ['POST'])]
    #[IsCsrfTokenValid('action')]
    public function deconnecterTout(#[CurrentUser] User $user, EntityManagerInterface $em, Security $securite): Response
    {
        $user->revoquerSessions();
        $em->flush();
        $securite->logout(false);
        $this->addFlash('success', 'Tous vos appareils sont déconnectés.');

        return $this->redirectToRoute('app_login');
    }

    #[Route('/profil', name: 'app_profil', methods: ['GET', 'POST'])]
    public function index(#[CurrentUser] User $user, Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher): Response
    {
        $profil = $this->createForm(ProfilType::class, $user);
        $profil->handleRequest($request);
        if ($profil->isSubmitted() && $profil->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Profil mis à jour.');

            return $this->redirectToRoute('app_profil');
        }

        $motDePasse = $this->createForm(MotDePasseType::class, null, ['utilisateur' => $user]);
        $motDePasse->handleRequest($request);
        if ($motDePasse->isSubmitted() && $motDePasse->isValid()) {
            $user->setPassword($hasher->hashPassword($user, $motDePasse->get('nouveau')->getData()));
            $em->flush();
            $this->addFlash('success', 'Mot de passe modifié.');

            return $this->redirectToRoute('app_profil');
        }

        $invalide = ($profil->isSubmitted() && !$profil->isValid()) || ($motDePasse->isSubmitted() && !$motDePasse->isValid());
        $vues = ['profil' => $profil->createView(), 'motDePasse' => $motDePasse->createView()];
        if ($profil->isSubmitted() && !$profil->isValid()) {
            // Ne pas garder en mémoire des valeurs refusées (sinon la session serait fermée).
            $em->refresh($user);
        }

        return $this->render('profil/index.html.twig', $vues, new Response(null, $invalide ? 422 : 200));
    }
}
