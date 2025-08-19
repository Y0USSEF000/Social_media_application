<?php

namespace App\Controller;

use App\Entity\Server;
use App\Entity\User;
use App\Entity\UserServer;
use App\Entity\ServerRoom;
use App\Repository\ServerRoomRepository;
use App\Repository\ServerRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\Routing\Annotation\Route;
use Psr\Log\LoggerInterface;

class ServerController extends AbstractController
{
    private $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    #[Route('/my-servers', name: 'app_my_servers')]
    public function myServers(ServerRepository $serverRepo, Request $request, EntityManagerInterface $em): Response
    {
        $session = $request->getSession();
        $userId = $session->get('user_id');
        $this->logger->debug('Accessing my servers', ['user_id' => $userId]);

        if (!$userId) {
            $this->addFlash('error', 'You must be logged in to view your servers.');
            $this->logger->warning('Unauthenticated user attempted to access my servers');
            return $this->redirectToRoute('app_user');
        }

        $user = $em->getRepository(User::class)->find($userId);
        if (!$user) {
            $this->addFlash('error', 'Invalid user session.');
            $this->logger->warning('User not found for session ID: ' . $userId);
            throw $this->createNotFoundException('User not found.');
        }

        $servers = $serverRepo->findBy(['owner' => $user]);

        return $this->render('server/my_servers.html.twig', [
            'servers' => $servers,
        ]);
    }

    #[Route('/add-server', name: 'app_add_server', methods: ['GET', 'POST'])]
    public function add(Request $request, EntityManagerInterface $em, ParameterBagInterface $params): Response
    {
        $session = $request->getSession();
        $userId = $session->get('user_id');
        $this->logger->debug('Accessing add server', ['user_id' => $userId]);

        if (!$userId) {
            $this->addFlash('error', 'You must be logged in to add a server.');
            $this->logger->warning('Unauthenticated user attempted to add server');
            return $this->redirectToRoute('app_user');
        }

        $user = $em->getRepository(User::class)->find($userId);
        if (!$user) {
            $this->addFlash('error', 'Invalid user session.');
            $this->logger->warning('User not found for session ID: ' . $userId);
            throw $this->createNotFoundException('User not found.');
        }

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('add_server', $request->request->get('_csrf_token'))) {
                $this->addFlash('error', 'Invalid CSRF token.');
                $this->logger->warning('Invalid CSRF token in add server submission', ['user_id' => $userId]);
                return $this->redirectToRoute('app_add_server');
            }

