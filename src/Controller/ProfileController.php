<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Server;
use App\Entity\Friendship;
use App\Entity\UserServer;
use App\Entity\SocialLink;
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
            throw $this->createNotFoundException('User not found.');
        }

        // ✅ Handle profile update and description update in same route
        if ($request->isMethod('POST')) {

            // Update description if submitted
            $newDescription = $request->request->get('description');
            if ($newDescription !== null) {
                $user->setDescription($newDescription);
            }

            // Update name
            $newName = $request->request->get('user_name');
            if (!empty($newName)) {
                $user->setName($newName);
            }

            /** @var UploadedFile $imageFile */
            $imageFile = $request->files->get('profile_image');
            if ($imageFile && $imageFile->isValid() && str_starts_with($imageFile->getMimeType(), 'image/')) {
                $imageName = uniqid('', true) . '.' . $imageFile->guessExtension();
                $imageFile->move($this->getParameter('profile_images_dir'), $imageName);
                $user->setImage($imageName);
            }

            /** @var UploadedFile $bannerFile */
            $bannerFile = $request->files->get('banner_image');
            if ($bannerFile && $bannerFile->isValid() && str_starts_with($bannerFile->getMimeType(), 'image/')) {
                $bannerName = uniqid('', true) . '.' . $bannerFile->guessExtension();
                $bannerFile->move($this->getParameter('banner_images_dir'), $bannerName);
                $user->setBanner($bannerName);
            }

            $entityManager->flush();

            $session->set('user_name', $user->getName());
            $session->set('user_image', $user->getImage());
            $session->set('user_banner', $user->getBanner());
            $session->set('user_description', $user->getDescription());

            $this->addFlash('success', '✅ Profile updated successfully.');
        }

        // Servers
        $servers = $serverRepo->findBy(['owner' => $user]);

        // Friends count
        $friendCount = $entityManager->getRepository(Friendship::class)
            ->createQueryBuilder('f')
            ->select('COUNT(f.id)')
            ->where('f.user = :userId OR f.friend = :userId')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getSingleScalarResult();

        // Joined servers count
        $joinedServerCount = $entityManager->getRepository(UserServer::class)
            ->createQueryBuilder('us')
            ->select('COUNT(us.id)')
            ->where('us.user = :userId')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getSingleScalarResult();

        // Social links
        $socialLinks = $entityManager->getRepository(SocialLink::class)->findBy(['user' => $user]);

        // Extract username from URL for display
        $displayLinks = [];
        foreach ($socialLinks as $link) {
            $url = $link->getLink();
            $username = $this->extractUsername($url);
            $displayLinks[] = [
                'application' => $link->getApplication(),
                'username' => $username ?: $url,
                'link' => $url,
                'id' => $link->getId(),
            ];
        }

        return $this->render('profile/index.html.twig', [
            'user' => $user,
            'servers' => $servers,
            'friend_Count' => $friendCount,
            'joinedServerCount' => $joinedServerCount,
            'socialLinks' => $displayLinks,
        ]);
    }

    #[Route('/social/profile/delete/{id}', name: 'app_delete_social2', methods: ['POST'])]
    public function deleteSocial(SocialLink $socialLink, EntityManagerInterface $em, Request $request): Response
    {
        if ($this->isCsrfTokenValid('delete' . $socialLink->getId(), $request->request->get('_token'))) {
            $em->remove($socialLink);
            $em->flush();
            $this->addFlash('success', 'Social link deleted successfully.');
        } else {
            $this->addFlash('error', 'Invalid CSRF token.');
        }

        return $this->redirectToRoute('app_profile');
    }

    // Helper function to extract username from URL
    private function extractUsername(string $url): ?string
    {
        $parsed = parse_url($url);
        if (!isset($parsed['host'], $parsed['path'])) return null;

        $host = $parsed['host'];
        $path = trim($parsed['path'], '/');

        if (str_contains($host, 'instagram.com')) {
            $parts = explode('/', $path);
            return $parts[0] ?? null;
        }

        if (str_contains($host, 'tiktok.com')) {
            $parts = explode('/', $path);
            return $parts[1] ?? null;
        }

        return null;
    }

        #[Route('/logout/confirm', name: 'app_logout_confirm')]
    public function confirmedLogout(Request $request): Response
    {
        $session = $request->getSession();
        $session->clear();

        return $this->redirectToRoute('app_user');
    }
   
}
