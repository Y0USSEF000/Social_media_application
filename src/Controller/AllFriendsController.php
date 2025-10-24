<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Friendship;
use App\Entity\MessageFriend;

use App\Entity\FriendRequest; // ✅ ADD THIS LINE
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\JsonResponse;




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
        return $this->redirectToRoute('app_user');
    }

    $user = $this->entityManager->getRepository(User::class)->find($userId);
    if (!$user) {
        throw $this->createNotFoundException('User not found');
    }

    // ✅ Accepted friends
    $friendships = $this->entityManager->getRepository(Friendship::class)
        ->createQueryBuilder('f')
        ->where('(f.user = :user OR f.friend = :user) AND f.status = :status')
        ->setParameter('user', $user)
        ->setParameter('status', 'accepted')
        ->getQuery()
        ->getResult();

    // ✅ Unread messages per friend
    $unreadMessages = $this->entityManager->getRepository(MessageFriend::class)
    ->createQueryBuilder('m')
    ->select('IDENTITY(m.user) AS sender_id, COUNT(m.id) AS unread_count')
    ->where('m.friend = :user AND m.isRead = false')
    ->setParameter('user', $user)
    ->groupBy('m.user')
    ->getQuery()
    ->getResult();


    $unreadMessagesByFriend = [];
    foreach ($unreadMessages as $um) {
        $unreadMessagesByFriend[$um['sender_id']] = $um['unread_count'];
    }

    $friends = array_map(function ($f) use ($user, $unreadMessagesByFriend) {
        $friend = ($f->getUser()->getId() === $user->getId()) ? $f->getFriend() : $f->getUser();
        return [
            'friend_id' => $friend->getId(),
            'name' => $friend->getName(),
            'username' => $friend->getEmail(),
            'image' => $friend->getImage() ? $friend->getImage() : '/images/default-avatar.png',
            'unread_count' => $unreadMessagesByFriend[$friend->getId()] ?? 0
        ];
    }, $friendships);

    // ✅ Pending requests received
    $pendingRequests = $this->entityManager->getRepository(FriendRequest::class)
        ->createQueryBuilder('r')
        ->where('r.friend = :user')
        ->setParameter('user', $user)
        ->getQuery()
        ->getResult();

    $pendingRequestsData = array_map(function ($req) {
        $sender = $req->getUser();
        return [
            'id' => $req->getId(),
            'name' => $sender->getName(),
            'username' => $sender->getEmail(),
            'image' => $sender->getImage() ? $sender->getImage() : '/images/default-avatar.png',
        ];
    }, $pendingRequests);

    // ✅ Sent requests
    $sentRequests = $this->entityManager->getRepository(FriendRequest::class)
        ->createQueryBuilder('r')
        ->where('r.user = :user')
        ->setParameter('user', $user)
        ->getQuery()
        ->getResult();

    $sentRequestsData = array_map(function ($req) {
        $receiver = $req->getFriend();
        return [
            'id' => $req->getId(),
            'name' => $receiver->getName(),
            'username' => $receiver->getEmail(),
            'image' => $receiver->getImage() ? $receiver->getImage() : '/images/default-avatar.png',
        ];
    }, $sentRequests);

    return $this->render('friendship/index.html.twig', [
        'user' => $user,
        'friends' => $friends,
        'pendingRequests' => $pendingRequestsData,
        'sentRequests' => $sentRequestsData,
        'pending_count' => count($pendingRequestsData),
        'sent_count' => count($sentRequestsData),
    ]);
}





#[Route('/friends/pending', name: 'app_pending_requests')]
public function pendingRequests(Request $request, EntityManagerInterface $entityManager, SessionInterface $session): Response
{
    $session = $request->getSession();
    $userId = $session->get('user_id');
    if (!$userId) {
        return $this->redirectToRoute('app_user');
    }

    $user = $entityManager->getRepository(User::class)->find($userId);

    // Fetch accepted friends for this user
    $friendships = $this->entityManager->getRepository(Friendship::class)
        ->createQueryBuilder('f')
        ->where('(f.user = :user OR f.friend = :user) AND f.status = :status')
        ->setParameter('user', $user)
        ->setParameter('status', 'accepted')
        ->getQuery()
        ->getResult();

    $friends = array_map(function ($f) use ($user) {
    $friend = ($f->getUser()->getId() === $user->getId()) ? $f->getFriend() : $f->getUser();
    return [
        'friend_id' => $friend->getId(),
        'name' => $friend->getName(),
        'username' => $friend->getEmail(),
        'image' => $friend->getImage()
            ? '' . $friend->getImage()
            : '/images/default-avatar.png',
    ];
}, $friendships);

    // Pending requests
    $pendingRequests = $this->entityManager->getRepository(FriendRequest::class)
        ->findBy(['friend' => $user]);

    $pendingRequestsData = array_map(function ($req) {
        $sender = $req->getUser();
        return [
            'id' => $req->getId(),
            'name' => $sender->getName(),
            'username' => $sender->getEmail(),
            'image' => $sender->getImage()
                ? '' . $sender->getImage()
                : '/images/default-avatar.png',
        ];
    }, $pendingRequests);

    return $this->render('friendship/index.html.twig', [
        'user' => $user,
        'friends' => $friends, // ✅ add this
        'pendingRequests' => $pendingRequestsData,
        'sentRequests' => [], // if you have none
        'pending_count' => count($pendingRequestsData),
        'sent_count' => 0,
    ]);
}

  // Accept friend request
    #[Route('/friends/accept/{id}', name: 'app_accept_friend', methods: ['POST'])]
