<?php

namespace App\Controller;

use App\Entity\Friendship;
use App\Entity\FriendRequest;
use App\Entity\User;
use App\Entity\UserServer;
use App\Entity\SocialLink;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\ServerRepository;
use App\Entity\Server;
use Psr\Log\LoggerInterface;


class AddFriendsController extends AbstractController
{
#[Route('/friends', name: 'friends_select')]
public function index(Request $request, EntityManagerInterface $entityManager): Response
{
    $session = $request->getSession();
    $userId = $session->get('user_id'); // current logged-in user's ID

    $friends = [];
    $friendCount = 0;
    $suggestedUsers = [];
    $recentFriends = [];
    $friendRequestCount = 0; // received requests
    $sentRequestCount = 0;   // sent requests

    if ($userId) {
        // Fetch all friends where current user is either user or friend
        $friends = $entityManager->getRepository(Friendship::class)
            ->createQueryBuilder('f')
            ->where('f.user = :userId OR f.friend = :userId')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getResult();

        // Count total friends
        $friendCount = $entityManager->getRepository(Friendship::class)
            ->createQueryBuilder('f')
            ->select('COUNT(f.id)')
            ->where('f.user = :userId OR f.friend = :userId')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getSingleScalarResult();

        // Last 2 friends
        $lastFriendships = $entityManager->getRepository(Friendship::class)
            ->createQueryBuilder('f')
            ->where('f.user = :userId OR f.friend = :userId')
            ->setParameter('userId', $userId)
            ->orderBy('f.id', 'DESC')
            ->setMaxResults(2)
            ->getQuery()
            ->getResult();

        // Get actual User objects of the last 2 friends
        foreach ($lastFriendships as $friendship) {
            if ($friendship->getUser()->getId() == $userId) {
                $recentFriends[] = $friendship->getFriend();
            } else {
                $recentFriends[] = $friendship->getUser();
            }
        }

        // Count total friend requests received
        $friendRequestCount = $entityManager->getRepository(FriendRequest::class)
            ->createQueryBuilder('fr')
            ->select('COUNT(fr.id)')
            ->where('fr.friend = :userId') // recipient
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getSingleScalarResult();

        // Count total friend requests sent
        $sentRequestCount = $entityManager->getRepository(FriendRequest::class)
            ->createQueryBuilder('fr')
            ->select('COUNT(fr.id)')
            ->where('fr.user = :userId') // sender
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getSingleScalarResult();

        // Suggested users (last 3 users excluding current)
        $suggestedUsers = $entityManager->getRepository(User::class)
            ->createQueryBuilder('u')
            ->where('u.id != :userId')
            ->setParameter('userId', $userId)
            ->orderBy('u.id', 'DESC')
            ->setMaxResults(3)
            ->getQuery()
            ->getResult();
    }

    return $this->render('add_friends/index.html.twig', [
        'friends' => $friends,
        'friendCount' => $friendCount,
        'friendRequestCount' => $friendRequestCount, // received
        'sentRequestCount' => $sentRequestCount,     // sent
        'suggestedUsers' => $suggestedUsers,
        'last_friend' => $lastFriendships ?? [],
        'recentFriends' => $recentFriends,
    ]);
}




    #[Route('/friends/submit', name: 'friends_submit', methods: ['POST'])]
public function submit(Request $request, EntityManagerInterface $entityManager, LoggerInterface $logger, SessionInterface $session): Response
{
    $userId = $session->get('user_id');
    if (!$userId) {
        $this->addFlash('error', 'You must be logged in to send a friend request.');
        return $this->redirectToRoute('app_user');
    }

    $currentUser = $entityManager->getRepository(User::class)->find($userId);
    if (!$currentUser) {
        $this->addFlash('error', 'Invalid user session.');
        return $this->redirectToRoute('app_user');
    }

    $friendId = (int) $request->request->get('friend');
    if ($friendId <= 0) {
        $this->addFlash('error', 'Invalid friend selection.');
        return $this->redirectToRoute('friends_select');
    }

    $friend = $entityManager->getRepository(User::class)->find($friendId);
    if (!$friend) {
        $this->addFlash('error', 'User not found.');
        return $this->redirectToRoute('friends_select');
    }

    if ($friend->getId() === $currentUser->getId()) {
        $this->addFlash('error', 'You cannot send a request to yourself.');
        return $this->redirectToRoute('friends_select');
    }

    // ✅ Check if a request already exists
    $existingRequest = $entityManager->getRepository(\App\Entity\FriendRequest::class)
        ->findOneBy(['user' => $currentUser, 'friend' => $friend]);

    if ($existingRequest) {
        $this->addFlash('info', 'Friend request already sent.');
        return $this->redirectToRoute('friends_select');
    }

    // ✅ Create and save a new FriendRequest
    try {
        $requestEntity = new \App\Entity\FriendRequest();
        $requestEntity->setUser($currentUser);
        $requestEntity->setFriend($friend);

        $entityManager->persist($requestEntity);
        $entityManager->flush();

        $this->addFlash('success', 'Friend request sent successfully!');
        $logger->info('Friend request sent', [
            'user_id' => $currentUser->getId(),
            'friend_id' => $friend->getId()
        ]);
    } catch (\Exception $e) {
        $this->addFlash('error', 'Error sending friend request.');
        $logger->error('Friend request failed', ['error' => $e->getMessage()]);
    }

    return $this->redirectToRoute('friends_select');
}


