<?php

namespace App\Repository;

use App\Entity\ServerRoom;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ServerRoomRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ServerRoom::class);
    }

    /**
     * Find rooms by server ID
     * @param int $serverId
     * @return ServerRoom[]
     */
    public function findByServerId(int $serverId): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.server = :serverId')
            ->setParameter('serverId', $serverId)
            ->orderBy('r.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
}