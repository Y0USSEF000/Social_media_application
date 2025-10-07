<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Friendship;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

class AllFriendsController extends AbstractController
{
    private EntityManagerInterface $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    #[Route('/Myfriends', name: 'app_all_friends')]
public function index(Request $request): Response
{
    $session = $request->getSession();
    $userId = $session->get('user_id');

    if (!$userId) {
        return $this->redirectToRoute('app_login');
    }

    $user = $this->entityManager->getRepository(User::class)->find($userId);
    if (!$user) {
        throw $this->createNotFoundException('User not found.');
    }

    // ✅ SOLUTION: Considérer toutes les amitiés (accepted + pending) comme des amis
    $friendships = $this->entityManager->getRepository(Friendship::class)
        ->createQueryBuilder('f')
        ->leftJoin('f.user', 'u')
        ->leftJoin('f.friend', 'frd')
        ->addSelect('u', 'frd')
        ->where('(f.user = :user OR f.friend = :user)')
        // ✅ TOUTES les amitiés sont considérées comme valides
        ->setParameter('user', $user)
        ->getQuery()
        ->getResult();

    $friends = [];
    foreach ($friendships as $friendship) {
        if ($friendship->getUser()->getId() === $user->getId()) {
            $friends[] = $friendship->getFriend();
        } else {
            $friends[] = $friendship->getUser();
        }
    }

    // Compter seulement les demandes reçues en attente
    $pendingCount = $this->entityManager->getRepository(Friendship::class)
        ->createQueryBuilder('f')
        ->select('COUNT(f.id)')
        ->where('f.friend = :user AND f.status = :status')
        ->setParameter('user', $user)
        ->setParameter('status', 'pending')
        ->getQuery()
        ->getSingleScalarResult();

    $sentCount = $this->entityManager->getRepository(Friendship::class)
        ->createQueryBuilder('f')
        ->select('COUNT(f.id)')
        ->where('f.user = :user AND f.status = :status')
        ->setParameter('user', $user)
        ->setParameter('status', 'pending')
        ->getQuery()
        ->getSingleScalarResult();

    return $this->render('friendship/index.html.twig', [
        'user' => $user,
        'friends' => $friends,
        'pending_count' => $pendingCount,
        'sent_count' => $sentCount,
    ]);
}

    // API: get all friends for a user
    #[Route('/api/user/{id}/friends', name: 'app_user_friends')]
    public function getAllFriends(int $id): JsonResponse
    {
        $user = $this->entityManager->getRepository(User::class)->find($id);
        if (!$user) {
            return $this->json(['error' => 'User not found'], 404);
        }

        $friendships = $this->entityManager->getRepository(Friendship::class)
            ->createQueryBuilder('f')
            ->leftJoin('f.user', 'u')
            ->leftJoin('f.friend', 'frd')
            ->addSelect('u', 'frd')
            ->where('(f.user = :user OR f.friend = :user) AND f.status = :status')
            ->setParameter('user', $user)
            ->setParameter('status', 'accepted')
            ->getQuery()
            ->getResult();

        $friends = [];
        foreach ($friendships as $friendship) {
            $friend = $friendship->getUser()->getId() === $user->getId()
                ? $friendship->getFriend()
                : $friendship->getUser();

            $friends[] = [
                'id' => $friend->getId(),
                'username' => $friend->getUsername(),
                'name' => $friend->getName(),
                'image' => $friend->getImage() ? '/uploads/profile_images/' . $friend->getImage() : '/images/default-avatar.png',
            ];
        }

        return $this->json($friends);
    }
    public function friendsPage(EntityManagerInterface $em): Response
{
    $user = $this->getUser();

    $friends = $user->getFriends(); // Returns array of Friend entities
    $pendingRequests = $user->getPendingRequests();
    $sentRequests = $user->getSentRequests();

    return $this->render('friends.html.twig', [
        'user' => $user,
        'friends' => $friends,
        'pendingRequests' => $pendingRequests,
        'sentRequests' => $sentRequests,
    ]);
}

