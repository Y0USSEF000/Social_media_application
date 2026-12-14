<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\UserServer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ServersJoinController extends AbstractController
{
    #[Route('/joined-servers', name: 'app_joined_servers')]
    public function joinedServers(Request $request, EntityManagerInterface $em): Response
    {
        $session = $request->getSession();
        $userId = $session->get('user_id');

        if (!$userId) {
            $this->addFlash('error', 'You must be logged in to view joined servers.');
            return $this->redirectToRoute('app_connexion');
        }

        $user = $em->getRepository(User::class)->find($userId);
        if (!$user) {
            $this->addFlash('error', 'Invalid user session.');
            throw $this->createNotFoundException('User not found.');
        }

        // Récupérer les UserServer pour cet utilisateur
        $userServers = $em->getRepository(UserServer::class)
            ->createQueryBuilder('us')
            ->join('us.server', 's')
            ->addSelect('s') // garde le serveur sans remplacer la racine
            ->where('us.user = :user')
            ->setParameter('user', $user)
            ->getQuery()
            ->getResult();

        $serversWithCount = [];
        $totalJoinedUsers = 0;

        foreach ($userServers as $us) {
            $server = $us->getServer(); // récupérer le serveur lié
            $joinedCount = $em->getRepository(UserServer::class)
                ->createQueryBuilder('us2')
                ->select('COUNT(us2.id)')
                ->where('us2.server = :server')
                ->setParameter('server', $server)
                ->getQuery()
                ->getSingleScalarResult();

            $serversWithCount[] = [
                'server' => $server,
                'joinedCount' => $joinedCount
            ];

            $totalJoinedUsers += (int)$joinedCount;
        }

        return $this->render('servers_join/index.html.twig', [
            'user' => $user,                  // <-- nouvelle variable
            'servers' => $serversWithCount,
            'totalJoinedUsers' => $totalJoinedUsers,
        ]);
    }
    #[Route('/quit-server/{serverId}', name: 'app_quit_server', methods: ['POST'])]
public function quitServer(int $serverId, Request $request, EntityManagerInterface $em): Response
{
    $session = $request->getSession();
    $userId = $session->get('user_id');

    if (!$userId) {
        $this->addFlash('error', 'You must be logged in to quit a server.');
        return $this->redirectToRoute('app_connexion');
    }

    $user = $em->getRepository(User::class)->find($userId);
    if (!$user) {
        $this->addFlash('error', 'User not found.');
        return $this->redirectToRoute('app_connexion');
    }

    if (!$this->isCsrfTokenValid('quit_server_' . $serverId, (string) $request->request->get('_token'))) {
        $this->addFlash('error', 'Invalid request, please try again.');
        return $this->redirectToRoute('app_joined_servers');
    }

    // Find the UserServer relation
    $userServer = $em->getRepository(\App\Entity\UserServer::class)
        ->findOneBy(['user' => $user, 'server' => $serverId]);

    if ($userServer) {
        $em->remove($userServer);
        $em->flush();
        $this->addFlash('success', 'You have successfully left the server.');
    } else {
        $this->addFlash('warning', 'You are not a member of this server.');
    }

    return $this->redirectToRoute('app_joined_servers');
}

}
