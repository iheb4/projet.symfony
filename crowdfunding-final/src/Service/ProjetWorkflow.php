<?php

namespace App\Service;

use App\Entity\Projet;
use App\Entity\Review;
use App\Entity\TypeEquipe;
use App\Entity\User;
use App\Enum\StatutProjet;
use Doctrine\ORM\EntityManagerInterface;

/** Changements d'état d'un projet : soumission, approbation, refus, clôture. */
final class ProjetWorkflow
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function soumettre(Projet $projet): void
    {
        if (!$projet->getStatus()->estModifiable()) {
            throw new RegleMetierException('Ce projet a déjà été soumis.');
        }

        $projet->setStatus(StatutProjet::EN_ATTENTE);
        $this->em->flush();
    }

    public function approuver(Projet $projet, User $membreJury, int $note, string $commentaire): void
    {
        $this->verifierEvaluation($projet, $membreJury);

        $projet->approuver($membreJury->getEquipe());
        $this->em->persist((new Review($projet, $membreJury))->setNote($note)->setContenu($commentaire));
        $this->em->flush();
    }

    public function refuser(Projet $projet, User $membreJury, int $note, string $motif): void
    {
        $this->verifierEvaluation($projet, $membreJury);

        $projet->refuser($membreJury->getEquipe());
        $this->em->persist((new Review($projet, $membreJury))->setNote($note)->setContenu($motif));
        $this->em->flush();
    }

    public function cloturer(Projet $projet): void
    {
        if (!\in_array($projet->getStatus(), [StatutProjet::APPROUVE, StatutProjet::FINANCE], true)) {
            throw new RegleMetierException('Seul un projet approuvé peut être clôturé.');
        }

        $projet->setStatus(StatutProjet::CLOTURE);
        $this->em->flush();
    }

    private function verifierEvaluation(Projet $projet, User $membreJury): void
    {
        if (TypeEquipe::JURY !== $membreJury->getRoleCode()) {
            throw new RegleMetierException('Seul un membre du jury peut évaluer un projet.');
        }
        if (StatutProjet::EN_ATTENTE !== $projet->getStatus()) {
            throw new RegleMetierException('Ce projet n’est pas en attente d’évaluation.');
        }
    }
}