    // API: get friends data (accepted, pending, sent)
    #[Route('/api/my-friends/data', name: 'app_friends_data')]
    public function getFriendsData(Request $request): JsonResponse
    {
        $session = $request->getSession();
        $userId = $session->get('user_id');

        if (!$userId) return $this->json(['error' => 'Not authenticated'], 401);

        $user = $this->entityManager->getRepository(User::class)->find($userId);
        if (!$user) return $this->json(['error' => 'User not found'], 404);

        // Accepted friends
        $friendships = $this->entityManager->getRepository(Friendship::class)
            ->createQueryBuilder('f')
            ->leftJoin('f.user', 'u')
            ->leftJoin('f.friend', 'frd')
            ->addSelect('u', 'frd')
            ->where('(f.user = :user OR f.friend = :user) AND f.status = :status')
            ->setParameter('user', $user)
            ->setParameter('status', 'accepted')
            ->getQuery()
            ->getResult();

        // Pending requests
        $pendingRequests = $this->entityManager->getRepository(Friendship::class)
            ->createQueryBuilder('f')
            ->leftJoin('f.user', 'u')
            ->addSelect('u')
            ->where('f.friend = :user AND f.status = :status')
            ->setParameter('user', $user)
            ->setParameter('status', 'pending')
            ->getQuery()
            ->getResult();

        // Sent requests
        $sentRequests = $this->entityManager->getRepository(Friendship::class)
            ->createQueryBuilder('f')
            ->leftJoin('f.friend', 'frd')
            ->addSelect('frd')
            ->where('f.user = :user AND f.status = :status')
            ->setParameter('user', $user)
            ->setParameter('status', 'pending')
            ->getQuery()
            ->getResult();

        $data = [
            'friendships' => array_map(function($friendship) use ($user) {
                $friend = $friendship->getUser()->getId() === $user->getId()
                    ? $friendship->getFriend()
                    : $friendship->getUser();

                return [
                    'id' => $friendship->getId(),
                    'friend' => [
                        'id' => $friend->getId(),
                        'username' => $friend->getUsername(),
                        'name' => $friend->getName(),
                        'image' => $friend->getImage() ? '/uploads/profile_images/' . $friend->getImage() : '/images/default-avatar.png',
                    ],
                ];
            }, $friendships),
            'pendingRequests' => array_map(function($request) {
                return [
                    'id' => $request->getId(),
                    'user' => [
                        'id' => $request->getUser()->getId(),
                        'username' => $request->getUser()->getUsername(),
                        'name' => $request->getUser()->getName(),
                        'image' => $request->getUser()->getImage() ? '/uploads/profile_images/' . $request->getUser()->getImage() : '/images/default-avatar.png',
                    ]
                ];
            }, $pendingRequests),
            'sentRequests' => array_map(function($request) {
                return [
                    'id' => $request->getId(),
                    'friend' => [
                        'id' => $request->getFriend()->getId(),
                        'username' => $request->getFriend()->getUsername(),
                        'name' => $request->getFriend()->getName(),
                        'image' => $request->getFriend()->getImage() ? '/uploads/profile_images/' . $request->getFriend()->getImage() : '/images/default-avatar.png',
                    ]
                ];
            }, $sentRequests),
        ];

        return $this->json($data);
    }

    // API: search users
    #[Route('/api/friends/search', name: 'app_friends_search')]
    public function search(Request $request): JsonResponse
    {
        $session = $request->getSession();
        $userId = $session->get('user_id');
        if (!$userId) return $this->json([]);

        $userEntity = $this->entityManager->getRepository(User::class)->find($userId);
        if (!$userEntity) return $this->json([]);

        $query = $request->query->get('q', '');

        $users = $this->entityManager->getRepository(User::class)
            ->createQueryBuilder('u')
            ->where('u.username LIKE :query OR u.name LIKE :query')
            ->andWhere('u != :currentUser')
            ->setParameter('query', '%' . $query . '%')
            ->setParameter('currentUser', $userEntity)
            ->getQuery()
            ->getResult();

        return $this->json(array_map(function($user) {
            return [
                'id' => $user->getId(),
                'text' => $user->getUsername() ?: $user->getName(),
                'username' => $user->getUsername() ?: $user->getName(),
                'image' => $user->getImage() ? '/uploads/profile_images/' . $user->getImage() : '/images/default-avatar.png',
            ];
        }, $users));
    }

