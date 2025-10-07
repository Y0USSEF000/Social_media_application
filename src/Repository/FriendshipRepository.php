<?php

namespace App\Repository;

use App\Entity\Friendship;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class FriendshipRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Friendship::class);
    }

    public function findFriendshipsByUser(User $user): array
    {
        return $this->createQueryBuilder('f')
            ->select('f', 'user', 'friend')
            ->leftJoin('f.user', 'user')
            ->leftJoin('f.friend', 'friend')
            ->where('f.status = :status')
            ->andWhere('f.user = :user OR f.friend = :user')
            ->setParameter('status', 'accepted')
            ->setParameter('user', $user)
            ->getQuery()
            ->getResult();
    }

    public function findPendingRequests(User $user): array
    {
        return $this->createQueryBuilder('f')
            ->select('f', 'user', 'friend')
            ->leftJoin('f.user', 'user')
            ->leftJoin('f.friend', 'friend')
            ->where('f.status = :status')
            ->andWhere('f.friend = :user')
            ->setParameter('status', 'pending')
            ->setParameter('user', $user)
            ->getQuery()
            ->getResult();
    }

    public function findSentRequests(User $user): array
    {
        return $this->createQueryBuilder('f')
            ->select('f', 'user', 'friend')
            ->leftJoin('f.user', 'user')
            ->leftJoin('f.friend', 'friend')
            ->where('f.status = :status')
            ->andWhere('f.user = :user')
            ->setParameter('status', 'pending')
            ->setParameter('user', $user)
            ->getQuery()
            ->getResult();
    }
}