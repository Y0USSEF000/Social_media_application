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
use App\Security\SessionUser;
use App\Service\SecureUploader;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\String\Slugger\SluggerInterface;


class ServerController extends AbstractController
{
    private $logger;

    public function __construct(
        LoggerInterface $logger,
        private SecureUploader $uploader,
        private SessionUser $sessionUser,
    ) {
        $this->logger = $logger;
    }

    /** Media types accepted for server images and banners. */
    private const SERVER_MEDIA = SecureUploader::IMAGE_TYPES + SecureUploader::VIDEO_TYPES;

#[Route('/my-servers', name: 'app_my_servers')]
public function myServers(ServerRepository $serverRepo, Request $request, EntityManagerInterface $em): Response
{
    $session = $request->getSession();
    $userId = $session->get('user_id');

    if (!$userId) {
        $this->addFlash('error', 'You must be logged in to view your servers.');
        return $this->redirectToRoute('app_user');
    }

    $user = $em->getRepository(User::class)->find($userId);
    if (!$user) {
        $this->addFlash('error', 'Invalid user session.');
        throw $this->createNotFoundException('User not found.');
    }

    $servers = $serverRepo->findBy(['owner' => $user]);

    $serversWithCount = [];
    $totalJoinedUsers = 0;

    foreach ($servers as $server) {
        $joinedCount = $em->getRepository(UserServer::class)
            ->createQueryBuilder('us')
            ->select('COUNT(us.id)')
            ->where('us.server = :serverId')
            ->setParameter('serverId', $server->getId())
            ->getQuery()
            ->getSingleScalarResult();

        $serversWithCount[] = [
            'server' => $server,
            'joinedCount' => $joinedCount
        ];

        // Add to total count
        $totalJoinedUsers += (int)$joinedCount;
    }

    return $this->render('server/my_servers.html.twig', [
        'servers' => $serversWithCount,
        'totalJoinedUsers' => $totalJoinedUsers, // <-- new variable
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
        $name = trim((string) $request->request->get('name', ''));
        $description = trim((string) $request->request->get('description', ''));
        $color = $request->request->get('color');
        $status = $request->request->get('status') ?: 'active';

        if (!$name) {
            $this->addFlash('error', 'Server name is required.');
            return $this->redirectToRoute('app_add_server');
        }

        if (mb_strlen($name) > 100 || mb_strlen($description) > 2000) {
            $this->addFlash('error', 'Name or description is too long.');
            return $this->redirectToRoute('app_add_server');
        }
        if ($color && !preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            $color = null;
        }

        $uploadDir = $this->getParameter('server_upload_dir');
        $imageFilename = $this->uploader->upload($request->files->get('image'), $uploadDir, self::SERVER_MEDIA);
        if ($imageFilename === false) {
            $this->addFlash('error', 'Unsupported or too large file for image.');
            $imageFilename = null;
        }

        $bannerFilename = $this->uploader->upload($request->files->get('banner'), $uploadDir, self::SERVER_MEDIA);
        if ($bannerFilename === false) {
            $this->addFlash('error', 'Unsupported or too large file for banner.');
            $bannerFilename = null;
        }

        // Create the server
        $server = new Server();
        $server->setName($name);
        $server->setDescription($description);
        $server->setColor($color);
        $server->setStatus($status);
        $server->setOwner($user);
        $server->setImage($imageFilename);
        $server->setBanner($bannerFilename);
        $server->setCreatedAt(new \DateTimeImmutable());

        $em->persist($server);
        $em->flush();

        // Automatically add the creator to the server
        $userServer = new \App\Entity\UserServer();
        $userServer->setUser($user);
        $userServer->setServer($server);

        $em->persist($userServer);
        $em->flush();

        $this->addFlash('success', 'Server created successfully and you have been added to it!');
        return $this->redirectToRoute('app_my_servers');
    }
    

    return $this->render('server/add_server.html.twig');
}


#[Route('/server/update/{id}', name: 'app_server_update', methods: ['GET', 'POST'])]
public function updateServer(Request $request, EntityManagerInterface $em, ServerRepository $serverRepository, ParameterBagInterface $params, int $id): Response
{
    $server = $serverRepository->find($id);
    if (!$server) {
        throw $this->createNotFoundException('Server not found');
    }
    // Only the owner can edit a server.
    if (!$this->sessionUser->owns($server)) {
        throw $this->createAccessDeniedException();
    }

    if ($request->isMethod('POST')) {
        $name = trim((string) $request->request->get('name', ''));
        $color = (string) $request->request->get('color', '');
        if ($name !== '' && mb_strlen($name) <= 100) {
            $server->setName($name);
        }
        $server->setDescription(mb_substr((string) $request->request->get('description', ''), 0, 2000));
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            $server->setColor($color);
        }
        $status = (string) $request->request->get('status', 'active');
        $server->setStatus(in_array($status, ['online', 'offline', 'maintenance', 'active'], true) ? $status : 'online');

        $uploadDir = $this->getParameter('server_upload_dir');

        $imageFilename = $this->uploader->upload($request->files->get('image'), $uploadDir, self::SERVER_MEDIA);
        if ($imageFilename === false) {
            $this->addFlash('error', 'Unsupported or too large file for image.');
        } elseif ($imageFilename !== null) {
            $server->setImage($imageFilename);
        }

        $bannerFilename = $this->uploader->upload($request->files->get('banner'), $uploadDir, self::SERVER_MEDIA);
        if ($bannerFilename === false) {
            $this->addFlash('error', 'Unsupported or too large file for banner.');
        } elseif ($bannerFilename !== null) {
            $server->setBanner($bannerFilename);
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

    // 🔥 Récupérer le nombre total d’utilisateurs par serveur
    $userCountByServer = $em->createQueryBuilder()
    ->select('IDENTITY(us.server) AS server_id, COUNT(us.user) AS user_count')
    ->from(UserServer::class, 'us')
    ->groupBy('us.server')
    ->getQuery()
    ->getResult();


    // Transformer le résultat en tableau associatif [server_id => count]
    $userCounts = [];
foreach ($userCountByServer as $item) {
    $userCounts[$item['server_id']] = $item['user_count'];
}

    return $this->render('server/all_servers.html.twig', [
        'servers' => $servers,
        'joinedServerIds' => $joinedServerIds,
        'userCounts' => $userCounts, // 💡 Passer les compteurs à Twig
    ]);
}





   #[Route('/server/join/{id}', name: 'app_join_server', methods: ['GET', 'POST'])]
public function join(Request $request, Server $server, EntityManagerInterface $em, LoggerInterface $logger): Response
{
    $session = $request->getSession();
    $userId = $session->get('user_id');

    if (!$userId) {
        $this->addFlash('error', 'You must be logged in to join a server.');
        return $this->redirectToRoute('app_user');
    }

    $user = $em->getRepository(User::class)->find($userId);
    if (!$user) {
        throw $this->createNotFoundException('User not found.');
    }

    // ✅ Check if user is already a member
    $isMember = (bool) $em->getRepository(UserServer::class)->findOneBy([
        'user' => $user,
        'server' => $server,
    ]);

    if ($request->isMethod('POST') && !$isMember) {
        $submittedToken = $request->request->get('_csrf_token');

        if (!$this->isCsrfTokenValid('join_server_' . $server->getId(), $submittedToken)) {
            $this->addFlash('error', 'Invalid CSRF token.');
            return $this->redirectToRoute('app_join_server', ['id' => $server->getId()]);
        }

        try {
            $userServer = new UserServer();
            $userServer->setUser($user);
            $userServer->setServer($server);
            $em->persist($userServer);
            $em->flush();

            $this->addFlash('success', 'You have joined ' . $server->getName() . '!');
            return $this->redirectToRoute('app_join_server', ['id' => $server->getId()]);
        } catch (\Exception $e) {
            $this->addFlash('error', 'Error joining server.');
        }
    }

    return $this->render('server/join.html.twig', [
        'server' => $server,
        'isMember' => $isMember, // 🟢 Pass variable to Twig
    ]);
}


   #[Route('/server/remove/{id}', name: 'app_delete_server', methods: ['POST'])]
public function remove(Server $server, EntityManagerInterface $em, Request $request): Response
{
    if (!$this->sessionUser->owns($server)
        || !$this->isCsrfTokenValid('delete_server_' . $server->getId(), (string) $request->request->get('_token'))) {
        throw $this->createAccessDeniedException();
    }
    $em->remove($server);
    $em->flush();
    return $this->redirectToRoute('app_servers_list');
}
 #[Route('/server/{serverId}/rooms/{roomId?}', name: 'app_server_rooms_users', requirements: ['serverId' => '\d+', 'roomId' => '\d*'], methods: ['GET'])]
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
            return $this->redirectToRoute('app_user');
        }

        $user = $em->getRepository(User::class)->find($userId);
        if (!$user) {
            $this->addFlash('error', 'User not found.');
            return $this->redirectToRoute('app_servers_list');
        }

        $server = $em->getRepository(Server::class)->find($serverId);
        if (!$server) {
            $this->addFlash('error', 'Server not found.');
            return $this->redirectToRoute('app_servers_list');
        }

        // Only members of the server can post in it.
        $isMember = $em->getRepository(UserServer::class)->findOneBy(['user' => $user, 'server' => $server]);
        if (!$isMember && !$this->sessionUser->owns($server)) {
            $this->addFlash('error', 'Join this server before sending messages.');
            return $this->redirectToRoute('app_join_server', ['id' => $serverId]);
        }

        $roomId = $request->request->get('room_id');
        $room = $em->getRepository(ServerRoom::class)->find($roomId);

        if (!$room || $room->getServer()->getId() !== $serverId) {
            $this->addFlash('error', 'Invalid room.');
            return $this->redirectToRoute('app_servers_list');
        }

        $content = mb_substr(trim((string) $request->request->get('message', '')), 0, 4000);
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
            $mediaPath = $this->handleFileUpload($imageFile, 'images', SecureUploader::IMAGE_TYPES);
            $mediaType = 'image';
        }