    // API: add friend
    #[Route('/api/friends/add/{username}', name: 'app_friends_add', methods: ['POST'])]
    public function addFriend(string $username, Request $request): JsonResponse
    {
        $session = $request->getSession();
        $userId = $session->get('user_id');
        if (!$userId) return $this->json(['success' => false, 'error' => 'Not authenticated']);

        $currentUser = $this->entityManager->getRepository(User::class)->find($userId);
        $targetUser = $this->entityManager->getRepository(User::class)->findOneBy(['username' => $username]);
        if (!$currentUser || !$targetUser) return $this->json(['success' => false, 'error' => 'User not found']);
        if ($currentUser->getId() === $targetUser->getId()) return $this->json(['success' => false, 'error' => 'Cannot add yourself as friend']);

        $existingInvitation = $this->entityManager->getRepository(Friendship::class)
            ->findOneBy(['user' => $currentUser, 'friend' => $targetUser, 'status' => 'pending']);

        if ($existingInvitation) return $this->json(['success' => false, 'error' => 'Invitation already sent']);

        $existingFriendship = $this->entityManager->getRepository(Friendship::class)
            ->findOneBy(['user' => $currentUser, 'friend' => $targetUser, 'status' => 'accepted'])
            ?? $this->entityManager->getRepository(Friendship::class)
                ->findOneBy(['user' => $targetUser, 'friend' => $currentUser, 'status' => 'accepted']);

        if ($existingFriendship) return $this->json(['success' => false, 'error' => 'You are already friends']);

        try {
            $invitation = new Friendship();
            $invitation->setUser($currentUser);
            $invitation->setFriend($targetUser);
            $invitation->setStatus('pending');
            $invitation->setCreatedAt(new \DateTime());
            $this->entityManager->persist($invitation);
            $this->entityManager->flush();
            return $this->json(['success' => true]);
        } catch (\Exception $e) {
            return $this->json(['success' => false, 'error' => 'Failed to send friend request']);
        }
    }

    // API: accept friend request
    #[Route('/api/friends/accept/{id}', name: 'app_friends_accept', methods: ['POST'])]
    public function acceptRequest(int $id, Request $request): JsonResponse
    {
        $session = $request->getSession();
        $userId = $session->get('user_id');
        if (!$userId) return $this->json(['success' => false, 'error' => 'Not authenticated']);

        $userEntity = $this->entityManager->getRepository(User::class)->find($userId);
        $friendship = $this->entityManager->getRepository(Friendship::class)->find($id);

        if (!$friendship || $friendship->getFriend()->getId() !== $userEntity->getId()) {
            return $this->json(['success' => false, 'error' => 'Request not found or access denied']);
        }

        try {
            $friendship->setStatus('accepted');
            $this->entityManager->flush();
            return $this->json(['success' => true]);
        } catch (\Exception $e) {
            return $this->json(['success' => false, 'error' => 'Failed to accept request']);
        }
    }

    // API: decline friend request
    #[Route('/api/friends/decline/{id}', name: 'app_friends_decline', methods: ['POST'])]
    public function declineRequest(int $id, Request $request): JsonResponse
    {
        $session = $request->getSession();
        $userId = $session->get('user_id');
        if (!$userId) return $this->json(['success' => false, 'error' => 'Not authenticated']);

        $userEntity = $this->entityManager->getRepository(User::class)->find($userId);
        $friendship = $this->entityManager->getRepository(Friendship::class)->find($id);
        if (!$friendship) return $this->json(['success' => false, 'error' => 'Request not found']);

        if ($friendship->getFriend()->getId() !== $userEntity->getId() &&
            $friendship->getUser()->getId() !== $userEntity->getId()) {
            return $this->json(['success' => false, 'error' => 'Access denied']);
        }

        try {
            $this->entityManager->remove($friendship);
            $this->entityManager->flush();
            return $this->json(['success' => true]);
        } catch (\Exception $e) {
            return $this->json(['success' => false, 'error' => 'Failed to decline request']);
        }
    }

    // API: remove friend
    #[Route('/api/friends/remove/{id}', name: 'app_friends_remove', methods: ['POST'])]
    public function removeFriend(int $id, Request $request): JsonResponse
    {
        $session = $request->getSession();
        $userId = $session->get('user_id');
        if (!$userId) return $this->json(['success' => false, 'error' => 'Not authenticated']);

        $userEntity = $this->entityManager->getRepository(User::class)->find($userId);
        $friendship = $this->entityManager->getRepository(Friendship::class)->find($id);
        if (!$friendship) return $this->json(['success' => false, 'error' => 'Friendship not found']);

        if ($friendship->getUser()->getId() !== $userEntity->getId() &&
            $friendship->getFriend()->getId() !== $userEntity->getId()) {
            return $this->json(['success' => false, 'error' => 'Access denied']);
        }

        try {
            $this->entityManager->remove($friendship);
            $this->entityManager->flush();
            return $this->json(['success' => true]);
        } catch (\Exception $e) {
            return $this->json(['success' => false, 'error' => 'Failed to remove friend']);
        }
    }
}
