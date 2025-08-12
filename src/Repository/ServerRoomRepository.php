<?php

namespace App\Repository;

use App\Entity\Room;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ServerRoomRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Room::class);
    }

    /**
     * @return Room[]
     */
    public function findByServerOrdered($server)
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.server = :server')
            ->setParameter('server', $server)
            ->orderBy('r.stepNumber', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
