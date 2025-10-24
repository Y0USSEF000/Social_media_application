<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class JoinServerController extends AbstractController
{
    #[Route('/join/server', name: 'app_join_server')]
    public function index(): Response
    {
        return $this->render('join_server/index.html.twig', [
            'controller_name' => 'JoinServerController',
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
