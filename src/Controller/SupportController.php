<?php

namespace App\Controller;

use App\Entity\Support;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class SupportController extends AbstractController
{
    #[Route('/support', name: 'app_support')]
    public function index(Request $request, EntityManagerInterface $em): Response
    {
        if ($request->isMethod('POST')) {
            $support = new Support();
            $support->setName($request->request->get('name'));
            $support->setEmail($request->request->get('email'));
            $support->setSubject($request->request->get('subject'));
            $support->setMessage($request->request->get('message'));
            $support->setCreatedAt(new \DateTimeImmutable());

            $em->persist($support);
            $em->flush();

            $this->addFlash('success', 'Your message has been sent successfully✅');
            return $this->redirectToRoute('app_support');
        }

        return $this->render('support/index.html.twig');
    }
}
