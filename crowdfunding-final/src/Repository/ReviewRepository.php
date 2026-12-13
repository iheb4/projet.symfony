<?php

namespace App\Repository;

use App\Entity\Projet;
use App\Entity\Review;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Review> */
class ReviewRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Review::class);
    }

    public function aDejaDonneSonAvis(Projet $projet, User $auteur): bool
    {
        return $this->count(['projet' => $projet, 'auteur' => $auteur]) > 0;
    }

    /** @return list<Review> */
    public function findAllRecents(): array
    {
        return $this->createQueryBuilder('r')
            ->join('r.projet', 'p')->addSelect('p')
            ->join('r.auteur', 'a')->addSelect('a')
            ->orderBy('r.dateReview', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