    #[Route('/friends/search', name: 'friends_search', methods: ['GET'])]
    public function search(Request $request, EntityManagerInterface $entityManager): Response
    {
        $query = $request->query->get('q', '');
        $currentUser = $this->getUser();

        $qb = $entityManager->getRepository(User::class)->createQueryBuilder('u');

        if ($query) {
            $qb->where('u.name LIKE :name')
               ->setParameter('name', '%' . $query . '%');
        }

        if ($currentUser) {
            $qb->andWhere('u.id != :currentUserId')
               ->setParameter('currentUserId', $currentUser->getId());

            $subQb = $entityManager->getRepository(Friendship::class)
                ->createQueryBuilder('f')
                ->select('IDENTITY(f.friend)')
                ->where('f.user = :currentUser');

            $qb->andWhere($qb->expr()->notIn('u.id', $subQb->getDQL()))
               ->setParameter('currentUser', $currentUser);
        }

        $qb->orderBy('u.id', 'DESC')
           ->setMaxResults(10);

        $users = $qb->getQuery()->getResult();

        $results = array_map(fn($user) => [
            'id' => $user->getId(),
            'text' => $user->getName(),
            'image' => $user->getImage()
            ? '/image/' . $user->getImage()
            : '/image/af97fb10fd6a7e7479d2a3a9ee5713b7.jpg',
        ], $users);

        return $this->json(['results' => $results]);
    }

    // AJAX endpoint to add friend from suggestions
    #[Route('/friends/ajax-add/{id}', name: 'friends_ajax_add', methods: ['POST'])]
    public function ajaxAddFriend(int $id, EntityManagerInterface $entityManager, LoggerInterface $logger): Response
    {
        $currentUser = $this->getUser();
        if (!$currentUser) {
            return $this->json(['success' => false, 'message' => 'Not authenticated'], 401);
        }

        $friend = $entityManager->getRepository(User::class)->find($id);
        if (!$friend) {
            return $this->json(['success' => false, 'message' => 'User not found'], 404);
        }

        // Check if friendship already exists
        $friendshipRepository = $entityManager->getRepository(Friendship::class);
        $existingFriendship = $friendshipRepository->findOneBy([
            'user' => $currentUser,
            'friend' => $friend,
        ]);

        if ($existingFriendship) {
            return $this->json(['success' => false, 'message' => 'Already friends with this user']);
        }

        // Create new friendship
        try {
            $friendship = new Friendship();
            $friendship->setUser($currentUser);
            $friendship->setFriend($friend);

            $entityManager->persist($friendship);
            $entityManager->flush();

            $logger->info('Friendship added via AJAX', ['user_id' => $currentUser->getId(), 'friend_id' => $friend->getId()]);
            return $this->json(['success' => true, 'message' => 'Friend request sent!']);
        } catch (\Exception $e) {
            $logger->error('Failed to add friendship via AJAX', [
                'error' => $e->getMessage(),
                'user_id' => $currentUser->getId(),
                'friend_id' => $id,
            ]);
            return $this->json(['success' => false, 'message' => 'Failed to add friend'], 500);
        }
    }

    // AJAX endpoint to remove suggestion
    #[Route('/friends/hide-suggestion/{id}', name: 'friends_hide_suggestion', methods: ['POST'])]
    public function hideSuggestion(int $id, EntityManagerInterface $entityManager): Response
    {
        // In a real application, you might store hidden suggestions in the database
        // For this example, we'll just return success
        return $this->json(['success' => true]);
    }

    // Profile page
  #[Route('/user/profile/{id}', name: 'user_profile')]
public function userProfile(int $id, EntityManagerInterface $entityManager, ServerRepository $serverRepo): Response
{
    // Find the user
    $user = $entityManager->getRepository(User::class)->find($id);
    if (!$user) {
        throw $this->createNotFoundException('User not found.');
    }

    // Fetch servers owned by this user
    $servers = $serverRepo->findBy(['owner' => $user]);

    // Count friends (both directions, only accepted)
    $friendCount = $entityManager->getRepository(Friendship::class)
        ->createQueryBuilder('f')
        ->select('COUNT(f.id)')
        ->where('f.user = :user OR f.friend = :user')
        ->andWhere('f.status = :status')
        ->setParameter('user', $user)
        ->setParameter('status', 'accepted')
        ->getQuery()
        ->getSingleScalarResult();

    // Count joined servers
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

    return $this->render('add_friends/profile.html.twig', [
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