<?php

namespace App\Service;

use App\Entity\Paiement;
use App\Entity\Projet;
use App\Entity\Reglement;
use App\Entity\Subvention;
use App\Entity\TypeEquipe;
use App\Entity\User;
use App\Enum\MethodePaiement;
use App\Enum\StatutProjet;
use App\Enum\TypeSubvention;
use Doctrine\ORM\EntityManagerInterface;

/** Règles de gestion de l'argent : subventions, paiements et règlements. */
final class Financement
{
    public const MONTANT_MINIMUM = 5;

    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    /**
     * Étape 1 : le donneur s'engage. La subvention ne compte dans la collecte
     * qu'après son paiement (multiplicité 0..1 du diagramme).
     */
    public function subventionner(User $donneur, Projet $projet, float $montant, TypeSubvention $type): Subvention
    {
        if (TypeEquipe::DONNEUR !== $donneur->getRoleCode()) {
            throw new RegleMetierException('Seuls les donneurs peuvent subventionner un projet.');
        }
        $this->verifierMontant($projet, $montant);

        $subvention = new Subvention($donneur, $projet, $montant, $type);
        $this->em->persist($subvention);
        $this->em->flush();

        return $subvention;
    }

    /** Étape 2 : paiement simulé. Aucune donnée bancaire n'est conservée. */
    public function payer(Subvention $subvention, MethodePaiement $methode): Paiement
    {
        if ($subvention->isPayee()) {
            throw new RegleMetierException('Cette subvention est déjà payée.');
        }
        $projet = $subvention->getProjet();
        $this->verifierMontant($projet, (float) $subvention->getMontant());

        $paiement = new Paiement($subvention, $methode);
        $this->em->persist($paiement);

        if (0 === Money::toCents($projet->getResteAFinancer())) {
            $projet->setStatus(StatutProjet::FINANCE);
        }
        $this->em->flush();

        return $paiement;
    }

    /** Un engagement non payé peut être annulé. */
    public function annuler(Subvention $subvention): void
    {
        if ($subvention->isPayee()) {
            throw new RegleMetierException('Une subvention payée ne peut pas être annulée.');
        }

        $subvention->getProjet()->removeSubvention($subvention);
        $this->em->remove($subvention);
        $this->em->flush();
    }

    /** Règlement : l'équipe du projet rembourse tout ou partie d'un crédit. */
    public function rembourser(Subvention $subvention, User $membre, float $montant): Reglement
    {
        $equipe = $subvention->getProjet()->getEquipe();

        if ($membre->getEquipe() !== $equipe) {
            throw new RegleMetierException('Seule l’équipe du projet peut rembourser ce crédit.');
        }
        if (!$subvention->isCredit()) {
            throw new RegleMetierException('Un don gratuit n’est pas remboursable.');
        }
        if (!$subvention->isPayee()) {
            throw new RegleMetierException('Ce crédit n’a pas encore été payé.');
        }

        $cents = Money::toCents($montant);
        $reste = Money::toCents($subvention->getResteARembourser());
        if ($cents <= 0) {
            throw new RegleMetierException('Le montant doit être positif.');
        }
        if ($cents > $reste) {
            throw new RegleMetierException(sprintf('Il ne reste que %s à rembourser.', Money::format($reste / 100)));
        }

        $reglement = new Reglement($subvention, $equipe, $montant);
        $this->em->persist($reglement);
        $this->em->flush();

        return $reglement;
    }

    private function verifierMontant(Projet $projet, float $montant): void
    {
        if (!$projet->isOuvertAuFinancement()) {
            throw new RegleMetierException('Ce projet ne reçoit plus de subventions.');
        }
        $reste = $projet->getResteAFinancer();
        $minimum = min(self::MONTANT_MINIMUM, $reste);
        if (Money::toCents($montant) < Money::toCents($minimum)) {
            throw new RegleMetierException(sprintf('Le montant minimum est de %s.', Money::format($minimum)));
        }
        if (Money::toCents($montant) > Money::toCents($reste)) {
            throw new RegleMetierException(sprintf('Il ne manque que %s pour atteindre l’objectif.', Money::format($reste)));
        }
    }
}