public function acceptFriend(int $id): Response
{
    $friendRequest = $this->entityManager->getRepository(FriendRequest::class)->find($id);
    if ($friendRequest) {
        $friendship = new Friendship();
        $friendship->setUser($friendRequest->getUser());
        $friendship->setFriend($friendRequest->getFriend());
        $friendship->setStatus('accepted');

        $this->entityManager->persist($friendship);
        $this->entityManager->remove($friendRequest);
        $this->entityManager->flush();
    }

    // ✅ Redirect to the route that prepares $friends
    return $this->redirectToRoute('app_all_friends');
}


// Decline friend request
    #[Route('/friends/decline/{id}', name: 'app_decline_friend', methods: ['POST'])]
    public function declineFriend(int $id): Response
    {
        $friendRequest = $this->entityManager->getRepository(FriendRequest::class)->find($id);

        if ($friendRequest) {
            $this->entityManager->remove($friendRequest);
            $this->entityManager->flush();
        }

        return $this->redirectToRoute('app_all_friends');
    }
 // Remove friend
#[Route('/friends/remove/{friendId}', name: 'app_remove_friend', methods: ['POST'])]
public function removeFriend(Request $request, int $friendId): Response
{
    $session = $request->getSession();
    $userId = $session->get('user_id');

    if (!$userId) {
        return $this->redirectToRoute('app_user');
    }

    // CSRF token check
    $submittedToken = $request->request->get('_token');
    if (!$this->isCsrfTokenValid('remove-friend'.$friendId, $submittedToken)) {
        return $this->redirectToRoute('app_all_friends');
    }

    $user = $this->entityManager->getRepository(User::class)->find($userId);
    $friend = $this->entityManager->getRepository(User::class)->find($friendId);

    if (!$user || !$friend) {
        return $this->redirectToRoute('app_all_friends');
    }

    // Find the friendship in either direction
    $friendship = $this->entityManager->getRepository(Friendship::class)
        ->createQueryBuilder('f')
        ->where('(f.user = :user AND f.friend = :friend) OR (f.user = :friend AND f.friend = :user)')
        ->setParameter('user', $user)
        ->setParameter('friend', $friend)
        ->getQuery()
        ->getOneOrNullResult();

    if ($friendship) {
        $this->entityManager->remove($friendship);
        $this->entityManager->flush();
    }

    return $this->redirectToRoute('app_all_friends');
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
                'image' => $friend->getImage() ? 'image/' . $friend->getImage() : '/images/default-avatar.png',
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
                        'image' => $friend->getImage() ? '' . $friend->getImage() : '/images/default-avatar.png',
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
                        'image' => $request->getUser()->getImage() ? '//' . $request->getUser()->getImage() : '/images/default-avatar.png',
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
                        'image' => $request->getFriend()->getImage() ? '' . $request->getFriend()->getImage() : '/images/default-avatar.png',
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
                'image' => $user->getImage() ? '//' . $user->getImage() : '/images/default-avatar.png',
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
    #[Route('/api/messages/mark-read/{friendId}', name: 'app_mark_messages_read', methods: ['POST'])]
public function markMessagesRead(int $friendId, Request $request): JsonResponse
{
    $session = $request->getSession();
    $userId = $session->get('user_id');
    if (!$userId) {
        return $this->json(['success' => false, 'error' => 'Not authenticated'], 401);
    }

    $user = $this->entityManager->getRepository(User::class)->find($userId);
    $friend = $this->entityManager->getRepository(User::class)->find($friendId);
    if (!$user || !$friend) {
        return $this->json(['success' => false, 'error' => 'User not found'], 404);
    }

    $qb = $this->entityManager->createQueryBuilder();
    $qb->update(MessageFriend::class, 'm')
        ->set('m.isRead', ':read')
        ->where('m.friend = :user AND m.user = :friend AND m.isRead = false')
        ->setParameter('read', true)
        ->setParameter('user', $user)
        ->setParameter('friend', $friend);

    $qb->getQuery()->execute();

    return $this->json(['success' => true]);
}

    #[Route('/send-message/{friendId}', name: 'app_send_message')]
public function sendMessage(int $friendId): Response
{
    // redirect to chat page or open chat form
    return $this->render('message/chat.html.twig', [
        'friendId' => $friendId,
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