<?php

namespace App\Controller\Api;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\Jeton;
use App\Security\VerrouConnexion;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api')]
class ApiController extends AbstractController
{
    #[Route('/connexion', name: 'api_connexion', methods: ['POST'])]
    public function connexion(Request $request, UserRepository $users, UserPasswordHasherInterface $hasher, Jeton $jetons, VerrouConnexion $verrou): JsonResponse
    {
        $donnees = json_decode($request->getContent(), true);
        $email = \is_string($donnees['email'] ?? null) ? trim($donnees['email']) : '';
        $motDePasse = \is_string($donnees['motDePasse'] ?? null) ? $donnees['motDePasse'] : '';
        if ('' === $email || '' === $motDePasse) {
            return $this->json(['erreur' => 'Envoyez « email » et « motDePasse » au format JSON.'], 400);
        }

        $ip = (string) $request->getClientIp();
        if ($verrou->estBloque($email, $ip)) {
            return $this->json(['erreur' => VerrouConnexion::MESSAGE], 429, ['Retry-After' => VerrouConnexion::DUREE]);
        }
        $user = $users->findOneBy(['email' => mb_strtolower($email)]);
        if (null === $user || !$hasher->isPasswordValid($user, $motDePasse)) {
            $verrou->compterEchec($email, $ip);

            return $this->json(['erreur' => 'Identifiants invalides.'], 401);
        }
        $verrou->oublier($email);

        return $this->json(['jeton' => $jetons->creer($user), 'type' => 'Bearer', 'expireDans' => Jeton::DUREE]);
    }

    #[Route('/moi', name: 'api_moi', methods: ['GET'])]
    public function moi(#[CurrentUser] User $user): JsonResponse
    {
        return $this->json([
            'email' => $user->getEmail(),
            'nom' => $user->getNomComplet(),
            'role' => $user->getRoleCode(),
            'equipe' => $user->getEquipe()?->getNom(),
        ]);
    }

    /** Révocation : tous les jetons et toutes les sessions du compte cessent de fonctionner. */
    #[Route('/deconnexion', name: 'api_deconnexion', methods: ['POST'])]
    public function deconnexion(#[CurrentUser] User $user, EntityManagerInterface $em): JsonResponse
    {
        $user->revoquerSessions();
        $em->flush();

        return $this->json(['message' => 'Jetons révoqués et sessions fermées.']);
    }
}
