<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class Page1Controller extends AbstractController
{
    #[Route('/page1', name: 'app_page1')]
    public function index(Request $request): Response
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

        return $this->render('page1/index.html.twig', [
            'user_name' => $userName,
            'user_image' => $userImage,
            'user_email' => $userEmail,
            'user_banner' => $userBanner,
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