            $name = $request->request->get('name');
            if (!$name) {
                $this->addFlash('error', 'Server name is required.');
                $this->logger->warning('Server name missing in add server request', ['user_id' => $userId]);
                return $this->redirectToRoute('app_add_server');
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

            $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $maxFileSize = 5 * 1024 * 1024; // 5MB

            $imageFilename = null;
            $bannerFilename = null;

            // Upload image
            if ($imageFile) {
                if (!in_array($imageFile->getMimeType(), $allowedMimeTypes)) {
                    $this->addFlash('error', 'Invalid image file type.');
                    $this->logger->warning('Invalid image file type', ['user_id' => $userId, 'mime_type' => $imageFile->getMimeType()]);
                    return $this->redirectToRoute('app_add_server');
                }
                if ($imageFile->getSize() > $maxFileSize) {
                    $this->addFlash('error', 'Image file size exceeds 5MB.');
                    $this->logger->warning('Image file size too large', ['user_id' => $userId, 'size' => $imageFile->getSize()]);
                    return $this->redirectToRoute('app_add_server');
                }
                $imageFilename = uniqid() . '-' . $imageFile->getClientOriginalName();
                try {
                    $imageFile->move($uploadDir, $imageFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', 'Image upload failed.');
                    $this->logger->error('Image upload failed', ['error' => $e->getMessage(), 'user_id' => $userId]);
                    return $this->redirectToRoute('app_add_server');
                }
            }

            // Upload banner
            if ($bannerFile) {
                if (!in_array($bannerFile->getMimeType(), $allowedMimeTypes)) {
                    $this->addFlash('error', 'Invalid banner file type.');
                    $this->logger->warning('Invalid banner file type', ['user_id' => $userId, 'mime_type' => $bannerFile->getMimeType()]);
                    return $this->redirectToRoute('app_add_server');
                }
                if ($bannerFile->getSize() > $maxFileSize) {
                    $this->addFlash('error', 'Banner file size exceeds 5MB.');
                    $this->logger->warning('Banner file size too large', ['user_id' => $userId, 'size' => $bannerFile->getSize()]);
                    return $this->redirectToRoute('app_add_server');
                }
                $bannerFilename = uniqid() . '-' . $bannerFile->getClientOriginalName();
                try {
                    $bannerFile->move($uploadDir, $bannerFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', 'Banner upload failed.');
                    $this->logger->error('Banner upload failed', ['error' => $e->getMessage(), 'user_id' => $userId]);
                    return $this->redirectToRoute('app_add_server');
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

            try {
                $em->persist($server);
                $em->flush();
                $this->addFlash('success', 'Server created successfully.');
                $this->logger->info('Server created', ['user_id' => $user->getId(), 'server_id' => $server->getId()]);
                return $this->redirectToRoute('app_my_servers');
            } catch (\Exception $e) {
                $this->addFlash('error', 'Failed to create server due to a server error.');
                $this->logger->error('Server creation failed', ['error' => $e->getMessage(), 'user_id' => $userId]);
                return $this->redirectToRoute('app_add_server');
            }
        }

        return $this->render('server/add_server.html.twig');
    }

    #[Route('/server/update/{id}', name: 'app_server_update', methods: ['GET', 'POST'])]
    public function update(Request $request, EntityManagerInterface $em, ServerRepository $serverRepository, ParameterBagInterface $params, int $id): Response
    {
        $server = $serverRepository->find($id);
        if (!$server) {
            $this->addFlash('error', 'Server not found.');
            $this->logger->warning('Server not found for ID: ' . $id);
            throw $this->createNotFoundException('Server not found');
        }

        $session = $request->getSession();
        $userId = $session->get('user_id');
        $this->logger->debug('Accessing update server', ['user_id' => $userId, 'server_id' => $id]);

        if (!$userId || $server->getOwner()->getId() !== $userId) {
            $this->addFlash('error', 'You are not authorized to update this server.');
            $this->logger->warning('Unauthorized update attempt', ['user_id' => $userId, 'server_id' => $id]);
            return $this->redirectToRoute('app_my_servers');
        }

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('update_server_' . $server->getId(), $request->request->get('_csrf_token'))) {
                $this->addFlash('error', 'Invalid CSRF token.');
                $this->logger->warning('Invalid CSRF token in update server submission', ['server_id' => $id]);
                return $this->redirectToRoute('app_server_update', ['id' => $server->getId()]);
            }

            $name = $request->request->get('name');
            if (!$name) {
                $this->addFlash('error', 'Server name is required.');
                $this->logger->warning('Server name missing in update request', ['server_id' => $id]);
                return $this->redirectToRoute('app_server_update', ['id' => $server->getId()]);
            }

            $uploadDir = $params->get('server_upload_dir') ?? $this->getParameter('kernel.project_dir') . '/public/uploads/servers';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0775, true);
            }

            $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $maxFileSize = 5 * 1024 * 1024; // 5MB

            $imageFile = $request->files->get('image');
            if ($imageFile) {
                if (!in_array($imageFile->getMimeType(), $allowedMimeTypes)) {
                    $this->addFlash('error', 'Invalid image file type.');
                    $this->logger->warning('Invalid image file type', ['server_id' => $id, 'mime_type' => $imageFile->getMimeType()]);
                    return $this->redirectToRoute('app_server_update', ['id' => $server->getId()]);
                }
                if ($imageFile->getSize() > $maxFileSize) {
                    $this->addFlash('error', 'Image file size exceeds 5MB.');
                    $this->logger->warning('Image file size too large', ['server_id' => $id, 'size' => $imageFile->getSize()]);
                    return $this->redirectToRoute('app_server_update', ['id' => $server->getId()]);
                }
                $imageFilename = uniqid() . '-' . $imageFile->getClientOriginalName();
                try {
                    $imageFile->move($uploadDir, $imageFilename);
                    $server->setImage($imageFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', 'Image upload failed.');
                    $this->logger->error('Image upload failed', ['error' => $e->getMessage(), 'server_id' => $id]);
                    return $this->redirectToRoute('app_server_update', ['id' => $server->getId()]);
                }
            }

            $bannerFile = $request->files->get('banner');
            if ($bannerFile) {
                if (!in_array($bannerFile->getMimeType(), $allowedMimeTypes)) {
                    $this->addFlash('error', 'Invalid banner file type.');
                    $this->logger->warning('Invalid banner file type', ['server_id' => $id, 'mime_type' => $bannerFile->getMimeType()]);
                    return $this->redirectToRoute('app_server_update', ['id' => $server->getId()]);
                }
                if ($bannerFile->getSize() > $maxFileSize) {
                    $this->addFlash('error', 'Banner file size exceeds 5MB.');
                    $this->logger->warning('Banner file size too large', ['server_id' => $id, 'size' => $bannerFile->getSize()]);
                    return $this->redirectToRoute('app_server_update', ['id' => $server->getId()]);
                }
                $bannerFilename = uniqid() . '-' . $bannerFile->getClientOriginalName();
                try {
                    $bannerFile->move($uploadDir, $bannerFilename);
                    $server->setBanner($bannerFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', 'Banner upload failed.');
                    $this->logger->error('Banner upload failed', ['error' => $e->getMessage(), 'server_id' => $id]);
                    return $this->redirectToRoute('app_server_update', ['id' => $server->getId()]);
                }
            }

            $server->setName($name);
            $server->setDescription($request->request->get('description'));
            $server->setColor($request->request->get('color'));
            $server->setStatus($request->request->get('status'));

            try {
                $em->flush();
                $this->addFlash('success', 'Server updated successfully.');
                $this->logger->info('Server updated', ['server_id' => $server->getId(), 'user_id' => $userId]);
                return $this->redirectToRoute('app_my_servers');
            } catch (\Exception $e) {
                $this->addFlash('error', 'Failed to update server due to a server error.');
                $this->logger->error('Server update failed', ['error' => $e->getMessage(), 'server_id' => $id]);
                return $this->redirectToRoute('app_server_update', ['id' => $server->getId()]);
            }
        }

        return $this->render('server/update.html.twig', [
            'server' => $server,
        ]);
    }

 #[Route('/servers', name: 'app_servers_list', methods: ['GET'])]
public function showAll(ServerRepository $serverRepository, EntityManagerInterface $em, Request $request): Response
{
    // Récupérer tous les serveurs
    $servers = $serverRepository->findAll();

    // Récupérer l'utilisateur connecté
    $session = $request->getSession();
    $userId = $session->get('user_id');
    $joinedServerIds = [];

    if ($userId) {
        $user = $em->getRepository(User::class)->find($userId);

        if ($user) {
            // Récupérer tous les UserServer pour cet utilisateur
            $joinedServers = $em->getRepository(UserServer::class)->findBy(['user' => $user]);
            
            // Extraire uniquement les IDs des serveurs
            $joinedServerIds = array_map(fn($us) => $us->getServer()->getId(), $joinedServers);
        }
    }

    return $this->render('server/all_servers.html.twig', [
        'servers' => $servers,
        'joinedServerIds' => $joinedServerIds, // passer à Twig
    ]);
}




    #[Route('/server/join/{id}', name: 'app_join_server', methods: ['GET', 'POST'])]
    public function join(Request $request, Server $server, EntityManagerInterface $em, LoggerInterface $logger): Response
    {
        $session = $request->getSession();
        $userId = $session->get('user_id');
        $logger->debug('Join server attempt', ['user_id' => $userId, 'server_id' => $server->getId()]);

        if (!$userId) {
            $this->addFlash('error', 'You must be logged in to join a server.');
            $logger->warning('Unauthenticated user attempted to join server', ['server_id' => $server->getId()]);
            return $this->redirectToRoute('app_user');
        }

        $user = $em->getRepository(User::class)->find($userId);
        if (!$user) {
            $this->addFlash('error', 'Invalid user session.');
            $logger->warning('User not found for session ID: ' . $userId);
            throw $this->createNotFoundException('User not found.');
        }

        if ($request->isMethod('POST')) {
            $submittedToken = $request->request->get('_csrf_token');
            $logger->debug('CSRF token check', ['submitted_token' => $submittedToken, 'token_id' => 'join_server_' . $server->getId()]);
            if (!$this->isCsrfTokenValid('join_server_' . $server->getId(), $submittedToken)) {
                $this->addFlash('error', 'Invalid CSRF token.');
                $logger->warning('Invalid CSRF token in join server submission', ['server_id' => $server->getId(), 'submitted_token' => $submittedToken]);
                return $this->redirectToRoute('app_join_server', ['id' => $server->getId()]);
            }

            $userServer = $em->getRepository(UserServer::class)->findOneBy([
                'user' => $user,
                'server' => $server,
            ]);

            if ($userServer) {
                $this->addFlash('info', 'You are already a member of this server.');
                $logger->info('User already a member of server', ['user_id' => $user->getId(), 'server_id' => $server->getId()]);
                return $this->redirectToRoute('app_join_server', ['id' => $server->getId()]);
            }

            try {
                $userServer = new UserServer();
                $userServer->setUser($user);
                $userServer->setServer($server);

                $em->persist($userServer);
                $em->flush();

                $this->addFlash('success', 'Successfully joined server ' . $server->getName() . '!');
                $logger->info('User joined server', ['user_id' => $user->getId(), 'server_id' => $server->getId()]);
                return $this->redirectToRoute('app_join_server', ['id' => $server->getId()]);
            } catch (\Exception $e) {
                $this->addFlash('error', 'Failed to join server due to a server error.');
                $logger->error('Failed to join server', [
                    'error' => $e->getMessage(),
                    'user_id' => $user->getId(),
                    'server_id' => $server->getId(),
                ]);
                return $this->redirectToRoute('app_join_server', ['id' => $server->getId()]);
            }
        }

        return $this->render('server/join.html.twig', [
            'server' => $server
        ]);
    }

    #[Route('/server/delete/{id}', name: 'app_delete_server', methods: ['POST'])]
    public function delete(Request $request, Server $server, EntityManagerInterface $em): Response
    {
        $session = $request->getSession();
        $userId = $session->get('user_id');
        $this->logger->debug('Delete server attempt', ['user_id' => $userId, 'server_id' => $server->getId()]);

        if (!$userId || $server->getOwner()->getId() !== $userId) {
            $this->addFlash('error', 'You are not authorized to delete this server.');
            $this->logger->warning('Unauthorized delete attempt', ['user_id' => $userId, 'server_id' => $server->getId()]);
            return $this->redirectToRoute('app_my_servers');
        }

        if (!$this->isCsrfTokenValid('delete_server_' . $server->getId(), $request->request->get('_csrf_token'))) {
            $this->addFlash('error', 'Invalid CSRF token.');
            $this->logger->warning('Invalid CSRF token in delete server submission', ['server_id' => $server->getId()]);
            return $this->redirectToRoute('app_my_servers');
        }

        try {
            $em->remove($server);
            $em->flush();
            $this->addFlash('success', 'Server deleted successfully.');
            $this->logger->info('Server deleted', ['server_id' => $server->getId(), 'user_id' => $userId]);
        } catch (\Exception $e) {
            $this->addFlash('error', 'Failed to delete server due to a server error.');
            $this->logger->error('Server deletion failed', ['error' => $e->getMessage(), 'server_id' => $server->getId()]);
        }

        return $this->redirectToRoute('app_my_servers');
    }
 #[Route('/server/{id}/rooms', name: 'app_server_rooms_users', methods: ['GET', 'POST'])]
public function showRooms(
    Server $server,
    ServerRoomRepository $roomRepository, // repository correct
    Request $request
): Response {
    // Récupérer toutes les rooms du serveur triées par stepNumber
    $rooms = $roomRepository->findBy(
        ['server' => $server],
        ['stepNumber' => 'ASC']
    );

    return $this->render('server/rooms_join.html.twig', [
        'server' => $server,
        'rooms' => $rooms,
    ]);
}


    #[Route('/server/{serverId}/send-message', name: 'app_send_message', methods: ['POST'])]
    public function sendMessage(Request $request, int $serverId, EntityManagerInterface $em, LoggerInterface $logger): Response
    {
        $session = $request->getSession();
        $userId = $session->get('user_id');
        $logger->debug('Send message attempt', ['user_id' => $userId, 'server_id' => $serverId]);

        if (!$userId) {
            $this->addFlash('error', 'You must be logged in to send a message.');
            $logger->warning('Unauthenticated user attempted to send message', ['server_id' => $serverId]);
            return $this->redirectToRoute('app_user');
        }

        try {
            $user = $em->getRepository(User::class)->find($userId);
            if (!$user) {
                $this->addFlash('error', 'Invalid user session.');
                $logger->warning('User not found for session ID: ' . $userId);
                throw $this->createNotFoundException('User not found.');
            }
        } catch (\Exception $e) {
            $this->addFlash('error', 'Failed to retrieve user: ' . $e->getMessage());
            $logger->error('User retrieval failed', ['user_id' => $userId, 'error' => $e->getMessage()]);
            return $this->redirectToRoute('app_user');
        }

        $server = $em->getRepository(Server::class)->find($serverId);
        if (!$server) {
            $this->addFlash('error', 'Server not found.');
            $logger->warning('Server not found for ID: ' . $serverId);
            throw $this->createNotFoundException('Server not found.');
        }

        // Verify user is a member of the server
        $userServer = $em->getRepository(UserServer::class)->findOneBy(['user' => $user, 'server' => $server]);
        if (!$userServer) {
            $this->addFlash('error', 'You are not a member of this server.');
            $logger->warning('User not a member of server', ['user_id' => $userId, 'server_id' => $serverId]);
            return $this->redirectToRoute('app_join_server', ['id' => $serverId]);
        }

        if (!$this->isCsrfTokenValid('send_message_' . $server->getId(), $request->request->get('_csrf_token'))) {
            $this->addFlash('error', 'Invalid CSRF token.');
            $logger->warning('Invalid CSRF token in send message submission', [
                'server_id' => $serverId,
                'submitted_token' => $request->request->get('_csrf_token'),
                'session_id' => session_id(),
            ]);
            return $this->redirectToRoute('app_server_rooms', ['serverId' => $serverId]);
        }

        $roomId = $request->request->get('room_id');
        $room = $em->getRepository(ServerRoom::class)->find($roomId);
        if (!$room || $room->getServer()->getId() !== $serverId) {
            $this->addFlash('error', 'Invalid room.');
            $logger->warning('Invalid room in send message submission', ['room_id' => $roomId, 'server_id' => $serverId]);
            return $this->redirectToRoute('app_server_rooms', ['serverId' => $serverId]);
        }

        $content = $request->request->get('message');
        if (!$content) {
            $this->addFlash('error', 'Message content is required.');
            $logger->warning('Message content missing', ['user_id' => $userId, 'server_id' => $serverId]);
            return $this->redirectToRoute('app_server_rooms', ['serverId' => $serverId]);
        }

        try {
            $message = new Message();
            $message->setContent($content);
            $message->setUser($user);
            $message->setRoom($room);
            $em->persist($message);
            $em->flush();
            $this->addFlash('success', 'Message sent successfully.');
            $logger->info('Message sent', ['user_id' => $userId, 'server_id' => $serverId, 'room_id' => $roomId]);
        } catch (\Exception $e) {
            $this->addFlash('error', 'Failed to send message: ' . $e->getMessage());
            $logger->error('Message sending failed', [
                'error' => $e->getMessage(),
                'user_id' => $userId,
                'server_id' => $serverId,
                'room_id' => $roomId,
            ]);
        }

        return $this->redirectToRoute('app_server_rooms', ['serverId' => $serverId]);
    }
    
}