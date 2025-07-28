<?php

namespace App\Controller;

use App\Entity\Server;
use App\Repository\ServerRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ServerController extends AbstractController
{
    #[Route('/my-servers', name: 'app_my_servers')]
    public function list(ServerRepository $serverRepository, Request $request): Response
    {
        $session = $request->getSession();
        $owner = $session->get('user_name');

        if (!$owner) {
            return $this->redirectToRoute('app_user'); 
        }

        $servers = $serverRepository->findBy(['owner' => $owner]);

        return $this->render('server/my_servers.html.twig', [
            'servers' => $servers,
            'owner' => $owner,
        ]);
    }

    #[Route('/add-server', name: 'app_add_server')]
    public function add(Request $request, EntityManagerInterface $em): Response
    {
        $session = $request->getSession();
        $owner = $session->get('user_name');

        if (!$owner) {
            return $this->redirectToRoute('app_user');
        }

        if ($request->isMethod('POST')) {
            $server = new Server();
            $server->setName($request->request->get('name'));
            $server->setImage($request->request->get('image'));
            $server->setDescription($request->request->get('description'));
            $server->setColor($request->request->get('color'));
            $server->setStatus($request->request->get('status'));
            $server->setCreatedAt(new \DateTime());
            $server->setOwner($owner);

            $em->persist($server);
            $em->flush();

            $this->addFlash('success', 'Server added successfully!');
            return $this->redirectToRoute('app_my_servers');
        }

        return $this->render('server/add_server.html.twig');
    }

    #[Route('/servers', name: 'app_servers')]
    public function showAll(ServerRepository $serverRepository): Response
    {
        $servers = $serverRepository->findAll();

        return $this->render('server/all_servers.html.twig', [
            'servers' => $servers
        ]);
    }
    #[Route('/server/join/{id}', name: 'app_join_server')]
public function join(Server $server): Response
{
    return $this->render('server/join.html.twig', [
        'server' => $server
    ]);
}
#[Route('/server/delete/{id}', name: 'app_delete_server', methods: ['POST', 'DELETE'])]
public function delete(Server $server, EntityManagerInterface $em): Response
{
    $em->remove($server);
    $em->flush();

    $this->addFlash('success', 'Server deleted successfully!');
    return $this->redirectToRoute('app_my_servers');
}


}
