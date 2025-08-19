<?php

namespace App\Controller;

use App\Entity\Server;
use App\Entity\User;
use App\Repository\ServerRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface; 
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\Routing\Annotation\Route;

class ServerController extends AbstractController
{
    #[Route('/my-servers', name: 'app_my_servers')]
    public function myServers(ServerRepository $serverRepo, Request $request, EntityManagerInterface $em): Response
    {
        $session = $request->getSession();
        $userId = $session->get('user_id');

        if (!$userId) {
            return $this->redirectToRoute('app_user');
        }

        $user = $em->getRepository(User::class)->find($userId);
        if (!$user) {
            throw $this->createNotFoundException('User not found.');
        }

        $servers = $serverRepo->findBy(['owner' => $user]);

        return $this->render('server/my_servers.html.twig', [
            'servers' => $servers,
        ]);$name = $request->request->get('name');
            if (!$name) {
    $this->addFlash('error', 'Server name is required.');
    return $this->redirectToRoute('app_server_update', ['id' => $server->getId()]);
        }
    }

    #[Route('/add-server', name: 'app_add_server')]
    public function add(Request $request, EntityManagerInterface $em, ParameterBagInterface $params): Response
    {
        $session = $request->getSession();
        $userId = $session->get('user_id');

        if (!$userId) {
            return $this->redirectToRoute('app_user');
        }

        $user = $em->getRepository(User::class)->find($userId);
        if (!$user) {
            throw $this->createNotFoundException('User not found.');
        }

        if ($request->isMethod('POST')) {
           $name = $request->request->get('name');
        if (!$name) {
            $this->addFlash('error', 'Server name is required.');
            return $this->redirectToRoute('app_server_update', ['id' => $server->getId()]); 
}

            $description = $request->request->get('description');
            $color = $request->request->get('color');
            $status = $request->request->get('status');

            $imageFile = $request->files->get('image');
            $bannerFile = $request->files->get('banner');

            $uploadDir = $params->get('server_upload_dir') ?? $this->getParameter('kernel.project_dir') . '/public/uploads/servers';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0775, true);
            }

            $allowedMimeTypes = [
                'image/jpeg',
                'image/png',
                'image/gif',
                'image/webp',
                'video/mp4',
                'video/webm',
                'video/ogg',
                'video/mpeg',
            ];

            $imageFilename = null;
            $bannerFilename = null;

            // Upload image
            if ($imageFile && in_array($imageFile->getMimeType(), $allowedMimeTypes)) {
                $imageFilename = uniqid() . '-' . $imageFile->getClientOriginalName();
                try {
                    $imageFile->move($uploadDir, $imageFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', 'Media upload failed (image).');
                    $imageFilename = null;
                }
            }

            // Upload banner
            if ($bannerFile && in_array($bannerFile->getMimeType(), $allowedMimeTypes)) {
                $bannerFilename = uniqid() . '-' . $bannerFile->getClientOriginalName();
                try {
                    $bannerFile->move($uploadDir, $bannerFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', 'Media upload failed (banner).');
                    $bannerFilename = null;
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

            $this->addFlash('success', 'Server created.');
            return $this->redirectToRoute('app_my_servers');
        }

        return $this->render('server/add_server.html.twig');
    }

    #[Route('/server/update/{id}', name: 'app_server_update', methods: ['GET', 'POST'])]
    public function update(Request $request, EntityManagerInterface $em, ServerRepository $serverRepository, ParameterBagInterface $params, int $id): Response
    {
        $server = $serverRepository->find($id);
        if (!$server) {
            throw $this->createNotFoundException('Server not found');
        }

        $uploadDir = $params->get('server_upload_dir') ?? $this->getParameter('kernel.project_dir') . '/public/uploads/servers';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0775, true);
        }

        $allowedMimeTypes = [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'video/mp4',
            'video/webm',
            'video/ogg',
            'video/mpeg',
        ];

        if ($request->isMethod('POST')) {
             $name = $request->request->get('name');
        if (!$name) {
            $this->addFlash('error', 'Server name is required.');
            return $this->redirectToRoute('app_server_update', ['id' => $server->getId()]);
            }
            $server->setName($name);
            $server->setDescription($request->request->get('description'));
            $server->setColor($request->request->get('color'));
            $server->setStatus($request->request->get('status'));

            $imageFile = $request->files->get('image');
            if ($imageFile && in_array($imageFile->getMimeType(), $allowedMimeTypes)) {
                $imageFilename = uniqid() . '-' . $imageFile->getClientOriginalName();
                try {
                    $imageFile->move($uploadDir, $imageFilename);
                    $server->setImage($imageFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', 'Media upload failed (image).');
                }
            }

            $bannerFile = $request->files->get('banner');
            if ($bannerFile && in_array($bannerFile->getMimeType(), $allowedMimeTypes)) {
                $bannerFilename = uniqid() . '-' . $bannerFile->getClientOriginalName();
                try {
                    $bannerFile->move($uploadDir, $bannerFilename);
                    $server->setBanner($bannerFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', 'Media upload failed (banner).');
                }
            }

            $em->flush();

            $this->addFlash('success', 'Server updated successfully!');
            return $this->redirectToRoute('app_my_servers');
        }

        return $this->render('server/update.html.twig', [
            'server' => $server,
        ]);
    }

    #[Route('/servers', name: 'app_servers_list')]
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
