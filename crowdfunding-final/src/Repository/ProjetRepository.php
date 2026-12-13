<?php

namespace App\Repository;

use App\Entity\Equipe;
use App\Entity\Projet;
use App\Enum\StatutProjet;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Projet> */
class ProjetRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Projet::class);
    }

    /** Charge les projets avec leurs subventions en une seule requête. */
    private function requeteComplete(): QueryBuilder
    {
        return $this->createQueryBuilder('p')
            ->join('p.equipe', 'e')->addSelect('e')
            ->leftJoin('p.subventions', 's')->addSelect('s')
            ->leftJoin('s.paiement', 'pa')->addSelect('pa');
    }

    /**
     * Projets visibles par tout le monde (approuvés par le jury).
     *
     * @return list<Projet>
     */
    public function findPublics(string $recherche = '', string $filtre = 'tous'): array
    {
        $qb = $this->requeteComplete()
            ->andWhere('p.approuved = true')
            ->orderBy('p.approuvedAt', 'DESC');

        if ('' !== $recherche) {
            $qb->andWhere('LOWER(p.titre) LIKE :q OR LOWER(p.description) LIKE :q OR LOWER(e.nom) LIKE :q')
                ->setParameter('q', '%'.mb_strtolower($recherche).'%');
        }

        $projets = $qb->getQuery()->getResult();

        return match ($filtre) {
            'ouverts' => array_values(array_filter($projets, static fn (Projet $p) => $p->isOuvertAuFinancement())),
            'finances' => array_values(array_filter($projets, static fn (Projet $p) => StatutProjet::FINANCE === $p->getStatus())),
            'termines' => array_values(array_filter($projets, static fn (Projet $p) => StatutProjet::CLOTURE === $p->getStatus()
                || (StatutProjet::APPROUVE === $p->getStatus() && $p->isEchu()))),
            default => $projets,
        };
    }

    /** @return list<Projet> */
    public function findByStatut(StatutProjet $statut): array
    {
        return $this->requeteComplete()
            ->andWhere('p.status = :statut')
            ->setParameter('statut', $statut)
            ->orderBy('p.dateCreation', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** @return list<Projet> */
    public function findByEquipe(Equipe $equipe): array
    {
        return $this->requeteComplete()
            ->andWhere('p.equipe = :equipe')
            ->setParameter('equipe', $equipe)
            ->orderBy('p.dateCreation', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /** @return list<Projet> */
    public function findAllComplets(): array
    {
        return $this->requeteComplete()
            ->orderBy('p.dateCreation', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
