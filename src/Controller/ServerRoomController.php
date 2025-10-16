<?php

    namespace App\Controller;

    use App\Entity\Server;
    use App\Entity\ServerRoom;
    use App\Repository\ServerRepository;
    use App\Repository\UserServerRepository;
    use App\Repository\ServerRoomRepository;
    use Doctrine\ORM\EntityManagerInterface;
    use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
    use Symfony\Component\HttpFoundation\RedirectResponse;
    use Symfony\Component\HttpFoundation\Request;
    use Symfony\Component\HttpFoundation\Response;
    use Symfony\Component\Routing\Annotation\Route;

    class ServerRoomController extends AbstractController
    {
        #[Route('/server/{id}/update/rooms', name: 'app_server_rooms')]
public function index(Server $server, UserServerRepository $userServerRepo): Response
{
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
    if ($request->isMethod('POST')) {
        $room = new ServerRoom();
        $room->setServer($server);
        $room->setName($request->request->get('name'));
        $room->setColor($request->request->get('color'));
        $room->setPurpose($request->request->get('purpose'));
        $room->setStepNumber((int)$request->request->get('step_number'));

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
    if ($request->isMethod('POST')) {
        $room->setName($request->request->get('name'));
        $room->setColor($request->request->get('color'));
        $room->setPurpose($request->request->get('purpose'));
        $room->setStepNumber((int)$request->request->get('step_number'));

        $em->flush();

        return $this->redirectToRoute('app_server_rooms', ['id' => $room->getServer()->getId()]);
    }
    

    return $this->render('server_room/edit.html.twig', [
        'room' => $room,
        'server' => $room->getServer(),
    ]);
}

#[Route('/server/room/{id}/delete', name: 'app_server_room_delete')]
public function delete(ServerRoom $room, EntityManagerInterface $em): Response
{
    $serverId = $room->getServer()->getId();
    $em->remove($room);
    $em->flush();

    return $this->redirectToRoute('app_server_rooms', ['id' => $serverId]);
}
#[Route('/server/{server}/remove-user/{userServer}', name: 'app_remove_user')]
public function removeUser(Server $server, UserServerRepository $userServerRepo, $userServer, EntityManagerInterface $em): RedirectResponse
    {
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
