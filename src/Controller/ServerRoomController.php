<?php

    namespace App\Controller;

    use App\Entity\Server;
    use App\Entity\ServerRoom;
    use App\Repository\ServerRepository;
    use App\Repository\UserServerRepository;
    use App\Repository\ServerRoomRepository;
    use App\Security\SessionUser;
    use Doctrine\ORM\EntityManagerInterface;
    use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
    use Symfony\Component\HttpFoundation\RedirectResponse;
    use Symfony\Component\HttpFoundation\Request;
    use Symfony\Component\HttpFoundation\Response;
    use Symfony\Component\Routing\Annotation\Route;

    class ServerRoomController extends AbstractController
    {
        public function __construct(private SessionUser $sessionUser)
        {
        }

        /** Rooms and members can only be managed by the server owner. */
        private function denyUnlessOwner(Server $server): void
        {
            if (!$this->sessionUser->owns($server)) {
                throw $this->createAccessDeniedException();
            }
        }

        private function roomData(Request $request, ServerRoom $room): void
        {
            $name = trim((string) $request->request->get('name', ''));
            $color = (string) $request->request->get('color', '');
            $room->setName(mb_substr($name !== '' ? $name : 'room', 0, 100));
            $room->setColor(preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? $color : '#7f00ff');
            $room->setPurpose(mb_substr((string) $request->request->get('purpose', ''), 0, 500));
            $room->setStepNumber(max(0, (int) $request->request->get('step_number')));
        }

        #[Route('/server/{id}/update/rooms', name: 'app_server_rooms')]
public function index(Server $server, UserServerRepository $userServerRepo): Response
{
    $this->denyUnlessOwner($server);
    // Get all rooms of this server
    $rooms = $server->getRooms();

    // Get all UserServer objects for this server
    $userServers = $userServerRepo->findBy(['server' => $server]);

    // Count of users joined
    $usersCount = count($userServers);

    return $this->render('server_room/index.html.twig', [
        'server' => $server,
        'rooms' => $rooms,
        'userServers' => $userServers,
        'usersCount' => $usersCount,  // <-- new variable for total joined users
    ]);
}

        #[Route('/server/{id}/rooms/create', name: 'app_server_room_create')]
public function create(Server $server, Request $request, EntityManagerInterface $em): Response
{
    $this->denyUnlessOwner($server);
    if ($request->isMethod('POST')) {
        $room = new ServerRoom();
        $room->setServer($server);
        $this->roomData($request, $room);

        $em->persist($room);
        $em->flush();

        return $this->redirectToRoute('app_server_rooms', ['id' => $server->getId()]);
    }

    return $this->render('server_room/create.html.twig', [
        'server' => $server,
    ]);
}


       #[Route('/server/room/{id}/edit', name: 'app_server_room_edit')]
public function edit(ServerRoom $room, Request $request, EntityManagerInterface $em): Response
{
    $this->denyUnlessOwner($room->getServer());
    if ($request->isMethod('POST')) {
        $this->roomData($request, $room);

        $em->flush();

        return $this->redirectToRoute('app_server_rooms', ['id' => $room->getServer()->getId()]);
    }
    

    return $this->render('server_room/edit.html.twig', [
        'room' => $room,
        'server' => $room->getServer(),
    ]);
}

#[Route('/server/room/{id}/delete', name: 'app_server_room_delete', methods: ['POST'])]
public function delete(ServerRoom $room, EntityManagerInterface $em, Request $request): Response
{
    $this->denyUnlessOwner($room->getServer());
    if (!$this->isCsrfTokenValid('delete_room_' . $room->getId(), (string) $request->request->get('_token'))) {
        throw $this->createAccessDeniedException();
    }
    $serverId = $room->getServer()->getId();
    $em->remove($room);
    $em->flush();

    return $this->redirectToRoute('app_server_rooms', ['id' => $serverId]);
}
#[Route('/server/{server}/remove-user/{userServer}', name: 'app_remove_user', methods: ['POST'])]
public function removeUser(Server $server, UserServerRepository $userServerRepo, $userServer, EntityManagerInterface $em, Request $request): RedirectResponse
    {
        $this->denyUnlessOwner($server);
        if (!$this->isCsrfTokenValid('remove_user_' . $userServer, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $userServerObj = $userServerRepo->find($userServer);

        if ($userServerObj && $userServerObj->getServer()->getId() === $server->getId()) {
            $em->remove($userServerObj);
            $em->flush();
            $this->addFlash('success', 'User removed from server!');
        } else {
            $this->addFlash('error', 'User not found or does not belong to this server.');
        }

        return $this->redirectToRoute('app_server_rooms', ['id' => $server->getId()]);
    }


    }
