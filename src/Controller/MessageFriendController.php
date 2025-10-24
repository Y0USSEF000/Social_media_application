<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Server;
use App\Entity\Friendship;
use App\Entity\UserServer;
use App\Entity\SocialLink; // 👈 Add this line
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use App\Entity\MessageFriend;
use Symfony\Component\Routing\Annotation\Route;
class MessageFriendController extends AbstractController
{
    private EntityManagerInterface $entityManager;

    // ✅ Constructor to inject EntityManager
    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    #[Route('/conversation/{friendId}', name: 'app_conversation')]
    public function index(int $friendId, Request $request): Response
    {
        $session = $request->getSession();
        $userId = $session->get('user_id');

        if (!$userId) {
            return $this->redirectToRoute('app_user');
        }

        $user = $this->entityManager->getRepository(User::class)->find($userId);
        $friend = $this->entityManager->getRepository(User::class)->find($friendId);

        if (!$friend) {
            throw $this->createNotFoundException('Friend not found');
        }

        // ✅ Handle sending message
        if ($request->isMethod('POST')) {
            $content = trim($request->request->get('message'));
            if ($content) {
                $message = new MessageFriend();
                $message->setUser($user);
                $message->setFriend($friend);
                $message->setMessage($content);
                $message->setCreatedAt(new \DateTime());

                $this->entityManager->persist($message);
                $this->entityManager->flush();

                return $this->redirectToRoute('app_conversation', ['friendId' => $friendId]);
            }
        }

        // ✅ Get conversation messages
        $messages = $this->entityManager->getRepository(MessageFriend::class)
            ->createQueryBuilder('m')
            ->where('(m.user = :user AND m.friend = :friend) OR (m.user = :friend AND m.friend = :user)')
            ->setParameter('user', $user)
            ->setParameter('friend', $friend)
            ->orderBy('m.createdAt', 'ASC')
            ->getQuery()
            ->getResult();

        return $this->render('message_friend/index.html.twig', [
            'friend' => $friend,
            'messages' => $messages,
            'user' => $user,
        ]);
    }

 #[Route('/profile/{userId}', name: 'app_profile_friend')]
public function showProfile(int $userId, EntityManagerInterface $entityManager): Response
{
    $user = $entityManager->getRepository(User::class)->find($userId);
    if (!$user) {
        throw $this->createNotFoundException('User not found');
    }

    $servers = $entityManager->getRepository(Server::class)->findBy(['owner' => $user]);

    $friendCount = $entityManager->getRepository(Friendship::class)
        ->createQueryBuilder('f')
        ->select('COUNT(f.id)')
        ->where('f.user = :user OR f.friend = :user')
        ->andWhere('f.status = :status')
        ->setParameter('user', $user)
        ->setParameter('status', 'accepted')
        ->getQuery()
        ->getSingleScalarResult();

    $joinedServerCount = (int) $entityManager->getRepository(UserServer::class)
        ->createQueryBuilder('us')
        ->select('COUNT(DISTINCT s.id)')
        ->join('us.server', 's')
        ->where('us.user = :user')
        ->setParameter('user', $user)
        ->getQuery()
        ->getSingleScalarResult();

    // Fetch social links
    $socialLinks = $entityManager->getRepository(SocialLink::class)->findBy(['user' => $user]);

    return $this->render('message_friend/profile_friend.html.twig', [
        'user' => $user,
        'servers' => $servers,
        'friendCount' => $friendCount,
        'userServerCount' => $joinedServerCount,
        'socialLinks' => $socialLinks,
    ]);
}      

    #[Route('/logout/confirm', name: 'app_logout_confirm')]
    public function confirmedLogout(Request $request): Response
    {
        $session = $request->getSession();
        $session->clear();

        return $this->redirectToRoute('app_user');
    }

}
