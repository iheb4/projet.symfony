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
}
