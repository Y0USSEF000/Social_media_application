<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Friendship;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class FriendshipController extends AbstractController
{
    private EntityManagerInterface $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    #[Route('/friend/profile/{id}', name: 'app_friend_profile')]
    public function friendProfile(int $id, Request $request): Response
    {
        $session = $request->getSession();
        $userId = $session->get('user_id');

        if (!$userId) {
            $this->addFlash('error', 'You must be logged in to view profiles.');
            return $this->redirectToRoute('app_user');
        }

        $currentUser = $this->entityManager->getRepository(User::class)->find($userId);
        $friendUser = $this->entityManager->getRepository(User::class)->find($id);

        if (!$currentUser || !$friendUser) {
            $this->addFlash('error', 'User not found.');
            return $this->redirectToRoute('app_my_friends');
        }

        // Vérifier si c'est bien un ami
        $friendship = $this->entityManager->getRepository(Friendship::class)
            ->createQueryBuilder('f')
            ->where('f.status = :accepted')
            ->andWhere('(f.user = :user AND f.friend = :friend) OR (f.user = :friend AND f.friend = :user)')
            ->setParameter('accepted', 'accepted')
            ->setParameter('user', $currentUser)
            ->setParameter('friend', $friendUser)
            ->getQuery()
            ->getOneOrNullResult();

        if (!$friendship) {
            $this->addFlash('error', 'You can only view profiles of your friends.');
            return $this->redirectToRoute('app_my_friends');
        }

        // Compter les amis communs
        $mutualFriends = $this->getMutualFriends($currentUser, $friendUser);

        return $this->render('friends/friend_profile.html.twig', [
            'friend' => $friendUser,
            'currentUser' => $currentUser,
            'mutualFriends' => $mutualFriends,
            'friendship' => $friendship,
        ]);
    }

    #[Route('/friends/all-profiles', name: 'app_all_friends_profiles')]
    public function allFriendsProfiles(Request $request): Response
    {
        $session = $request->getSession();
        $userId = $session->get('user_id');

        if (!$userId) {
            $this->addFlash('error', 'You must be logged in to view friends profiles.');
            return $this->redirectToRoute('app_user');
        }

        $currentUser = $this->entityManager->getRepository(User::class)->find($userId);
        if (!$currentUser) {
            $this->addFlash('error', 'User not found.');
            return $this->redirectToRoute('app_user');
        }

        // Récupérer tous les amis
        $friendships = $this->entityManager->createQuery('
            SELECT f 
            FROM App\Entity\Friendship f 
            WHERE f.status = :accepted 
            AND (f.user = :user OR f.friend = :user)
        ')
        ->setParameter('accepted', 'accepted')
        ->setParameter('user', $currentUser)
        ->getResult();

        $friends = [];
        foreach ($friendships as $friendship) {
            $friend = $friendship->getUser()->getId() === $currentUser->getId() 
                ? $friendship->getFriend() 
                : $friendship->getUser();
            $friends[] = $friend;
        }

        return $this->render('friends/all_profiles.html.twig', [
            'friends' => $friends,
            'currentUser' => $currentUser,
        ]);
    }

    private function getMutualFriends(User $user1, User $user2): array
    {
        // Amis de l'utilisateur 1
        $user1Friends = $this->entityManager->createQuery('
            SELECT CASE 
                WHEN f.user = :user1 THEN f.friend 
                ELSE f.user 
            END as friend
            FROM App\Entity\Friendship f 
            WHERE f.status = :accepted 
            AND (f.user = :user1 OR f.friend = :user1)
        ')
        ->setParameter('user1', $user1)
        ->setParameter('accepted', 'accepted')
        ->getResult();

        // Amis de l'utilisateur 2
        $user2Friends = $this->entityManager->createQuery('
            SELECT CASE 
                WHEN f.user = :user2 THEN f.friend 
                ELSE f.user 
            END as friend
            FROM App\Entity\Friendship f 
            WHERE f.status = :accepted 
            AND (f.user = :user2 OR f.friend = :user2)
        ')
        ->setParameter('user2', $user2)
        ->setParameter('accepted', 'accepted')
        ->getResult();

        // Trouver les amis communs
        $user1FriendIds = array_map(fn($result) => $result['friend']->getId(), $user1Friends);
        $user2FriendIds = array_map(fn($result) => $result['friend']->getId(), $user2Friends);

        $mutualFriendIds = array_intersect($user1FriendIds, $user2FriendIds);
        
        // Retirer les utilisateurs eux-mêmes
        $mutualFriendIds = array_filter($mutualFriendIds, fn($id) => $id !== $user1->getId() && $id !== $user2->getId());

        return $this->entityManager->getRepository(User::class)->findBy(['id' => $mutualFriendIds]);
    }

        #[Route('/logout/confirm', name: 'app_logout_confirm')]
    public function confirmedLogout(Request $request): Response
    {
        $session = $request->getSession();
        $session->clear();

        return $this->redirectToRoute('app_user');
    }
}