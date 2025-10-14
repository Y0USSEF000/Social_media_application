<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Server;
use App\Entity\Friendship;
use App\Entity\UserServer;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\ServerRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ProfileController extends AbstractController
{
#[Route('/profile', name: 'app_profile')]
public function index(ServerRepository $serverRepo, Request $request, EntityManagerInterface $entityManager): Response
{
    $session = $request->getSession();
    $userId = $session->get('user_id');

    if (!$userId) {
        throw $this->createAccessDeniedException('You are not logged in.');
    }

    $user = $entityManager->getRepository(User::class)->find($userId);

    if (!$user) {
        throw $this->createNotFoundException('User not found');
    }

    if ($request->isMethod('POST')) {
        // Update user name
        $newName = $request->request->get('user_name');
        if (!empty($newName)) {
            $user->setName($newName);
        }

        // Profile Image Upload
        /** @var UploadedFile $imageFile */
        $imageFile = $request->files->get('profile_image');
        if ($imageFile && $imageFile->isValid()) {
            $mimeType = $imageFile->getMimeType();
            if (str_starts_with($mimeType, 'image/')) {
                $imageName = uniqid('', true) . '.' . $imageFile->guessExtension();
                $imageFile->move($this->getParameter('profile_images_dir'), $imageName);
                $user->setImage($imageName);
            }
        }

        // Banner Image Upload
        /** @var UploadedFile $bannerFile */
        $bannerFile = $request->files->get('banner_image');
        if ($bannerFile && $bannerFile->isValid()) {
            $mimeType = $bannerFile->getMimeType();
            if (str_starts_with($mimeType, 'image/')) {
                $bannerName = uniqid('', true) . '.' . $bannerFile->guessExtension();
                $bannerFile->move($this->getParameter('banner_images_dir'), $bannerName);
                $user->setBanner($bannerName);
            }
        }

        $entityManager->flush();

        // Update session
        $session->set('user_name', $user->getName());
        $session->set('user_image', $user->getImage());
        $session->set('user_banner', $user->getBanner());

        $this->addFlash('success', 'Profile updated successfully.');
    }

    // All servers owned by the user
    $servers = $serverRepo->findBy(['owner' => $user]);

    // Count friends
    $friendCount = $entityManager->getRepository(Friendship::class)
        ->createQueryBuilder('f')
        ->select('COUNT(f.id)')
        ->where('f.user = :userId OR f.friend = :userId')
        ->setParameter('userId', $userId)
        ->getQuery()
        ->getSingleScalarResult();

    // ✅ Count all servers the user has joined (UserServer table)
    $joinedServerCount = $entityManager->getRepository(UserServer::class)
        ->createQueryBuilder('us')
        ->select('COUNT(us.id)')
        ->where('us.user = :userId')
        ->setParameter('userId', $userId)
        ->getQuery()
        ->getSingleScalarResult();

    return $this->render('profile/index.html.twig', [
        'user' => $user,
        'servers' => $servers,
        'friend_Count' => $friendCount,
        'joinedServerCount' => $joinedServerCount, // 👈 added variable
    ]);
}


}
