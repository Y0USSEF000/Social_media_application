<?php

namespace App\Security;

use App\Entity\Server;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Small helper around the app's session-based login, so controllers can check
 * who is logged in and whether they own a server in one line.
 */
class SessionUser
{
    public function __construct(
        private RequestStack $requestStack,
        private EntityManagerInterface $em,
    ) {
    }

    public function get(): ?User
    {
        $id = $this->requestStack->getSession()->get('user_id');

        return $id ? $this->em->getRepository(User::class)->find($id) : null;
    }

    public function owns(Server $server): bool
    {
        $user = $this->get();

        return $user !== null && $server->getOwner() !== null && $server->getOwner()->getId() === $user->getId();
    }
}
