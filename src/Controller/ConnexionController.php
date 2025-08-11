<?php

namespace App\Controller;

use App\Entity\SocialLink;
use App\Entity\User;
use App\Repository\SocialLinkRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, Response, RedirectResponse};
use Symfony\Component\Routing\Annotation\Route;

class ConnexionController extends AbstractController
{
    #[Route('/connexion', name: 'app_connexion')]
    public function index(Request $request, EntityManagerInterface $entityManager, SocialLinkRepository $repo): Response
    {
        $session = $request->getSession();
        $userId = $session->get('user_id');

        if (!$userId) {
            // User not logged in, redirect to login page or error
            return $this->redirectToRoute('app_user'); // adjust to your login route
        }

        // Fetch User entity from database
        $user = $entityManager->getRepository(User::class)->find($userId);
        if (!$user) {
            throw $this->createNotFoundException('User not found');
        }

        if ($request->isMethod('POST')) {
            $app = $request->request->get('application');
            $link = $request->request->get('link');

            $social = new SocialLink();
            $social->setApplication($app);
            $social->setLink($link);
            $social->setUser($user); // Set User entity here

            $entityManager->persist($social);
            $entityManager->flush();

            return $this->redirectToRoute('app_connexion');
        }

        // Get all social links for this user
        $socialLinks = $repo->findBy(['user' => $user]);

        return $this->render('connexion/index.html.twig', [
            'socialLinks' => $socialLinks,
        ]);
    }

    #[Route('/social/delete/{id}', name: 'delete_social')]
    public function delete(SocialLink $link, EntityManagerInterface $entityManager): RedirectResponse
    {
        $entityManager->remove($link);
        $entityManager->flush();

        return $this->redirectToRoute('app_connexion');
    }
}
