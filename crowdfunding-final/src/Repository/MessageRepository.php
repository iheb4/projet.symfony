<?php

namespace App\Repository;

use App\Entity\Message;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Message> */
class MessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Message::class);
    }

    /** @return list<Message> */
    public function findRecus(User $user): array
    {
        return $this->findBy(['destinataire' => $user], ['dateEnvoi' => 'DESC']);
    }

    /** @return list<Message> */
    public function findEnvoyes(User $user): array
    {
        return $this->findBy(['expediteur' => $user], ['dateEnvoi' => 'DESC']);
    }

    public function compterNonLus(User $user): int
    {
        return $this->count(['destinataire' => $user, 'lu' => false]);
    }

    /** Marque comme lus tous les messages reçus (ouverture de la boîte « Reçus »). */
    public function marquerTousLus(User $user): void
    {
        $this->createQueryBuilder('m')
            ->update()
            ->set('m.lu', ':lu')
            ->where('m.destinataire = :user')
            ->andWhere('m.lu = :nonLu')
            ->setParameter('lu', true)
            ->setParameter('nonLu', false)
            ->setParameter('user', $user)
            ->getQuery()
            ->execute();
    }
}
