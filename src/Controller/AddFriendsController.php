<?php

namespace App\Controller;

use App\Entity\Friendship;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;
use Psr\Log\LoggerInterface;


class AddFriendsController extends AbstractController
{
    #[Route('/friends', name: 'friends_select')]
    public function index(EntityManagerInterface $entityManager): Response
    {
        $currentUser = $this->getUser();

        $friends = [];
        if ($currentUser) {
            $friends = $entityManager->getRepository(Friendship::class)
                ->findBy(['user' => $currentUser]);
        }

        return $this->render('add_friends/index.html.twig', [
            'friends' => $friends
        ]);
    }
    #[Route('/friends/submit', name: 'friends_submit', methods: ['POST'])]
    public function submit(Request $request, EntityManagerInterface $entityManager, LoggerInterface $logger, SessionInterface $session): Response
    {
        // Retrieve user ID from session and fetch User entity
        $userId = $session->get('user_id');
        if (!$userId) {
            $this->addFlash('error', 'You must be logged in to add a friend.');
            $logger->warning('Unauthenticated user attempted to add friend');
            return $this->redirectToRoute('app_user');
        }

        $currentUser = $entityManager->getRepository(User::class)->find($userId);
        if (!$currentUser) {
            $this->addFlash('error', 'Invalid user session.');
            $logger->warning('User not found for session ID: ' . $userId);
            return $this->redirectToRoute('app_user');
        }

        // Log form data for debugging
        $logger->debug('Form data received', ['form_data' => $request->request->all()]);

        // Validate friend ID
        $friendId = (int) $request->request->get('friend');
        if ($friendId <= 0) {
            $this->addFlash('error', 'Invalid friend selection.');
            $logger->warning('Invalid friend ID: ' . $friendId);
            return $this->redirectToRoute('friends_select');
        }

        // Retrieve friend entity
        $friend = $entityManager->getRepository(User::class)->find($friendId);
        if (!$friend) {
            $this->addFlash('error', 'Selected user not found.');
            $logger->warning('User not found for ID: ' . $friendId);
            return $this->redirectToRoute('friends_select');
        }

        // Prevent self-friendship
        if ($friend->getId() === $currentUser->getId()) {
            $this->addFlash('error', 'You cannot add yourself as a friend.');
            $logger->info('Attempted self-friendship', ['user_id' => $currentUser->getId()]);
            return $this->redirectToRoute('friends_select');
        }

        // Check if friendship already exists
        $friendshipRepository = $entityManager->getRepository(Friendship::class);
        $existingFriendship = $friendshipRepository->findOneBy([
            'user' => $currentUser,
            'friend' => $friend,
        ]);

        if ($existingFriendship) {
            $this->addFlash('info', 'You are already friends with this user.');
            $logger->info('Friendship already exists', ['user_id' => $currentUser->getId(), 'friend_id' => $friend->getId()]);
            return $this->redirectToRoute('user_profile', ['id' => $friend->getId()]);
        }

        // Create new friendship
        try {
            $friendship = new Friendship();
            $friendship->setUser($currentUser);
            $friendship->setFriend($friend);

            $entityManager->persist($friendship);
            $entityManager->flush();

            $this->addFlash('success', 'Friend added successfully!');
            $logger->info('Friendship added', ['user_id' => $currentUser->getId(), 'friend_id' => $friend->getId()]);
        } catch (\Exception $e) {
            $this->addFlash('error', 'Failed to add friend due to a server error.');
            $logger->error('Failed to add friendship', [
                'error' => $e->getMessage(),
                'user_id' => $currentUser->getId(),
                'friend_id' => $friendId,
            ]);
            return $this->redirectToRoute('friends_select');
        }

        return $this->redirectToRoute('friends_select', ['id' => $friend->getId()]);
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
        ], $users);

        return $this->json(['results' => $results]);
    }
        // hadi dyal profile
    #[Route('/user/profile/{id}', name: 'user_profile')]
    public function userProfile(int $id, EntityManagerInterface $entityManager): Response
    {
        $user = $entityManager->getRepository(User::class)->find($id);

        if (!$user) {
            throw $this->createNotFoundException('User not found.');
        }

        return $this->render('add_friends/profile.html.twig', [
            'user' => $user
        ]);
    }
}
