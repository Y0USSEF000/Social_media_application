<?php

namespace App\Controller;

use App\Entity\Server;
use App\Entity\User;
use App\Repository\ServerRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface; 
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ServerController extends AbstractController
{
   #[Route('/my-servers', name: 'app_my_servers')]
    public function myServers(ServerRepository $serverRepo ,  Request $request): Response
    {
      $session = $request->getSession();
        $user = $session->get('user_id');

        if (!$user) {
            throw $this->createAccessDeniedException('You are not logged in.');
            return $this->redirectToRoute('app_user');
        }

        $servers = $serverRepo->findBy(['owner' => $user]);

        return $this->render('server/my_servers.html.twig', [
            'servers' => $servers,
        ]);
    }

   #[Route('/add-server', name: 'app_add_server')]
public function add(Request $request, EntityManagerInterface $em, ParameterBagInterface $params): Response
{
    $session = $request->getSession();
    $userId = $session->get('user_id');

    if (!$userId) {
        throw $this->createAccessDeniedException('You are not logged in.');
        return $this->redirectToRoute('app_user');
    }

    // ✅ Convert user_id to User object
    $user = $em->getRepository(User::class)->find($userId);

    if (!$user) {
        throw $this->createNotFoundException('User not found.');
    }

    if ($request->isMethod('POST')) {
        $name = $request->request->get('name');
        $description = $request->request->get('description');
        $color = $request->request->get('color');
        $status = $request->request->get('status');

        $imageFile = $request->files->get('image');
        $bannerFile = $request->files->get('banner');

        $uploadDir = $params->get('server_upload_dir');

        $imageFilename = null;
        $bannerFilename = null;

       if ($imageFile) {
    $imageFilename = $imageFile->getClientOriginalName(); // keep original name
    try {
        $imageFile->move($uploadDir, $imageFilename);
    } catch (FileException $e) {
        $this->addFlash('error', 'Image upload failed.');
        $imageFilename = $currentImage; // keep old name on failure
    }
}

if ($bannerFile) {
    $bannerFilename = $bannerFile->getClientOriginalName(); // keep original name
    try {
        $bannerFile->move($uploadDir, $bannerFilename);
    } catch (FileException $e) {
        $this->addFlash('error', 'Banner upload failed.');
        $bannerFilename = $currentBanner; // keep old name on failure
    }
}


        $server = new Server();
        $server->setName($name);
        $server->setDescription($description);
        $server->setColor($color);
        $server->setStatus($status);
        $server->setImage($imageFilename);
        $server->setBanner($bannerFilename);
        $server->setOwner($user); 

        $em->persist($server);
        $em->flush();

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
