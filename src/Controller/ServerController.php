<?php

namespace App\Controller;

use App\Entity\Server;
use App\Entity\User;
use App\Entity\UserServer;
use App\Entity\Message;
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
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\String\Slugger\SluggerInterface;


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
        // Récupérer les champs
        $name = trim($request->request->get('name'));
        $description = trim($request->request->get('description'));
        $color = $request->request->get('color');
        $status = $request->request->get('status');

        // Validation obligatoire
        if (!$name) {
            $this->addFlash('error', 'Server name is required.');
            return $this->redirectToRoute('app_add_server');
        }

        // Gestion des fichiers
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
        if ($imageFile) {
            if (in_array($imageFile->getMimeType(), $allowedMimeTypes)) {
                $imageFilename = uniqid() . '-' . $imageFile->getClientOriginalName();
                try {
                    $imageFile->move($uploadDir, $imageFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', 'Image upload failed.');
                    $imageFilename = null;
                }
            } else {
                $this->addFlash('error', 'Unsupported file type for image.');
            }
        }

        // Upload banner
        if ($bannerFile) {
            if (in_array($bannerFile->getMimeType(), $allowedMimeTypes)) {
                $bannerFilename = uniqid() . '-' . $bannerFile->getClientOriginalName();
                try {
                    $bannerFile->move($uploadDir, $bannerFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', 'Banner upload failed.');
                    $bannerFilename = null;
                }
            } else {
                $this->addFlash('error', 'Unsupported file type for banner.');
            }
        }

        // Création du serveur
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

        $this->addFlash('success', 'Server created successfully!');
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
            $server->setName($request->request->get('name'));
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

    #[Route('/server/delete/{id}', name: 'app_delete_server', methods: ['POST', 'DELETE'])]
    public function delete(Server $server, EntityManagerInterface $em): Response
    {
        $em->remove($server);
        $em->flush();

        $this->addFlash('success', 'Server deleted successfully!');
        return $this->redirectToRoute('app_my_servers');
    }
 #[Route('/server/{serverId}/rooms/{roomId?}', name: 'app_server_rooms_users', methods: ['GET'])]
public function serverRooms(Request $request, int $serverId, ?int $roomId = null, EntityManagerInterface $em): Response
{
    $session = $request->getSession();
    $userId = $session->get('user_id');

    if (!$userId) {
        return $this->redirectToRoute('app_user');
    }

    $user = $em->getRepository(User::class)->find($userId);
    $server = $em->getRepository(Server::class)->find($serverId);

    if (!$server) {
        throw $this->createNotFoundException('Server not found');
    }

    // Get all rooms for this server
    $rooms = $em->getRepository(ServerRoom::class)->findBy(['server' => $server]);

    $selectedRoom = null;
    $messages = [];

    // If a room is selected, get its messages
    if ($roomId) {
        $selectedRoom = $em->getRepository(ServerRoom::class)->find($roomId);
        
        if ($selectedRoom && $selectedRoom->getServer()->getId() === $serverId) {
            $messages = $em->getRepository(Message::class)->findBy(
                ['room' => $selectedRoom],
                ['createdAt' => 'ASC']
            );
        }
    }

    return $this->render('server/rooms_join.html.twig', [
        'server' => $server,
        'rooms' => $rooms,
        'selectedRoom' => $selectedRoom, // Remove the ?? null
        'messages' => $messages,
    ]);
}

 #[Route('/server/{serverId}/send-message', name: 'app_send_message_user', methods: ['POST'])]
    public function sendMessage(Request $request, int $serverId, EntityManagerInterface $em): Response
    {
        $session = $request->getSession();
        $userId = $session->get('user_id');

        if (!$userId) {
            $this->addFlash('error', 'You must be logged in to send a message.');
            return $this->redirectToRoute('app_home');
        }

        $user = $em->getRepository(User::class)->find($userId);
        if (!$user) {
            $this->addFlash('error', 'User not found.');
            return $this->redirectToRoute('app_home');
        }

        $server = $em->getRepository(Server::class)->find($serverId);
        if (!$server) {
            $this->addFlash('error', 'Server not found.');
            return $this->redirectToRoute('app_home');
        }

        $roomId = $request->request->get('room_id');
        $room = $em->getRepository(ServerRoom::class)->find($roomId);

        if (!$room || $room->getServer()->getId() !== $serverId) {
            $this->addFlash('error', 'Invalid room.');
            return $this->redirectToRoute('app_home');
        }

        $content = trim((string)$request->request->get('message', ''));
        if (empty($content) && !$request->files->get('image') && !$request->files->get('video')) {
            $this->addFlash('error', 'Message content or file is required.');
            return $this->redirectToRoute('app_room_messages_page', [
                'serverId' => $serverId,
                'roomId'   => $roomId
            ]);
        }

        // Handle file uploads
        $mediaPath = null;
        $mediaType = null;

        if ($imageFile = $request->files->get('image')) {
            $mediaPath = $this->handleFileUpload($imageFile, 'images');
            $mediaType = 'image';
        }

        if ($videoFile = $request->files->get('video')) {
            $mediaPath = $this->handleFileUpload($videoFile, 'videos');
            $mediaType = 'video';
        }

        // Save message
        $message = new Message();
        $message->setContent($content);
        $message->setUser($user);
        $message->setRoom($room);

        if ($mediaPath) {
            $message->setMediaPath($mediaPath);
            $message->setMediaType($mediaType);
        }

        $em->persist($message);
        $em->flush();

        // Redirect to conversation page
        return $this->redirectToRoute('app_room_messages_page', [
            'serverId' => $serverId,
            'roomId'   => $roomId
        ]);
    }

    private function handleFileUpload($file, string $directory): string
    {
        $uploadsDir = $this->getParameter('kernel.project_dir') . '/public/uploads/' . $directory;

        if (!file_exists($uploadsDir)) {
            mkdir($uploadsDir, 0777, true);
        }

        $fileName = uniqid() . '.' . $file->guessExtension();
        $file->move($uploadsDir, $fileName);

        return '/uploads/' . $directory . '/' . $fileName;
    }

    #[Route('/server/{serverId}/room/{roomId}/messages', name: 'app_room_messages_page', methods: ['GET'])]
public function roomMessagesPage(int $serverId, int $roomId, EntityManagerInterface $em): Response
{
    $server = $em->getRepository(Server::class)->find($serverId);
    $room = $em->getRepository(ServerRoom::class)->find($roomId);

    if (!$room || !$server || $room->getServer()->getId() !== $serverId) {
        $this->addFlash('error', 'Room not found or does not belong to this server');
        return $this->redirectToRoute('app_home');
    }

    // Get all rooms for this server
    $rooms = $em->getRepository(ServerRoom::class)->findBy(['server' => $server]);
    
    $messages = $em->getRepository(Message::class)->findBy(
        ['room' => $room],
        ['createdAt' => 'ASC']
    );

    return $this->render('server/rooms_join.html.twig', [
        'server' => $server,
        'rooms' => $rooms,
        'selectedRoom' => $room,
        'messages' => $messages,
    ]);
}
} 