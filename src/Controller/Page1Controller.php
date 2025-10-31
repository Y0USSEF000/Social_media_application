<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\User;
use App\Entity\Server; // ✅ Add this line


class Page1Controller extends AbstractController
{
#[Route('/page1', name: 'app_page1')]
public function index(Request $request, EntityManagerInterface $entityManager): Response
{
    $session = $request->getSession();
    $userId = $session->get('user_id');

    if (!$userId) {
        return $this->redirectToRoute('app_user');
    }

    $userName = $session->get('user_name');
    $userEmail = $session->get('user_email');
    $userImage = $session->get('user_image');
    $userBanner = $session->get('user_banner');

    // Count all users
    $userCount = $entityManager->getRepository(User::class)
        ->createQueryBuilder('u')
        ->select('COUNT(u.id)')
        ->getQuery()
        ->getSingleScalarResult();

    // Count all servers
    $serverCount = $entityManager->getRepository(Server::class)
        ->createQueryBuilder('s')
        ->select('COUNT(s.id)')
        ->getQuery()
        ->getSingleScalarResult();

    // ✅ Get the last user (based on ID)
    $lastUser = $entityManager->getRepository(User::class)
        ->createQueryBuilder('u')
        ->orderBy('u.id', 'DESC')
        ->setMaxResults(1)
        ->getQuery()
        ->getOneOrNullResult();

        $lastServer = $entityManager->getRepository(Server::class)
        ->createQueryBuilder('u')
        ->orderBy('u.id', 'DESC')
        ->setMaxResults(1)
        ->getQuery()
        ->getOneOrNullResult();

        $AllserverCount = $entityManager->getRepository(Server::class)
            ->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->where('s.owner = :userId')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getSingleScalarResult();

        
    return $this->render('page1/index.html.twig', [
        'user_name' => $userName,
        'user_image' => $userImage,
        'user_email' => $userEmail,
        'user_banner' => $userBanner,
        'user_count' => $userCount,
        'server_count' => $serverCount,
        'AllserverCount' => $AllserverCount,
        'last_user' => $lastUser, 
        'last_server'=>$lastServer ,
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
