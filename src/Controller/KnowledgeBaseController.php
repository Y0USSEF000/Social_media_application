<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class KnowledgeBaseController extends AbstractController
{
    #[Route('/knowledge-base', name: 'app_knowledge_base')]
    public function index(): Response
    {
        return $this->render('knowledge_base/index.html.twig');
    }
}
