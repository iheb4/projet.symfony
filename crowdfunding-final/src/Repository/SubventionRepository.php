<?php

namespace App\Repository;

use App\Entity\Equipe;
use App\Entity\Subvention;
use App\Entity\User;
use App\Enum\TypeSubvention;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Subvention> */
class SubventionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Subvention::class);
    }

    private function requeteComplete(): QueryBuilder
    {
        return $this->createQueryBuilder('s')
            ->join('s.projet', 'p')->addSelect('p')
            ->join('s.user', 'u')->addSelect('u')
            ->leftJoin('s.paiement', 'pa')->addSelect('pa')
            ->leftJoin('s.reglements', 'r')->addSelect('r')
            ->orderBy('s.dateSubvention', 'DESC');
    }

    /** @return list<Subvention> */
    public function findByUser(User $user): array
    {
        return $this->requeteComplete()
            ->andWhere('s.user = :user')
            ->setParameter('user', $user)
            ->getQuery()
            ->getResult();
    }

    /**
     * Crédits payés reçus par les projets d'une équipe : ceux qu'elle doit rembourser.
     *
     * @return list<Subvention>
     */
    public function findCreditsARembourser(Equipe $equipe): array
    {
        return $this->requeteComplete()
            ->andWhere('p.equipe = :equipe')
            ->andWhere('s.typeSubvention = :credit')
            ->andWhere('pa.id IS NOT NULL')
            ->setParameter('equipe', $equipe)
            ->setParameter('credit', TypeSubvention::CREDIT)
            ->getQuery()
            ->getResult();
    }

    /** @return list<Subvention> */
    public function findAllComplets(): array
    {
        return $this->requeteComplete()->getQuery()->getResult();
    }
}
