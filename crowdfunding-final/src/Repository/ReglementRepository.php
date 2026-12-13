<?php

namespace App\Repository;

use App\Entity\Reglement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Reglement> */
class ReglementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reglement::class);
    }

    /** @return list<Reglement> */
    public function findRecents(): array
    {
        return $this->createQueryBuilder('r')
            ->join('r.subvention', 's')->addSelect('s')
            ->join('s.projet', 'p')->addSelect('p')
            ->join('r.equipe', 'e')->addSelect('e')
            ->orderBy('r.dateReglement', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
