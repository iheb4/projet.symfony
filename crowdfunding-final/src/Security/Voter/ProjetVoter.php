<?php

namespace App\Security\Voter;

use App\Entity\Projet;
use App\Entity\TypeEquipe;
use App\Entity\User;
use App\Enum\StatutProjet;
use App\Repository\ReviewRepository;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Droits d'accès sur un projet.
 *
 * @extends Voter<string, Projet>
 */
final class ProjetVoter extends Voter
{
    public const VOIR = 'PROJET_VOIR';
    public const MODIFIER = 'PROJET_MODIFIER';
    public const SUPPRIMER = 'PROJET_SUPPRIMER';
    public const EVALUER = 'PROJET_EVALUER';
    public const AVIS = 'PROJET_AVIS';

    public function __construct(private readonly ReviewRepository $reviews)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof Projet
            && \in_array($attribute, [self::VOIR, self::MODIFIER, self::SUPPRIMER, self::EVALUER, self::AVIS], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        /** @var Projet $projet */
        $projet = $subject;
        $user = $token->getUser();

        if (self::VOIR === $attribute && $projet->isPublic()) {
            return true;
        }
        if (!$user instanceof User) {
            return false;
        }

        $membreEquipe = $user->getEquipe() === $projet->getEquipe();
        $role = $user->getRoleCode();

        return match ($attribute) {
            self::VOIR => $membreEquipe || TypeEquipe::JURY === $role || TypeEquipe::ADMIN === $role,
            self::MODIFIER => $membreEquipe && $projet->getStatus()->estModifiable(),
            self::SUPPRIMER => $membreEquipe && StatutProjet::BROUILLON === $projet->getStatus(),
            self::EVALUER => TypeEquipe::JURY === $role && StatutProjet::EN_ATTENTE === $projet->getStatus(),
            self::AVIS => TypeEquipe::DONNEUR === $role && $this->aSubventionne($projet, $user)
                && !$this->reviews->aDejaDonneSonAvis($projet, $user),
            default => false,
        };
    }

    private function aSubventionne(Projet $projet, User $user): bool
    {
        foreach ($projet->getSubventionsPayees() as $subvention) {
            if ($subvention->getUser() === $user) {
                return true;
            }
        }

        return false;
    }
}