        if ($videoFile = $request->files->get('video')) {
            $mediaPath = $this->handleFileUpload($videoFile, 'videos', SecureUploader::VIDEO_TYPES);
            $mediaType = 'video';
        }

        if (($request->files->get('image') || $request->files->get('video')) && !$mediaPath) {
            $this->addFlash('error', 'Unsupported or too large file.');
            return $this->redirectToRoute('app_room_messages_page', ['serverId' => $serverId, 'roomId' => $roomId]);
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

    private function handleFileUpload($file, string $directory, array $allowed): ?string
    {
        $uploadsDir = $this->getParameter('kernel.project_dir') . '/public/uploads/' . $directory;
        $fileName = $this->uploader->upload($file, $uploadsDir, $allowed);

        return is_string($fileName) ? '/uploads/' . $directory . '/' . $fileName : null;
    }

    #[Route('/server/{serverId}/room/{roomId}/messages', name: 'app_room_messages_page', methods: ['GET'])]
public function roomMessagesPage(int $serverId, int $roomId, EntityManagerInterface $em): Response
{
    $server = $em->getRepository(Server::class)->find($serverId);
    $room = $em->getRepository(ServerRoom::class)->find($roomId);

    if (!$room || !$server || $room->getServer()->getId() !== $serverId) {
        $this->addFlash('error', 'Room not found or does not belong to this server');
        return $this->redirectToRoute('app_servers_list');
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
  #[Route('/message/delete/{id}', name: 'app_message_delete', methods: ['POST'])]
    public function deleteMessage(EntityManagerInterface $em, Message $message, Request $request): Response
    {
        $userId = $request->getSession()->get('user_id');

        if ($message->getUser()->getId() !== $userId) {
            return new Response('Forbidden', 403);
        }

        $em->remove($message);
        $em->flush();

        return new Response('Deleted');
    }

    #[Route('/message/update/{id}', name: 'app_message_update', methods: ['POST'])]
    public function updateMessage(EntityManagerInterface $em, Message $message, Request $request): Response
    {
        $userId = $request->getSession()->get('user_id');

        if ($message->getUser()->getId() !== $userId) {
            return new Response('Forbidden', 403);
        }

        $content = $request->request->get('content');

        if (!$content || trim($content) === '') {
            return new Response('Empty content', 400);
        }

        $message->setContent($content);
        $em->flush();

        return new Response('Updated');
    }

} 