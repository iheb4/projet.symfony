<?php

namespace App\Repository;

use App\Entity\Equipe;
use App\Entity\TypeEquipe;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Equipe> */
class EquipeRepository extends ServiceEntityRepository
{
    /** Équipe par défaut des personnes qui s'inscrivent pour soutenir. */
    public const COMMUNAUTE = 'Communauté des donneurs';

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Equipe::class);
    }

    public function requeteParType(string $code): QueryBuilder
    {
        return $this->createQueryBuilder('e')
            ->join('e.typeEquipe', 't')
            ->andWhere('t.code = :code')
            ->setParameter('code', $code)
            ->orderBy('e.nom', 'ASC');
    }

    /** L'équipe commune qui accueille les nouveaux donneurs. */
    public function communauteDonneurs(): Equipe
    {
        $equipe = $this->findOneBy(['nom' => self::COMMUNAUTE]);
        if (null === $equipe) {
            /** @var TypeEquipeRepository $types */
            $types = $this->getEntityManager()->getRepository(TypeEquipe::class);
            $equipe = (new Equipe())
                ->setNom(self::COMMUNAUTE)
                ->setDescription('Toutes les personnes qui soutiennent des projets.')
                ->setTypeEquipe($types->obtenir(TypeEquipe::DONNEUR));
            $this->getEntityManager()->persist($equipe);
        }

        return $equipe;
    }
}
