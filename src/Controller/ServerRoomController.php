<?php

    namespace App\Controller;

    use App\Entity\Server;
    use App\Entity\ServerRoom;
    use App\Repository\ServerRepository;
    use App\Repository\ServerRoomRepository;
    use Doctrine\ORM\EntityManagerInterface;
    use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
    use Symfony\Component\HttpFoundation\Request;
    use Symfony\Component\HttpFoundation\Response;
    use Symfony\Component\Routing\Annotation\Route;

    class ServerRoomController extends AbstractController
    {
        #[Route('/server/{id}/update/rooms', name: 'app_server_rooms')]
        public function index(Server $server): Response
        {
            
            return $this->render('server_room/index.html.twig', [
                'server' => $server,
                'rooms' => $server->getServerRooms(),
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
    }
