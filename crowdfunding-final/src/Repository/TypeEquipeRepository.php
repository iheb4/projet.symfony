<?php

namespace App\Repository;

use App\Entity\TypeEquipe;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<TypeEquipe> */
class TypeEquipeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TypeEquipe::class);
    }

    /** Retrouve un type d'équipe, ou le crée s'il n'existe pas encore. */
    public function obtenir(string $code): TypeEquipe
    {
        $type = $this->findOneBy(['code' => $code]);
        if (null !== $type) {
            return $type;
        }

        // Le type a peut-être déjà été créé sans être encore enregistré en base.
        foreach ($this->getEntityManager()->getUnitOfWork()->getScheduledEntityInsertions() as $enAttente) {
            if ($enAttente instanceof TypeEquipe && $enAttente->getCode() === $code) {
                return $enAttente;
            }
        }

        $type = new TypeEquipe($code);
        $this->getEntityManager()->persist($type);

        return $type;
    }
}
